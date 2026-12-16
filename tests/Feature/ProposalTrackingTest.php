<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CsaRequirement;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\User;
use App\Services\CsaComplianceService;
use App\Services\ProjectTrackingService;
use DOMDocument;
use DOMXPath;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesCsaComplianceSchema;
use Tests\TestCase;

class ProposalTrackingTest extends TestCase
{
    use CreatesCsaComplianceSchema;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role');
            $table->string('organization_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(false);
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table): void {
            $table->string('csa_location')->nullable();
            $table->boolean('csa_overnight_physical')->nullable();
            $table->boolean('csa_has_speaker')->nullable();
            $table->boolean('csa_budget_applicable')->nullable();
            $table->softDeletes('archived_at');
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('created_by');
            $table->string('status')->default('submitted');
            $table->unsignedInteger('volunteers_count')->default(0);
            $table->unsignedInteger('hours_rendered')->default(0);
            $table->text('review_comments')->nullable();
            $table->timestamp('notification_seen_at')->nullable();
            $table->timestamps();
        });
        Schema::create('project_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id');
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->binary('file_data')->nullable();
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('file_sha256', 64)->nullable();
            $table->string('file_disk', 20)->nullable();
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable();
            $table->string('actor_name');
            $table->string('actor_role')->nullable();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable();
            $table->text('summary');
            $table->json('context')->nullable();
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        $this->createCsaComplianceSchema();
        Schema::table('csa_requirements', function (Blueprint $table): void {
            $table->string('location_scope')->default('all');
            $table->string('condition_key')->default('always');
        });
        (require base_path('database/migrations/2026_12_07_000002_create_csa_signed_loi_reviews.php'))->up();
        (require base_path('database/migrations/2026_12_11_000003_make_csa_signed_loi_instructions_nullable.php'))->up();
        (require base_path('database/migrations/2026_12_07_000003_create_workflow_stage_assignments.php'))->up();
    }

    public function test_submitted_status_explains_that_the_celp_secretary_is_next(): void
    {
        $project = new Project(['status' => 'submitted']);

        $this->assertSame('Submitted to CELP Secretary', $project->trackingStatusLabel());
        $this->assertSame('CELP Secretary', $project->nextOffice());
    }

    public function test_review_queues_keep_six_columns_real_workflow_statuses_and_proposal_specific_actions(): void
    {
        $owner = User::factory()->create(['role' => 'student_org', 'organization_name' => 'Community Learning Organization']);
        $reviewers = $this->reviewers();
        foreach ([
            ['celp_secretary', 'secretary', 'submitted'],
            ['coordinator', 'coordinator', 'endorsed_by_secretary'],
            ['celp_head', 'celp_head', 'endorsed_by_coordinator'],
            ['csa_director', 'csa', 'approved'],
        ] as [$role, $queue, $status]) {
            $selected = $this->project($owner, $status, 'Selected activity for '.$role);
            $second = $this->project($owner, $status, 'Another activity for '.$role);
            if ($role === 'csa_director') {
                $selected->forceFill(['csa_state' => 'submitted'])->save();
                $second->forceFill(['csa_state' => 'submitted'])->save();
            }
            $archived = $this->project($owner, $status, 'Archived activity for '.$role);
            $archived->delete();
            foreach ([$selected, $second] as $project) {
                ProjectAttachment::create(['project_id' => $project->id, 'file_name' => 'proposal.pdf', 'file_path' => 'proposals/'.$project->id.'.pdf',
                    'file_data' => '%PDF-1.4 proposal', 'file_mime' => 'application/pdf', 'file_size' => 17]);
            }
            $response = $this->actingAs($reviewers[$role])
                ->get(route('projects.'.$queue.'_review'))->assertOk()->assertDontSee($archived->title);
            $xpath = $this->trackingDocument($response->getContent());
            $table = $xpath->query('//table[@id="proposal-review-table"]')->item(0);
            $headers = array_map(fn ($node) => trim($node->textContent), iterator_to_array($xpath->query('./thead/tr/th', $table)));
            $this->assertSame(['Proposal', 'Organization', $role === 'csa_director' ? 'Compliance status' : 'Current status', 'Files', 'Submitted', 'Action'], $headers, $role);
            $rows = $xpath->query('./tbody/tr[@data-proposal-row]', $table);
            $this->assertSame(2, $rows->length, $role);
            foreach ([$selected, $second] as $project) {
                $destination = route($role === 'csa_director' ? 'projects.csa_compliance.show' : 'projects.show_review', $project);
                $action = $xpath->query('./tbody/tr/td[6]/a[@href="'.$destination.'"]', $table);
                $this->assertSame(1, $action->length, $role);
                $this->assertSame($role === 'csa_director' ? 'Open Checklist' : 'Open Proposal', trim($action->item(0)->textContent));
                $row = $action->item(0)->parentNode->parentNode;
                $this->assertSame(6, $xpath->query('./td', $row)->length);
                $this->assertStringContainsString($project->reference(), $xpath->query('./td[1]', $row)->item(0)->textContent);
                $this->assertStringContainsString($project->title, $xpath->query('./td[1]', $row)->item(0)->textContent);
                $this->assertSame($owner->organization_name, trim($xpath->query('./td[2]', $row)->item(0)->textContent));
                $this->assertSame($role === 'csa_director' ? $project->csaStatusLabel() : $project->trackingStatusLabel(), trim($xpath->query('./td[3]', $row)->item(0)->textContent));
                $this->assertSame('1 file', trim($xpath->query('./td[4]', $row)->item(0)->textContent));
                $this->assertSame($project->created_at->toIso8601String(), $xpath->query('./td[5]/time', $row)->item(0)->getAttribute('datetime'));
                $detail = $this->get($destination)->assertOk();
                $detailDocument = $this->trackingDocument($detail->getContent());
                $this->assertSame(1, $detailDocument->query('//a[@href="'.route('projects.tracking.show', $project).'" and contains(., "View proposal tracking and history")]')->length);
            }
        }
    }

    public function test_csa_queue_displays_submitted_checklists_and_opens_the_selected_checklist(): void
    {
        $owner = User::factory()->create(['role' => 'college_department']);
        $expected = [];
        foreach (['awaiting_submission', 'changes_requested', 'submitted', 'signed_loi_submitted'] as $state) {
            $project = $this->project($owner, 'approved', 'Checklist '.$state);
            $project->forceFill(['csa_state' => $state])->save();
            if (in_array($state, ['submitted', 'signed_loi_submitted'], true)) {
                $expected[$project->id] = $project->csaStatusLabel();
            }
        }
        $cleared = $this->project($owner, 'csa_cleared', 'Completed clearance');
        $reviewers = $this->reviewers();
        $response = $this->actingAs($reviewers['csa_director'])
            ->get(route('projects.csa_review'))->assertOk()->assertDontSee($cleared->title);
        $xpath = $this->trackingDocument($response->getContent());
        $rows = $xpath->query('//table[@id="proposal-review-table"]/tbody/tr[@data-proposal-row]');
        $this->assertSame(2, $rows->length);
        foreach ($expected as $id => $label) {
            $action = $xpath->query('//table[@id="proposal-review-table"]/tbody/tr/td[6]/a[@href="'.route('projects.csa_compliance.show', $id).'"]')->item(0);
            $this->assertNotNull($action);
            $this->assertSame('Open Checklist', trim($action->textContent));
            $this->assertSame($label, trim($xpath->query('./td[3]', $action->parentNode->parentNode)->item(0)->textContent));
        }
    }

    public function test_empty_review_queues_keep_the_status_column_and_a_six_column_empty_state(): void
    {
        foreach (['celp_secretary' => 'secretary', 'coordinator' => 'coordinator', 'celp_head' => 'celp_head', 'csa_director' => 'csa'] as $role => $queue) {
            $response = $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('projects.'.$queue.'_review'))->assertOk();
            $xpath = $this->trackingDocument($response->getContent());
            $this->assertSame(6, $xpath->query('//table[@id="proposal-review-table"]/thead/tr/th')->length, $role);
            $this->assertSame($role === 'csa_director' ? 'Compliance status' : 'Current status', trim($xpath->query('//table[@id="proposal-review-table"]/thead/tr/th[3]')->item(0)->textContent));
            $this->assertSame(0, $xpath->query('//table[@id="proposal-review-table"]/tbody/tr[@data-proposal-row]')->length);
            $this->assertSame(1, $xpath->query('//table[@id="proposal-review-table"]/tbody/tr[not(@hidden)]/td[@colspan="6"]')->length);
        }
    }

    public function test_tracking_visibility_is_scoped_by_role_stage_and_owner(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $department = User::factory()->create(['role' => 'college_department']);
        $projects = collect(Project::STATUS_LABELS)->map(fn ($label, $status) => $this->project($owner, $status));
        $private = $this->project($department, 'submitted', 'Department private proposal');
        $allowed = [
            'celp_secretary' => array_keys(Project::STATUS_LABELS),
            'coordinator' => ['endorsed_by_secretary', 'endorsed_by_coordinator', 'approved', 'csa_cleared', 'returned_by_coordinator', 'returned_by_celp_head', 'returned_by_csa'],
            'celp_head' => array_keys(Project::STATUS_LABELS),
            'csa_director' => ['approved', 'csa_cleared', 'returned_by_csa'],
        ];
        foreach ($allowed as $role => $statuses) {
            $reviewer = User::factory()->create(['role' => $role]);
            $expected = $projects->only($statuses)->pluck('id');
            if (in_array($role, ['celp_secretary', 'celp_head'], true)) {
                $expected->push($private->id);
            }
            $this->actingAs($reviewer)->get(route('projects.tracking.index'))->assertOk()
                ->assertSee('Proposal Tracking')->assertViewHas('projects', fn ($page) => $page->pluck('id')->sort()->values()->all() === $expected->sort()->values()->all());
            foreach ($projects as $status => $project) {
                $this->get(route('projects.tracking.show', $project))->assertStatus(in_array($status, $statuses, true) ? 200 : 403);
            }
        }
        foreach ([$owner, $department] as $initiator) {
            $this->actingAs($initiator)->get(route('projects.tracking.index'))->assertOk()
                ->assertViewHas('projects', fn ($page) => $page->every(fn ($project) => $project->created_by === $initiator->id));
        }
        $this->actingAs($owner)->get(route('projects.tracking.show', $private))->assertForbidden();
        $this->actingAs($department)->get(route('projects.tracking.show', $projects->first()))->assertForbidden();
        foreach (['participant', 'celp_director'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('projects.tracking.index'))->assertForbidden();
            $this->get(route('projects.tracking.show', $private))->assertForbidden();
        }
    }

    public function test_tracking_requires_authentication(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = $this->project($owner);
        $this->getJson(route('projects.tracking.index'))->assertUnauthorized();
        $this->getJson(route('projects.tracking.show', $project))->assertUnauthorized();
    }

    public function test_initiators_open_the_selected_timeline_from_my_proposals_and_return_to_their_list(): void
    {
        foreach (['student_org', 'college_department'] as $role) {
            $owner = User::factory()->create(['role' => $role]);
            $selected = $this->project($owner, 'endorsed_by_coordinator', 'Selected proposal for '.$role);
            $deletable = $this->project($owner, 'returned_by_secretary', 'Proposal to revise');
            $outsider = $this->project(User::factory()->create(['role' => $role]), 'submitted', 'Another initiator private proposal');
            DB::table('projects')->where('id', $selected->id)->update(['created_at' => '2026-11-28 12:22:00', 'updated_at' => '2026-11-28 16:32:00']);
            $entry = AuditLog::create([
                'actor_id' => $owner->id, 'actor_name' => $owner->name, 'actor_role' => $role,
                'action' => 'project.submitted', 'subject_type' => Project::class, 'subject_id' => $selected->id,
                'summary' => 'Proposal submitted', 'context' => ['to_status' => 'submitted'],
            ]);
            DB::table('audit_logs')->where('id', $entry->id)->update(['created_at' => '2026-11-28 12:22:00']);

            $list = $this->actingAs($owner)->get(route('student_org.proposals'))->assertOk()
                ->assertSee($selected->title)->assertDontSee($outsider->title)->assertSee('8:22 PM PHT')->assertSee('12:32 AM PHT');
            $xpath = $this->trackingDocument($list->getContent());
            $this->assertSame(1, $xpath->query('//table//a[@href="'.route('projects.tracking.show', $selected).'"]')->length);
            $this->assertSame(0, $xpath->query('//table//a[@href="'.route('projects.tracking.index').'"]')->length);
            $this->assertSame(0, $xpath->query('//form[@action="'.route('student_org.projects.archive', $selected).'"]')->length);
            $this->assertSame(1, $xpath->query('//form[@action="'.route('student_org.projects.archive', $deletable).'"]')->length);

            $detail = $this->get(route('projects.tracking.show', $selected))->assertOk()
                ->assertSee($selected->reference())->assertSee($selected->title)->assertSee('Proposal review progress')
                ->assertSee('Proposal history')->assertSee('Nov 28, 2026 · 8:22 PM PHT')
                ->assertSee('Nov 29, 2026 · 12:32 AM PHT')->assertSee('Back to My Proposals')
                ->assertDontSee('Back to proposal tracking');
            $xpath = $this->trackingDocument($detail->getContent());
            $this->assertSame(1, $xpath->query('//a[contains(@class,"pt-back") and @href="'.route('student_org.proposals').'"]')->length);
            $this->assertSame(1, $xpath->query('//nav//a[@aria-current="page" and @href="'.route('student_org.proposals').'"]')->length);
            $this->assertSame(0, $xpath->query('//nav//a[@href="'.route('projects.tracking.index').'"]')->length);
            $this->assertDatabaseHas('projects', ['id' => $selected->id, 'created_at' => '2026-11-28 12:22:00', 'updated_at' => '2026-11-28 16:32:00']);
        }
    }

    public function test_staff_tracking_keeps_its_overview_back_link_and_navigation(): void
    {
        $staff = User::factory()->create(['role' => 'celp_head']);
        $project = $this->project(User::factory()->create(['role' => 'student_org']), 'endorsed_by_coordinator');
        $response = $this->actingAs($staff)->get(route('projects.tracking.show', $project))->assertOk()
            ->assertSee('Back to proposal tracking')->assertDontSee('Back to My Proposals');
        $xpath = $this->trackingDocument($response->getContent());
        $this->assertSame(1, $xpath->query('//a[contains(@class,"pt-back") and @href="'.route('projects.tracking.index').'"]')->length);
        $this->assertSame(1, $xpath->query('//nav//a[@href="'.route('projects.tracking.index').'"]')->length);
    }

    public function test_review_progress_shows_the_current_office_completed_outcomes_and_remaining_stages(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $outcomes = ['Endorsed', 'Endorsed', 'Approved', 'Cleared'];
        foreach ([
            ['submitted', 0, 'Awaiting CELP Secretary endorsement.'],
            ['endorsed_by_secretary', 1, 'Awaiting CELP Coordinator endorsement.'],
            ['endorsed_by_coordinator', 2, 'Awaiting CELP Head approval.'],
            ['approved', 3, 'Awaiting CSA clearance.'],
            ['csa_cleared', 4, 'CSA clearance complete — proposal fully approved.'],
            ['returned_by_secretary', 0, 'Returned by CELP Secretary — awaiting initiator revisions.'],
            ['returned_by_coordinator', 1, 'Returned by CELP Coordinator — awaiting initiator revisions.'],
            ['returned_by_celp_head', 2, 'Returned by CELP Head — awaiting initiator revisions.'],
            ['returned_by_csa', 3, 'Returned by CSA Director — awaiting initiator revisions.'],
        ] as [$status, $complete, $subtitle]) {
            $project = $this->project($owner, $status);
            $response = $this->actingAs($owner)->get(route('projects.tracking.show', $project))->assertOk()
                ->assertSee($subtitle)->assertSee($complete.' of 4 complete')
                ->assertSee('Resubmitted proposals return to the Secretary for review.');
            $xpath = $this->trackingDocument($response->getContent());
            $tracker = $xpath->query('//section[@aria-labelledby="workflow-title"]')->item(0);
            $done = $xpath->query('.//li[contains(@class,"pt-stage--done")]/div/span', $tracker);
            $this->assertSame(array_slice($outcomes, 0, $complete), array_map(fn ($node) => trim($node->textContent), iterator_to_array($done)), $status);
            $this->assertSame(1, $xpath->query('.//progress[@max="4" and @value="'.$complete.'"]', $tracker)->length, $status);
            $current = $xpath->query('.//li[@aria-current="step"]', $tracker);
            $this->assertSame($complete < 4 ? 1 : 0, $current->length, $status);
            if ($complete < 4) {
                $this->assertStringContainsString(str_starts_with($status, 'returned_by_') ? 'Returned for revision' : 'Awaiting review', $current->item(0)->textContent, $status);
                $this->assertSame($complete, $xpath->query('./preceding-sibling::li', $current->item(0))->length, $status);
            }
            $this->assertSame(max(0, 3 - $complete), $xpath->query('.//span[@class="pt-stage-status" and normalize-space()="Pending"]', $tracker)->length, $status);
        }
    }

    public function test_review_progress_distinguishes_archived_and_unconfirmed_states(): void
    {
        $owner = User::factory()->create(['role' => 'college_department']);
        $project = $this->project($owner, 'returned_by_coordinator');
        $project->forceFill(['archived_at' => now()])->save();
        $response = $this->actingAs($owner)->get(route('projects.tracking.show', $project))->assertOk()
            ->assertSee('Archived — restore this proposal to continue review.')->assertSee('1 of 4 complete')->assertSee('Paused while archived');
        $xpath = $this->trackingDocument($response->getContent());
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="workflow-title"]//li[contains(@class,"pt-stage--paused")]')->length);
        $legacy = $this->project($owner, 'legacy_unknown');
        $response = $this->get(route('projects.tracking.show', $legacy))->assertOk()->assertSee('Progress unavailable');
        $xpath = $this->trackingDocument($response->getContent());
        $this->assertSame(0, $xpath->query('//section[@aria-labelledby="workflow-title"]//progress | //section[@aria-labelledby="workflow-title"]//li[@aria-current="step"]')->length);
    }

    public function test_returns_and_resubmissions_preserve_history_and_previous_offices_access(): void
    {
        $users = $this->reviewers();
        $owner = User::factory()->create(['role' => 'student_org']);
        $this->actingAs($owner)->withSession(['project_submission_token' => 'tracking-submit'])->post(route('projects.store'), [
            'submission_token' => 'tracking-submit', 'title' => 'Community literacy outreach', 'description' => 'A proposal for community learning.',
            'csa_location' => 'in_campus', 'csa_overnight_physical' => 0, 'csa_has_speaker' => 0, 'csa_budget_applicable' => 0,
            'attachments' => [UploadedFile::fake()->createWithContent('proposal.pdf', '%PDF-1.4 tracking document')],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $project = Project::firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['subject_id' => $project->id, 'action' => 'project.submitted', 'actor_id' => $owner->id]);
        foreach ([['celp_secretary', 'secretary', 'endorse'], ['coordinator', 'coordinator', 'approve'], ['celp_head', 'celp_head', 'approve']] as [$role, $route, $action]) {
            $this->actingAs($users[$role])->post(route('projects.'.$route.'_review.update', $project), ['action' => $action, 'comments' => 'Reviewed by '.$role])->assertSessionHasNoErrors()->assertRedirect();
        }
        $submission = app(CsaComplianceService::class)->latest($project->fresh());
        $this->actingAs($users['csa_director'])->post(route('projects.csa_compliance.review', $project), ['action' => 'amendment', 'edit_token' => $submission->edit_token, 'comments' => 'Please revise <script>unsafe()</script> schedule.'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('projects.update', $project), ['title' => $project->title, 'description' => 'Revised schedule.', 'csa_location' => 'in_campus', 'csa_overnight_physical' => 0, 'csa_has_speaker' => 0, 'csa_budget_applicable' => 0])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $project->fresh()->status);
        $this->assertDatabaseCount('audit_logs', 6);
        $this->assertDatabaseHas('audit_logs', ['subject_id' => $project->id, 'action' => 'project.resubmitted', 'actor_id' => $owner->id]);

        // Old endorsements and returns stay in history without completing the new cycle.
        $reset = $this->get(route('projects.tracking.show', $project))->assertOk()
            ->assertSee('0 of 4 complete')->assertSee('Awaiting CELP Secretary endorsement.');
        $xpath = $this->trackingDocument($reset->getContent());
        $this->assertSame(0, $xpath->query('//section[@aria-labelledby="workflow-title"]//li[contains(@class,"pt-stage--done")]')->length);

        // A later Secretary return must not remove an office that already saw it.
        $this->actingAs($users['celp_secretary'])->post(route('projects.secretary_review.update', $project), ['action' => 'return', 'comments' => 'Clarify the venue.'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('projects.update', $project), ['title' => $project->title, 'description' => 'Venue clarified.', 'csa_location' => 'in_campus', 'csa_overnight_physical' => 0, 'csa_has_speaker' => 0, 'csa_budget_applicable' => 0])->assertSessionHasNoErrors();
        $document = $project->attachments()->firstOrFail();
        foreach ($users as $reviewer) {
            $this->actingAs($reviewer)->get(route('projects.tracking.index'))->assertOk()->assertSee($project->title);
            $this->get(route('projects.tracking.show', $project))->assertOk()
                ->assertSee('Proposal revised and resubmitted')->assertSee('Clarify the venue.')
                ->assertSee('&lt;script&gt;unsafe()&lt;/script&gt;', false)->assertDontSee('<script>unsafe()</script>', false)
                ->assertDontSee('Earlier history is incomplete')
                ->assertViewHas('history', fn ($events) => $events->pluck('action')->all() === ['project.submitted', 'project.advanced', 'project.advanced', 'project.advanced', 'project.returned', 'project.resubmitted', 'project.returned', 'project.resubmitted']);
            $this->get(route('projects.attachments.download', $document))->assertOk();
        }
        $before = AuditLog::count();
        $this->actingAs($owner)->post(route('projects.update', $project), ['title' => $project->title, 'description' => 'Duplicate resubmit.'])->assertForbidden();
        $this->assertSame($before, AuditLog::count());
    }

    public function test_legacy_history_is_not_fabricated_and_unrelated_audit_subjects_cannot_grant_access(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $project = $this->project($owner, 'submitted');
        AuditLog::create(['actor_id' => $coordinator->id, 'actor_name' => $coordinator->name, 'actor_role' => 'coordinator', 'action' => 'project.advanced', 'subject_type' => User::class, 'subject_id' => $project->id, 'summary' => 'Unrelated confidential entry', 'context' => ['to_status' => 'approved']]);
        $this->actingAs($coordinator)->get(route('projects.tracking.show', $project))->assertForbidden();
        $this->get(route('projects.tracking.index'))->assertOk()->assertViewHas('projects', fn ($page) => $page->total() === 0);
        $this->actingAs($owner)->get(route('projects.tracking.show', $project))->assertOk()
            ->assertSee('Earlier history is incomplete')->assertSee('No workflow events were recorded')
            ->assertDontSee('Unrelated confidential entry')->assertViewHas('history', fn ($events) => $events->isEmpty());
        $project->update(['status' => 'approved']);
        $this->get(route('projects.tracking.show', $project))->assertOk()->assertSee('CELP Head approved — awaiting CSA clearance')
            ->assertDontSee('CSA cleared — fully approved')->assertViewHas('history', fn ($events) => $events->isEmpty());
    }

    public function test_search_status_dates_and_pagination_preserve_the_access_scope(): void
    {
        $owner = User::factory()->create(['role' => 'student_org', 'organization_name' => 'Learning Society']);
        $other = User::factory()->create(['role' => 'college_department']);
        $target = $this->project($owner, 'approved', 'River literacy proposal');
        DB::table('projects')->where('id', $target->id)->update(['created_at' => '2026-11-10 09:00:00']);
        $hidden = $this->project($other, 'approved', 'Confidential other organization');
        for ($number = 0; $number < 18; $number++) {
            $this->project($owner, 'csa_cleared', 'Completed outreach '.$number);
        }
        $this->actingAs($owner);
        foreach (['River literacy', strtolower($target->reference()), $owner->name, 'Learning Society'] as $search) {
            $this->get(route('projects.tracking.index', ['q' => $search, 'status' => 'approved']))->assertOk()
                ->assertViewHas('projects', fn ($page) => $page->pluck('id')->all() === [$target->id]);
        }
        $this->get(route('projects.tracking.index', ['q' => $hidden->reference()]))->assertOk()->assertViewHas('projects', fn ($page) => $page->total() === 0);
        $this->get(route('projects.tracking.index', ['from' => '2026-11-01', 'to' => '2026-11-30', 'status' => 'approved']))->assertOk()
            ->assertViewHas('projects', fn ($page) => $page->pluck('id')->all() === [$target->id]);
        $this->get(route('projects.tracking.index', ['to' => '2026-11-30', 'status' => 'approved']))->assertOk();
        $this->get(route('projects.tracking.index', ['q' => 'Completed outreach', 'status' => 'csa_cleared']))->assertOk()
            ->assertViewHas('projects', fn ($page) => $page->total() === 18 && $page->count() === 10 && str_contains($page->nextPageUrl(), 'status=csa_cleared') && str_contains($page->nextPageUrl(), 'q=Completed'));
        $this->getJson(route('projects.tracking.index', ['status' => 'unrecognized']))->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->getJson(route('projects.tracking.index', ['from' => '2026-12-02', 'to' => '2026-11-01']))->assertUnprocessable()->assertJsonValidationErrors('to');
    }

    public function test_tracking_does_not_grant_review_authority_and_hides_actions_after_handoff(): void
    {
        $users = $this->reviewers();
        $owner = User::factory()->create(['role' => 'student_org']);
        foreach (Project::REVIEW_STAGES as $role => $stage) {
            $project = $this->project($owner, $stage);
            if ($role === 'csa_director') {
                $project->forceFill(['csa_state' => 'submitted'])->save();
            }
            $expectedAction = $role === 'csa_director' ? 'projects.csa_compliance.show' : 'projects.show_review';
            $unassigned = User::factory()->create(['role' => $role, 'is_active' => true]);
            $unassignedView = $this->actingAs($unassigned)->get(route('projects.tracking.show', $project))->assertOk()->assertViewHas('canAct', false);
            if ($role !== 'csa_director') {
                $unassignedView->assertDontSee('href="'.route($expectedAction, $project).'"', false);
            }
            $this->actingAs($users[$role])->get(route('projects.tracking.show', $project))->assertOk()->assertViewHas('canAct', true)->assertSee('href="'.route($expectedAction, $project).'"', false);
            $project->update(['status' => 'csa_cleared']);
            $this->get(route('projects.tracking.show', $project))->assertOk()->assertSee('CSA cleared — fully approved')->assertDontSee('href="'.route('projects.show_review', $project).'"', false);
            $routeKey = ['celp_secretary' => 'secretary', 'coordinator' => 'coordinator', 'celp_head' => 'celp_head', 'csa_director' => 'csa'][$role];
            $reviewUrl = route('projects.'.$routeKey.'_review.update', $project);
            if ($role === 'csa_director') {
                $this->get(route('projects.show_review', $project))->assertRedirect(route('projects.csa_compliance.show', $project));
                $this->post($reviewUrl, ['action' => 'clear'])->assertSessionHasErrors('edit_token');
            } else {
                $this->get(route('projects.show_review', $project))->assertOk()->assertSee('Tracking only at this stage.')
                    ->assertDontSee('action="'.$reviewUrl.'"', false);
                $this->post($reviewUrl, ['action' => $role === 'celp_secretary' ? 'endorse' : 'approve'])->assertSessionHasErrors('review');
            }
            $this->assertSame('csa_cleared', $project->fresh()->status);
        }
        $project = $this->project($owner, 'approved');
        foreach (['celp_secretary', 'coordinator', 'celp_head'] as $role) {
            $this->actingAs($users[$role])->post(route('projects.csa_review.update', $project), ['action' => 'clear'])->assertForbidden();
        }
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_head_and_csa_decisions_notify_the_owner_with_accessible_tracking_links(): void
    {
        $users = $this->reviewers();
        $inactive = User::factory()->create(['role' => 'coordinator', 'is_active' => false]);
        $owner = User::factory()->create(['role' => 'college_department']);
        $outsider = User::factory()->create(['role' => 'student_org']);
        foreach ([['celp_head', 'endorsed_by_coordinator', 'celp_head', 'approve', 'approved'], ['celp_head', 'endorsed_by_coordinator', 'celp_head', 'return', 'returned_by_celp_head'], ['csa_director', 'approved', 'csa', 'clear', 'csa_cleared'], ['csa_director', 'approved', 'csa', 'return', 'returned_by_csa']] as [$actorRole, $stage, $routeKey, $action, $expected]) {
            DB::table('notifications')->delete();
            $project = $this->project($owner, $stage);
            $extra = [];
            if ($actorRole === 'csa_director') {
                $service = app(CsaComplianceService::class);
                $submission = DB::transaction(fn () => $service->openCycle($project));
                if ($action === 'clear') {
                    CsaRequirement::create(['project_id' => $project->id, 'title' => 'Required confirmation', 'is_required' => true]);
                    $requirement = $service->requirements($project)->firstOrFail();
                    DB::transaction(fn () => $service->save($project, $owner, $submission->edit_token, [$requirement->id => UploadedFile::fake()->createWithContent('confirmation.pdf', '%PDF-1.4 confirmation')], true));
                    $submission = $service->latest($project->fresh());
                    $submission->currentDocuments()->update(['review_status' => 'accepted']);
                }
                $extra['edit_token'] = $submission->fresh()->edit_token;
                DB::table('notifications')->delete();
            }
            if ($actorRole === 'csa_director' && $action === 'clear') {
                $this->actingAs($users[$actorRole])->post(route('projects.csa_compliance.review', $project), ['action' => 'accept_initial', 'edit_token' => $submission->fresh()->edit_token, 'comments' => 'Please print the LOI, obtain signatures, attach a photo, and upload it for final verification.'])->assertSessionHasNoErrors();
                $this->actingAs($owner)->post(route('projects.csa_compliance.signed_loi', $project), ['edit_token' => $submission->fresh()->edit_token, 'signed_loi' => UploadedFile::fake()->createWithContent('signed.pdf', '%PDF-1.4 signed')])->assertSessionHasNoErrors();
                DB::table('notifications')->delete();
                $this->actingAs($users[$actorRole])->post(route('projects.csa_compliance.final_verification', $project), ['action' => 'clear', 'edit_token' => $submission->fresh()->edit_token, 'signature_verified' => 1, 'printed_received' => 1])->assertSessionHasNoErrors();
            } else {
                $this->actingAs($users[$actorRole])->post(route('projects.'.$routeKey.'_review.update', $project), ['action' => $action, 'comments' => 'Decision details.'] + $extra)->assertSessionHasNoErrors();
            }
            $this->assertSame($expected, $project->fresh()->status);
            foreach ([$owner] as $recipient) {
                $notification = $recipient->notifications()->sole();
                $this->assertSame('/proposal-tracking/'.$project->id, $notification->data['url']);
                $this->assertSame($project->id, $notification->data['project_id']);
                $this->actingAs($recipient)->get($notification->data['url'])->assertOk();
            }
            $this->assertSame(0, $users[$actorRole]->notifications()->count());
            $this->assertSame(0, $users['celp_secretary']->notifications()->count());
            $this->assertSame(0, $users['coordinator']->notifications()->count());
            $this->assertSame(0, $inactive->notifications()->count());
            $this->assertSame(0, $outsider->notifications()->count());
            if ($expected === 'returned_by_celp_head') {
                $this->assertSame(0, $users['csa_director']->notifications()->count());
            }
        }
    }

    public function test_bell_notifications_and_approval_survive_mail_failure(): void
    {
        $users = $this->reviewers();
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = $this->project($owner, 'endorsed_by_coordinator');
        Event::listen(MessageSending::class, static function (): void {
            throw new \RuntimeException('Simulated mail outage');
        });
        $this->actingAs($users['celp_head'])->post(route('projects.celp_head_review.update', $project), ['action' => 'approve'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('approved', $project->fresh()->status);
        $this->assertSame(1, $owner->notifications()->count());
        foreach ([$users['celp_secretary'], $users['coordinator'], $users['csa_director']] as $recipient) {
            $this->assertSame(0, $recipient->notifications()->count());
        }
    }

    public function test_status_and_history_roll_back_together_without_notifications_if_history_cannot_be_saved(): void
    {
        $users = $this->reviewers();
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = $this->project($owner, 'endorsed_by_coordinator');
        AuditLog::creating(static function (): void {
            throw new \RuntimeException('Simulated history failure');
        });
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($users['celp_head'])->post(route('projects.celp_head_review.update', $project), ['action' => 'approve']);
            $this->fail('The decision must roll back when its history cannot be recorded.');
        } catch (\RuntimeException $error) {
            $this->assertSame('Simulated history failure', $error->getMessage());
        } finally {
            AuditLog::flushEventListeners();
        }
        $this->assertSame('endorsed_by_coordinator', $project->fresh()->status);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_own_documents_are_available_from_tracking_but_other_initiators_and_participants_are_denied(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = $this->project($owner);
        $attachment = ProjectAttachment::create(['project_id' => $project->id, 'file_name' => 'proposal.pdf', 'file_path' => 'project_attachments/tracking.pdf', 'file_data' => '%PDF-1.4 tracking', 'file_mime' => 'application/pdf', 'mime_type' => 'application/pdf', 'file_size' => 17]);
        $urls = [route('projects.attachments.preview', $attachment), route('projects.attachments.preview.content', $attachment), route('projects.attachments.download', $attachment)];
        $this->actingAs($owner)->get($urls[0])->assertOk()->assertSee('Back to Tracking')->assertSee(route('projects.tracking.show', $project), false);
        $this->get($urls[1])->assertOk()->assertContent('%PDF-1.4 tracking');
        $this->get($urls[2])->assertOk();
        $this->get(route('projects.show_review', $project))->assertForbidden();
        foreach (['student_org', 'college_department', 'participant'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            foreach ($urls as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
    }

    private function trackingDocument(string $html): DOMXPath
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument;
            $document->loadHTML('<?xml encoding="UTF-8">'.$html);

            return new DOMXPath($document);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    protected function project(User $owner, string $status = 'submitted', ?string $title = null): Project
    {
        return Project::create(['title' => $title ?? 'Tracking '.$status, 'description' => 'Community activity proposal.', 'created_by' => $owner->id, 'status' => $status]);
    }

    protected function reviewers(): array
    {
        $users = [];
        foreach (ProjectTrackingService::STAFF_ROLES as $role) {
            $users[$role] = User::factory()->create(['role' => $role, 'is_active' => true]);
            DB::table('workflow_stage_assignments')->where('stage', $role)->update(['user_id' => $users[$role]->id]);
        }

        return $users;
    }
}
