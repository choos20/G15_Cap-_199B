<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Announcement;
use App\Models\CsaDocument;
use App\Models\CsaRequirement;
use App\Models\CsaSignedLoiReview;
use App\Models\CsaSubmission;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Models\User;
use App\Notifications\ProjectStatusChanged;
use App\Services\CsaComplianceService;
use App\Services\DocumentPreviewService;
use App\Support\CsaUploadLimits;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesCsaComplianceSchema;
use Tests\Support\DocumentFixtures;
use Tests\TestCase;

class CsaComplianceTest extends TestCase
{
    use CreatesCsaComplianceSchema;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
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
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->string('status')->default('submitted');
            $table->string('csa_location')->nullable();
            $table->boolean('csa_overnight_physical')->nullable();
            $table->boolean('csa_has_speaker')->nullable();
            $table->boolean('csa_budget_applicable')->nullable();
            $table->text('review_comments')->nullable();
            $table->timestamp('notification_seen_at')->nullable();
            $table->unsignedInteger('volunteers_count')->default(0);
            $table->unsignedInteger('hours_rendered')->default(0);
            $table->softDeletes('archived_at');
            $table->timestamps();
        });
        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('project_id')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->default('General');
            $table->string('status')->default('draft');
            $table->unsignedInteger('slots_needed')->nullable();
            $table->timestamp('application_deadline')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('event_date')->nullable();
            $table->string('event_location')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        Schema::create('volunteer_applications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('announcement_id');
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('pending');
            $table->timestamps();
        });
        Schema::create('project_attachments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->string('file_name');
            $table->string('file_path');
            $table->binary('file_data')->nullable();
            $table->string('file_mime')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('file_sha256', 64)->nullable();
            $table->string('file_disk', 20)->nullable();
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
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

    public function test_signed_loi_requires_csa_verification_and_printed_copies_before_clearance(): void
    {
        $this->standard('Letter of Intent');
        $this->standard('Participant list');
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $this->submitAll($owner, $project);
        $documents = $this->latest($project)->currentDocuments()->get();
        $decisions = $documents->mapWithKeys(fn ($doc) => [$doc->id => ['status' => 'accepted']])->all();
        $this->review($csa, $project, 'clear', $decisions)->assertSessionHasErrors('compliance');
        $this->actingAs($csa)->post(route('projects.csa_compliance.review', $project), [
            'edit_token' => $this->latest($project)->edit_token, 'action' => 'accept_initial', 'decisions' => $decisions,
            'comments' => 'Please print the LOI, obtain the required signatures, attach a photo, and upload it for final verification.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('awaiting_signed_loi', $project->fresh()->csa_state);
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertOk()->assertSee('Please print the LOI')->assertSee('CSA has not attached an LOI template')->assertDontSee('Download CSA LOI template')->assertDontSee('Required signatory')->assertDontSee('Printed copies to deliver');
        $staleToken = $this->latest($project)->edit_token;
        $this->actingAs($this->user('student_org'))->post(route('projects.csa_compliance.signed_loi', $project), ['edit_token' => $staleToken, 'signed_loi' => $this->pdf('other.pdf')])->assertForbidden();
        $this->actingAs($owner);
        $this->post(route('projects.csa_compliance.signed_loi', $project), ['edit_token' => $this->latest($project)->edit_token, 'signed_loi' => $this->pdf('signed.pdf')])->assertSessionHasNoErrors();
        $this->assertSame('signed_loi_submitted', $project->fresh()->csa_state);
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertOk()->assertSee('Preview signed LOI')->assertSee('Download signed LOI');
        $token = $this->latest($project)->edit_token;
        $this->actingAs($owner)->post(route('projects.csa_compliance.final_verification', $project), ['edit_token' => $token, 'action' => 'clear', 'signature_verified' => 1, 'printed_received' => 1])->assertForbidden();
        $this->actingAs($csa)->post(route('projects.csa_compliance.final_verification', $project), ['edit_token' => $staleToken, 'action' => 'clear', 'signature_verified' => 1, 'printed_received' => 1])->assertSessionHasErrors('compliance');
        $this->actingAs($csa)->post(route('projects.csa_compliance.final_verification', $project), ['edit_token' => $token, 'action' => 'clear'])->assertSessionHasErrors(['signature_verified', 'printed_received']);
        $this->post(route('projects.csa_compliance.final_verification', $project), ['edit_token' => $token, 'action' => 'correct', 'reason' => 'Wrong signatory.'])->assertSessionHasNoErrors();
        $this->assertSame('signed_loi_correction', $project->fresh()->csa_state);
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertSee('Wrong signatory.');
        $this->post(route('projects.csa_compliance.signed_loi', $project), ['edit_token' => $this->latest($project)->edit_token, 'signed_loi' => $this->pdf('corrected.pdf')])->assertSessionHasNoErrors();
        $this->actingAs($csa)->post(route('projects.csa_compliance.final_verification', $project), ['edit_token' => $this->latest($project)->edit_token, 'action' => 'clear', 'signature_verified' => 1, 'printed_received' => 1])->assertSessionHasNoErrors();
        $this->assertSame('csa_cleared', $project->fresh()->status);
        $this->assertSame(2, $this->latest($project)->currentDocuments()->where('review_status', 'accepted')->count());
        $activity = Announcement::where('project_id', $project->id)->where('category', 'Volunteer recruitment')->firstOrFail();
        $this->assertSame('draft', $activity->status);
        $this->actingAs($owner)->get(route('student_org.activities', ['tab' => 'all']))
            ->assertOk()->assertSee($project->title)->assertSee('Draft')
            ->assertSee('CSA cleared · Ready for announcement')->assertSee('Continue setup');
    }

    public function test_initiator_can_preview_download_and_replace_signed_loi_while_csa_verification_is_pending(): void
    {
        $this->standard('Letter of Intent');
        $this->standard('Participant list');
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $this->submitAll($owner, $project);
        $documents = $this->latest($project)->currentDocuments()->get();
        $decisions = $documents->mapWithKeys(fn ($doc) => [$doc->id => ['status' => 'accepted']])->all();

        $this->actingAs($csa)->post(route('projects.csa_compliance.review', $project), [
            'edit_token' => $this->latest($project)->edit_token,
            'action' => 'accept_initial',
            'decisions' => $decisions,
            'comments' => 'Upload the signed LOI for final verification.',
        ])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('projects.csa_compliance.signed_loi', $project), [
            'edit_token' => $this->latest($project)->edit_token,
            'signed_loi' => $this->pdf('signed-v1.pdf', 'first signed copy'),
        ])->assertSessionHasNoErrors();

        $submission = $this->latest($project);
        $review = CsaSignedLoiReview::where('submission_id', $submission->id)->firstOrFail();
        $firstDocument = $review->signedDocument;
        $this->assertNotNull($firstDocument);
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))
            ->assertOk()->assertSee('signed-v1.pdf')->assertSee('Preview signed LOI')
            ->assertSee('Download signed LOI')->assertSee('Replace submitted LOI');
        $this->get(route('csa.documents.preview', $firstDocument))->assertOk();
        $this->assertStringContainsString('%PDF-1.4 first signed copy', $this->get(route('csa.documents.download', $firstDocument))->assertOk()->streamedContent());

        $staleToken = $submission->edit_token;
        $this->actingAs($owner)->post(route('projects.csa_compliance.signed_loi', $project), [
            'edit_token' => $staleToken,
            'signed_loi' => $this->pdf('signed-v2.pdf', 'replacement signed copy'),
        ])->assertSessionHasNoErrors();

        $updatedSubmission = $this->latest($project);
        $updatedReview = CsaSignedLoiReview::where('submission_id', $updatedSubmission->id)->firstOrFail();
        $secondDocument = $updatedReview->signedDocument;
        $this->assertNotNull($secondDocument);
        $this->assertNotSame($firstDocument->id, $secondDocument->id);
        $this->assertNotNull($firstDocument->fresh()->replaced_at);
        $this->assertSame('signed_loi_submitted', $project->fresh()->csa_state);
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))
            ->assertOk()->assertSee('signed-v2.pdf')->assertSee('Preview signed LOI')
            ->assertSee('Download signed LOI')->assertSee('Replace submitted LOI');
        $this->get(route('csa.documents.preview', $secondDocument))->assertOk();
        $this->assertStringContainsString('replacement signed copy', $this->get(route('csa.documents.download', $secondDocument))->assertOk()->streamedContent());

        $this->actingAs($csa)->post(route('projects.csa_compliance.final_verification', $project), [
            'edit_token' => $staleToken,
            'action' => 'clear',
            'signature_verified' => 1,
            'printed_received' => 1,
        ])->assertSessionHasErrors('compliance');
        $this->post(route('projects.csa_compliance.final_verification', $project), [
            'edit_token' => $updatedSubmission->edit_token,
            'action' => 'clear',
            'signature_verified' => 1,
            'printed_received' => 1,
        ])->assertSessionHasNoErrors();
    }

    public function test_csa_loi_template_is_shown_only_when_csa_attaches_one(): void
    {
        $template = $this->form('csa');
        $loi = $this->standard('Letter of Intent', $template->id);
        $this->standard('Participant list');
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $this->submitAll($owner, $project);
        $documents = $this->latest($project)->currentDocuments()->get();
        $decisions = $documents->mapWithKeys(fn ($doc) => [$doc->id => ['status' => 'accepted']])->all();

        $this->actingAs($csa)->post(route('projects.csa_compliance.review', $project), [
            'edit_token' => $this->latest($project)->edit_token,
            'action' => 'accept_initial',
            'decisions' => $decisions,
            'comments' => 'Download the CSA template, sign it, and upload the signed LOI.',
        ])->assertSessionHasNoErrors();

        $response = $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project));
        $response->assertOk()->assertSee('Download CSA LOI template')->assertDontSee('CSA has not attached an LOI template');
        $loiRequirement = app(CsaComplianceService::class)->submissionRequirements($this->latest($project))->firstWhere('title', 'Letter of Intent');
        $this->actingAs($owner)->get(route('csa.requirements.form', $loiRequirement))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_csa_can_upload_and_replace_the_project_loi_template(): void
    {
        $this->standard('Letter of Intent');
        $this->standard('Participant list');
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $this->submitAll($owner, $project);
        $documents = $this->latest($project)->currentDocuments()->get();
        $decisions = $documents->mapWithKeys(fn ($doc) => [$doc->id => ['status' => 'accepted']])->all();

        $this->actingAs($csa)->post(route('projects.csa_compliance.review', $project), [
            'edit_token' => $this->latest($project)->edit_token,
            'action' => 'accept_initial',
            'decisions' => $decisions,
            'comments' => 'Use the attached template, sign it, and upload the signed LOI.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($csa)->get(route('projects.csa_compliance.show', $project))
            ->assertOk()->assertSee('Attach an optional CSA LOI template')->assertSee('Upload LOI template');
        $firstToken = $this->latest($project)->edit_token;
        $this->post(route('projects.csa_compliance.loi_template', $project), [
            'edit_token' => $firstToken,
            'loi_template' => $this->pdf('loi-template-v1.pdf'),
        ])->assertSessionHasNoErrors();

        $firstRequirement = app(CsaComplianceService::class)->requirements($project->fresh())->firstWhere('title', 'Letter of Intent');
        $firstTemplateId = $firstRequirement->template_id;
        $this->assertNotNull($firstTemplateId);
        $this->assertSame('loi-template-v1.pdf', Template::findOrFail($firstTemplateId)->original_name);
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))
            ->assertOk()->assertSee('Download CSA LOI template')->assertSee('loi-template-v1.pdf');

        $this->actingAs($csa)->post(route('projects.csa_compliance.loi_template', $project), [
            'edit_token' => $this->latest($project)->edit_token,
            'loi_template' => $this->pdf('loi-template-v2.pdf'),
        ])->assertSessionHasNoErrors();

        $secondRequirement = app(CsaComplianceService::class)->requirements($project->fresh())->firstWhere('title', 'Letter of Intent');
        $this->assertNotSame($firstTemplateId, $secondRequirement->template_id);
        $this->assertSame('loi-template-v2.pdf', Template::findOrFail($secondRequirement->template_id)->original_name);
        $this->assertDatabaseHas('templates', ['id' => $firstTemplateId, 'original_name' => 'loi-template-v1.pdf']);
        $this->actingAs($csa)->get(route('projects.csa_compliance.show', $project))
            ->assertOk()->assertSee('Replace LOI template')->assertSee('loi-template-v2.pdf');
    }

    public function test_location_and_activity_conditions_select_the_correct_requirements(): void
    {
        foreach ([
            ['Common', 'classified', 'always'], ['In-campus form', 'in_campus', 'always'],
            ['Within form', 'within_province', 'always'], ['Outside form', 'outside_province', 'always'],
            ['Waiver', 'classified', 'waiver_medical'], ['Budget', 'classified', 'budget'],
            ['Speaker', 'classified', 'speaker'],
        ] as [$title, $scope, $condition]) {
            CsaRequirement::create(['title' => $title, 'location_scope' => $scope, 'condition_key' => $condition, 'is_active' => true, 'is_required' => true]);
        }
        $owner = $this->user('student_org');
        foreach ([
            ['in_campus', 0, 1, 0, ['Common', 'In-campus form', 'Speaker']],
            ['in_campus', 1, 0, 1, ['Common', 'In-campus form', 'Waiver', 'Budget']],
            ['within_province', 0, 0, 0, ['Common', 'Within form', 'Waiver']],
            ['outside_province', 0, 0, 0, ['Common', 'Outside form', 'Waiver', 'Budget']],
            [null, 0, 0, 0, []],
        ] as [$location, $physical, $speaker, $budget, $expected]) {
            $project = Project::create(['title' => 'Activity', 'description' => 'Description', 'created_by' => $owner->id, 'status' => 'approved', 'csa_location' => $location, 'csa_overnight_physical' => $physical, 'csa_has_speaker' => $speaker, 'csa_budget_applicable' => $budget]);
            app(CsaComplianceService::class)->openCycle($project);
            $actual = app(CsaComplianceService::class)->requirements($project)->pluck('title')->all();
            sort($expected);
            sort($actual);
            $this->assertSame($expected, $actual);
        }
    }

    public function test_within_province_proposal_completes_endorsement_additional_request_and_clearance(): void
    {
        foreach ([['Within province form', 'within_province', 'always'], ['Participant list', 'classified', 'always'], ['Waiver', 'classified', 'waiver_medical'], ['Outside province form', 'outside_province', 'always'], ['Speaker data', 'classified', 'speaker']] as [$title, $scope, $condition]) {
            CsaRequirement::create(['title' => $title, 'location_scope' => $scope, 'condition_key' => $condition, 'is_active' => true, 'is_required' => true]);
        }
        $owner = $this->user('student_org');
        $this->actingAs($owner)->withSession(['project_submission_token' => 'csa-flow'])->post(route('projects.store'), [
            'submission_token' => 'csa-flow', 'title' => 'Community activity', 'description' => 'Within the province.',
            'csa_location' => 'within_province', 'csa_overnight_physical' => 0, 'csa_has_speaker' => 0, 'csa_budget_applicable' => 0,
            'attachments' => [$this->pdf('proposal.pdf')],
        ])->assertSessionHasNoErrors();
        $project = Project::where('created_by', $owner->id)->firstOrFail();
        foreach ([['celp_secretary', 'secretary', 'endorse'], ['coordinator', 'coordinator', 'endorse'], ['celp_head', 'celp_head', 'approve']] as [$role, $route, $action]) {
            $this->actingAs($this->user($role))->post(route('projects.'.$route.'_review.update', $project), ['action' => $action])->assertSessionHasNoErrors();
        }
        $project = $project->fresh();
        $items = app(CsaComplianceService::class)->requirements($project->fresh());
        $this->assertEqualsCanonicalizing(['Within province form', 'Participant list', 'Waiver'], $items->pluck('title')->all());
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertOk()->assertSee('Within province form')->assertDontSee('Outside province form');
        $this->submitAll($owner, $project);
        $csa = $this->user('csa_director');
        $this->actingAs($csa)->post(route('projects.csa_compliance.requirements', $project), [
            'edit_token' => $this->latest($project)->edit_token, 'title' => 'Special permit',
            'instructions' => 'Provide the special permit.', 'is_required' => 1,
        ])->assertSessionHasNoErrors();
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertOk()->assertSee('Special permit');
        $additional = app(CsaComplianceService::class)->requirements($project->fresh())->firstWhere('title', 'Special permit');
        $this->save($owner, $project, [$additional->id => $this->pdf('permit.pdf')], 'submit')->assertSessionHasNoErrors();
        $decisions = $this->latest($project)->currentDocuments()->get()->mapWithKeys(fn ($document) => [$document->id => ['status' => 'accepted']])->all();
        $this->completeClearance($csa, $project, $decisions);
        $this->assertSame('csa_cleared', $project->fresh()->status);
    }

    public function test_csa_controls_standard_requirements_and_only_csa_forms_can_be_attached(): void
    {
        $csa = $this->user('csa_director');
        $form = $this->form('csa');
        $attributes = ['title' => 'CSA cover sheet', 'instructions' => 'Complete and sign the cover sheet.', 'is_required' => 1, 'is_active' => 1, 'template_id' => $form->id];
        foreach (['student_org', 'college_department', 'participant', 'celp_head'] as $role) {
            $this->actingAs($this->user($role))->get(route('csa.requirements.index'))->assertForbidden();
            $this->post(route('csa.requirements.store'), $attributes)->assertForbidden();
        }
        $this->actingAs($csa)->post(route('csa.requirements.store'), $attributes)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('csa_requirements', ['title' => 'CSA cover sheet', 'project_id' => null]);
        $this->get(route('csa.requirements.index'))->assertOk()->assertSee('CSA cover sheet');
        $attributes['template_id'] = $this->form('celp')->id;
        $this->post(route('csa.requirements.store'), $attributes)->assertSessionHasErrors('template_id');
    }

    public function test_head_endorsement_opens_a_linked_checklist_and_freezes_proposal_files(): void
    {
        $this->standard();
        foreach (['student_org', 'college_department'] as $role) {
            [$owner, $project] = $this->endorsed($role);
            $this->assertSame('awaiting_submission', $project->csa_state);
            $this->assertSame(1, $project->csa_review_cycle);
            $submission = $this->latest($project);
            $this->assertSame('draft', $submission->status);
            $this->assertCount(1, $submission->endorsement_snapshot['document_ids']);
            $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertOk()
                ->assertSee('CSA cover sheet')->assertSee('Save draft')->assertSee('Submission history')->assertSee('Preview new file')->assertSee('Proposal &amp; endorsement', false);
            $this->get(route('projects.tracking.show', $project))->assertOk()->assertSee('3 of 4 complete')->assertSee('Awaiting CSA requirements from the project initiator.');
            $this->post(route('projects.update', $project), ['title' => 'Changed endorsed title', 'description' => 'Changed'])->assertForbidden();
        }
    }

    public function test_pi_csa_entry_opens_the_existing_checklist_or_lets_the_pi_choose_an_activity(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();

        $this->actingAs($owner)->get(route('student_org.csa_compliance'))
            ->assertRedirect(route('projects.csa_compliance.show', $project));

        $second = Project::create([
            'title' => 'Second endorsed activity',
            'description' => 'Another endorsed activity.',
            'created_by' => $owner->id,
            'status' => 'approved',
        ]);

        $this->actingAs($owner)->get(route('student_org.csa_compliance'))
            ->assertOk()
            ->assertSee('Community outreach')
            ->assertSee('Second endorsed activity')
            ->assertSee('Open CSA requirements');

        $this->actingAs($this->user('participant'))->get(route('student_org.csa_compliance'))->assertForbidden();
        $this->assertDatabaseHas('projects', ['id' => $second->id, 'status' => 'approved']);
    }

    public function test_unendorsed_and_other_organizations_cannot_submit_and_participants_have_no_access(): void
    {
        $owner = $this->user('student_org');
        $pending = Project::create(['title' => 'Pending CELP proposal', 'created_by' => $owner->id, 'status' => 'submitted']);
        $this->actingAs($owner)->post(route('projects.csa_compliance.start', $pending))->assertForbidden();
        [$other, $project] = $this->endorsed();
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertForbidden();
        $this->post(route('projects.csa_compliance.start', $project))->assertForbidden();
        $this->post(route('projects.csa_compliance.save', $project), ['action' => 'save', 'edit_token' => $this->latest($project)->edit_token])->assertForbidden();
        $this->actingAs($this->user('participant'))->get(route('projects.csa_compliance.show', $project))->assertForbidden();
        $this->post(route('projects.csa_compliance.review', $project))->assertForbidden();
    }

    public function test_drafts_are_private_and_submission_requires_every_required_document(): void
    {
        $this->standard();
        $this->standard('Partner confirmation');
        [$owner, $project] = $this->endorsed();
        $requirements = app(CsaComplianceService::class)->requirements($project);
        $this->save($owner, $project, [$requirements[0]->id => $this->pdf()], 'save')->assertSessionHasNoErrors();
        $draft = $this->latest($project);
        $document = $draft->currentDocuments()->firstOrFail();
        $this->assertSame('draft', $draft->status);
        $this->actingAs($owner)->get(route('csa.documents.preview', $document))->assertOk();
        $download = $this->get(route('csa.documents.download', $document))->assertOk();
        $this->assertStringContainsString('private', $download->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $download->headers->get('Cache-Control'));
        $this->actingAs($this->user('csa_director'))->get(route('csa.documents.download', $document))->assertForbidden();
        $this->get(route('projects.csa_compliance.show', $project))->assertOk()->assertDontSee('compliance.pdf');
        $this->save($owner, $project, [], 'submit')->assertSessionHasErrors('documents.'.$requirements[1]->id);
        $this->assertSame('awaiting_submission', $project->fresh()->csa_state);
        $this->save($owner, $project, [$requirements[1]->id => $this->pdf('partner.pdf')], 'submit')->assertSessionHasNoErrors();
        $this->assertSame('submitted', $this->latest($project)->status);
        $this->assertSame('submitted', $project->fresh()->csa_state);
        $this->actingAs($this->user('csa_director'))->get(route('csa.documents.download', $document))->assertOk();
    }

    public function test_submission_without_a_configured_checklist_and_files_for_another_activity_are_rejected(): void
    {
        [$owner, $project] = $this->endorsed();
        $this->save($owner, $project, [], 'submit')->assertSessionHasErrors('compliance');
        $otherProject = Project::create(['title' => 'Another activity', 'created_by' => $this->user('college_department')->id, 'status' => 'approved']);
        $foreign = CsaRequirement::create(['project_id' => $otherProject->id, 'title' => 'Other activity document']);
        $this->save($owner, $project, [$foreign->id => $this->pdf()], 'save')->assertSessionHasErrors('documents');
        $this->assertDatabaseCount('csa_documents', 1);
    }

    public function test_a_submitted_package_is_locked_and_stale_save_requests_cannot_duplicate_it(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();
        $token = $this->latest($project)->edit_token;
        $this->submitAll($owner, $project);
        $this->actingAs($owner)->post(route('projects.csa_compliance.save', $project), ['action' => 'submit', 'edit_token' => $token])->assertSessionHasErrors('compliance');
        $this->assertDatabaseCount('csa_submissions', 1);
        $this->assertSame(1, AuditLog::where('action', 'project.csa_submitted')->count());
    }

    public function test_csa_cannot_clear_unsubmitted_or_unaccepted_requirements_or_bypass_the_checklist(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $this->review($csa, $project, 'clear')->assertSessionHasErrors('compliance');
        $this->submitAll($owner, $project);
        $this->review($csa, $project, 'clear')->assertSessionHasErrors('compliance');
        $this->actingAs($csa)->post(route('projects.csa_review.update', $project), ['action' => 'clear'])->assertSessionHasErrors('edit_token');
        $this->assertSame('approved', $project->fresh()->status);
        $this->assertFalse($project->fresh()->canConductActivity());
    }

    public function test_document_corrections_create_a_new_version_and_preserve_celp_endorsements(): void
    {
        $this->standard();
        $this->standard('Partner confirmation');
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $this->submitAll($owner, $project);
        $first = $this->latest($project);
        $documents = $first->currentDocuments()->orderBy('id')->get();
        $this->review($csa, $project, 'request_documents', [
            $documents[0]->id => ['status' => 'accepted'],
            $documents[1]->id => ['status' => 'needs_correction', 'comments' => 'Please add the partner signature.'],
        ], 'Please submit the signed partner confirmation.')->assertSessionHasNoErrors();
        $this->assertSame('approved', $project->fresh()->status);
        $this->assertSame('changes_requested', $project->fresh()->csa_state);
        $this->save($owner, $project, [], 'submit')->assertSessionHasErrors('documents.'.$documents[1]->requirement_id);
        $this->save($owner, $project, [$documents[1]->requirement_id => $this->pdf('signed-partner.pdf', 'new signed contents')], 'submit')->assertSessionHasNoErrors();
        $latest = $this->latest($project);
        $this->assertSame(2, $latest->version);
        $this->assertSame('accepted', $latest->currentDocuments()->where('requirement_id', $documents[0]->requirement_id)->firstOrFail()->review_status);
        $this->assertSame('changes_requested', $first->fresh()->status);
        $this->assertSame('pending', $latest->currentDocuments()->where('requirement_id', $documents[1]->requirement_id)->firstOrFail()->review_status);
        $this->actingAs($owner)->get(route('projects.tracking.show', $project))->assertOk()->assertSee('3 of 4 complete');
        $this->assertStringContainsString('original contents', $this->get(route('csa.documents.download', $documents[1]))->assertOk()->streamedContent());
        $this->assertSame(0, AuditLog::where('action', 'project.resubmitted')->count());
    }

    public function test_additional_requests_have_a_reason_and_a_deadline_and_return_directly_to_csa(): void
    {
        $standard = $this->standard();
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $this->submitAll($owner, $project);
        $attributes = ['edit_token' => $this->latest($project)->edit_token, 'title' => 'Activity-specific confirmation', 'is_required' => 1, 'instructions' => 'Provide confirmation for the revised venue.', 'due_date' => now('Asia/Manila')->addWeek()->format('Y-m-d')];
        $this->actingAs($csa)->post(route('projects.csa_compliance.requirements', $project), $attributes)->assertSessionHasNoErrors();
        $this->assertSame('changes_requested', $project->fresh()->csa_state);
        $this->assertSame('approved', $project->fresh()->status);
        $this->assertCount(2, app(CsaComplianceService::class)->requirements($project));
        $standard->update(['title' => 'A renamed future requirement']);
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertOk()->assertSee('CSA cover sheet')->assertSee('Activity-specific confirmation')->assertDontSee('A renamed future requirement');
        $this->save($owner, $project, [], 'submit')->assertSessionHasErrors();
    }

    public function test_clearance_requires_acceptance_and_completes_the_four_step_tracker(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $this->submitAll($owner, $project);
        $document = $this->latest($project)->currentDocuments()->firstOrFail();
        $project->forceFill(['notification_seen_at' => now()])->save();
        $this->completeClearance($csa, $project, [$document->id => ['status' => 'accepted']]);
        $this->assertNull($project->fresh()->notification_seen_at);
        $this->assertTrue($project->fresh()->canConductActivity());
        $this->assertSame('cleared', $this->latest($project)->status);
        $this->actingAs($owner)->get(route('projects.tracking.show', $project))->assertOk()->assertSee('4 of 4 complete');
        $this->get(route('projects.csa_compliance.show', $project))->assertOk()->assertDontSee('name="documents[', false)->assertDontSee('Submit for CSA clearance');
        $this->review($csa, $project, 'amendment', [], 'A stale amendment request')->assertForbidden();
    }

    public function test_proposal_amendments_restart_celp_and_keep_the_previous_endorsed_files(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $this->actingAs($csa)->post(route('projects.csa_compliance.requirements', $project), ['edit_token' => $this->latest($project)->edit_token, 'title' => 'Activity-specific document', 'instructions' => 'Provide the activity-specific confirmation.', 'is_required' => 1])->assertSessionHasNoErrors();
        $snapshot = CsaDocument::whereNull('requirement_id')->firstOrFail();
        $original = $project->attachments()->firstOrFail();
        $project->forceFill(['notification_seen_at' => now()])->save();
        $this->review($csa, $project, 'amendment', [], 'Update the activity scope and seek new endorsement.')->assertSessionHasNoErrors();
        $this->assertNull($project->fresh()->notification_seen_at);
        $this->assertSame('returned_by_csa', $project->fresh()->status);
        $this->actingAs($owner)->post(route('projects.update', $project), [
            'title' => 'Amended outreach activity', 'description' => 'Updated scope.',
            'csa_location' => 'in_campus', 'csa_overnight_physical' => 0, 'csa_has_speaker' => 0, 'csa_budget_applicable' => 0,
            'remove_attachments' => [$original->id], 'attachments' => [$this->pdf('amended-proposal.pdf')],
        ])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $project->fresh()->status);
        $this->get(route('projects.tracking.show', $project))->assertOk()->assertSee('0 of 4 complete');
        $this->assertStringContainsString('endorsed original', $this->get(route('csa.documents.download', $snapshot))->assertOk()->streamedContent());
        $this->assertDatabaseMissing('project_attachments', ['id' => $original->id]);
        $this->assertSame(1, CsaSubmission::count());
        foreach ([['celp_secretary', 'secretary', 'endorse'], ['coordinator', 'coordinator', 'endorse'], ['celp_head', 'celp_head', 'approve']] as [$role, $stage, $action]) {
            $this->actingAs($this->user($role))->post(route('projects.'.$stage.'_review.update', $project), ['action' => $action])->assertSessionHasNoErrors();
        }
        $this->assertSame(2, $project->fresh()->csa_review_cycle);
        $this->assertCount(2, app(CsaComplianceService::class)->requirements($project->fresh()));
        $this->assertSame(2, CsaSubmission::count());
        $this->assertSame('awaiting_submission', $project->fresh()->csa_state);
    }

    public function test_checklist_form_download_pins_the_form_version_and_files_stay_private(): void
    {
        $form = $this->form('csa');
        $version = TemplateVersion::create(['template_id' => $form->id, 'version_number' => 1, 'original_name' => 'original-csa.pdf', 'file_path' => 'forms/original.pdf', 'file_data' => '%PDF-1.4 original version', 'file_mime' => 'application/pdf']);
        $this->standard('CSA cover sheet', $form->id);
        [$owner, $project] = $this->endorsed();
        $requirement = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $this->assertSame($version->id, $requirement->template_version_id);
        $form->update(['file_data' => '%PDF-1.4 replacement version']);
        $contents = $this->actingAs($owner)->get(route('csa.requirements.form', $requirement))->assertOk()->streamedContent();
        $this->assertStringContainsString('original version', $contents);
        $this->assertStringNotContainsString('replacement version', $contents);
        $this->actingAs($this->user('student_org'))->get(route('csa.requirements.form', $requirement))->assertForbidden();
    }

    public function test_existing_clearances_are_preserved_and_archived_records_cannot_be_changed(): void
    {
        $owner = $this->user('student_org');
        $legacy = Project::create(['title' => 'Existing cleared activity', 'created_by' => $owner->id, 'status' => 'csa_cleared']);
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $legacy))->assertOk()->assertSee('Its existing clearance and proposal history are retained.');
        $this->assertTrue($legacy->canConductActivity());
        [$owner, $project] = $this->endorsed();
        $token = $this->latest($project)->edit_token;
        $project->delete();
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertOk()->assertSee('This proposal is archived.');
        $this->post(route('projects.csa_compliance.save', $project), ['edit_token' => $token, 'action' => 'save'])->assertNotFound();
    }

    public function test_a_stale_checklist_or_foreign_review_decision_is_rejected(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $oldToken = $this->latest($project)->edit_token;
        $this->save($owner, $project, [], 'save')->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('projects.csa_compliance.save', $project), ['action' => 'save', 'edit_token' => $oldToken])->assertSessionHasErrors('compliance');
        $this->submitAll($owner, $project);
        $this->review($csa, $project, 'save_review', [999 => ['status' => 'accepted']])->assertSessionHasErrors('compliance');
        $this->review($csa, $project, 'request_documents', [], '')->assertSessionHasErrors('comments');
    }

    public function test_csa_can_apply_new_standards_to_an_existing_draft_without_duplicating_items(): void
    {
        [$owner, $project] = $this->endorsed();
        $this->standard();
        $csa = $this->user('csa_director');
        $this->actingAs($csa)->post(route('projects.csa_compliance.apply_standard', $project), ['edit_token' => $this->latest($project)->edit_token])->assertSessionHasNoErrors();
        $this->assertCount(1, app(CsaComplianceService::class)->requirements($project));
        $this->post(route('projects.csa_compliance.apply_standard', $project), ['edit_token' => $this->latest($project)->edit_token])->assertSessionHasErrors('compliance');
        $this->submitAll($owner, $project);
        $this->assertSame('submitted', $project->fresh()->csa_state);
    }

    public function test_csa_documents_support_word_and_excel_and_survive_ephemeral_storage_loss(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();
        $requirement = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        foreach (['docx', 'xlsx'] as $extension) {
            $bytes = DocumentFixtures::{$extension}();
            $this->save($owner, $project, [$requirement->id => UploadedFile::fake()->createWithContent('requirement.'.$extension, $bytes)], 'save')->assertSessionHasNoErrors();
            $document = $this->latest($project)->currentDocuments()->firstOrFail();
            Storage::disk('local')->delete($document->file_path);
            $this->get(route('csa.documents.content', $document))->assertOk()->assertContent($bytes)->assertHeader('X-Document-SHA256', hash('sha256', $bytes));
            $this->get(route('csa.documents.preview', $document))->assertOk()->assertSee('Back to CSA compliance');
        }
    }

    public function test_unsent_and_replaced_draft_files_never_become_visible_to_reviewers(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();
        $csa = $this->user('csa_director');
        $requirement = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $this->save($owner, $project, [$requirement->id => $this->pdf('private-draft.pdf')], 'save')->assertSessionHasNoErrors();
        $private = $this->latest($project)->currentDocuments()->firstOrFail();
        $this->save($owner, $project, [$requirement->id => $this->pdf('submitted-file.pdf')], 'submit')->assertSessionHasNoErrors();
        $this->actingAs($csa)->get(route('csa.documents.download', $private))->assertForbidden();

        [$owner, $project] = $this->endorsed();
        $requirement = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $this->save($owner, $project, [$requirement->id => $this->pdf('never-submitted.pdf')], 'save')->assertSessionHasNoErrors();
        $private = $this->latest($project)->currentDocuments()->firstOrFail();
        $this->review($csa, $project, 'amendment', [], 'Update the endorsed activity scope.')->assertSessionHasNoErrors();
        $this->actingAs($csa)->get(route('csa.documents.download', $private))->assertForbidden();
    }

    public function test_a_damaged_office_upload_returns_to_the_checklist_without_replacing_a_saved_draft(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();
        $requirement = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $this->save($owner, $project, [$requirement->id => $this->pdf('saved.pdf')], 'save')->assertSessionHasNoErrors();
        $saved = $this->latest($project)->currentDocuments()->firstOrFail();
        $path = tempnam(sys_get_temp_dir(), 'projectlink-damaged-xlsx-');
        try {
            file_put_contents($path, DocumentFixtures::xlsx());
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $zip->deleteName('xl/workbook.xml');
            $zip->close();
            $file = UploadedFile::fake()->createWithContent('damaged.xlsx', file_get_contents($path));
        } finally {
            @unlink($path);
        }
        $url = route('projects.csa_compliance.show', $project);

        $this->from($url);
        $this->save($owner, $project, [$requirement->id => $file], 'submit')
            ->assertRedirect($url)->assertSessionHasErrors('documents.'.$requirement->id);
        $this->assertSame($saved->id, $this->latest($project)->currentDocuments()->firstOrFail()->id);
        $this->assertSame('awaiting_submission', $project->fresh()->csa_state);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => true]);
        DB::table('workflow_stage_assignments')->where('stage', $role)->update(['user_id' => $user->id]);

        return $user;
    }

    public function test_a_failed_submission_keeps_the_saved_draft_and_removes_new_private_uploads(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();
        $requirement = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $this->save($owner, $project, [$requirement->id => $this->pdf('saved-draft.pdf')], 'save')->assertSessionHasNoErrors();
        $beforeFiles = Storage::disk('local')->allFiles();
        $beforeDocument = $this->latest($project)->currentDocuments()->firstOrFail();
        AuditLog::creating(static function ($entry): void {
            if ($entry->action === 'project.csa_submitted') {
                throw new \RuntimeException('Simulated compliance history failure');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->save($owner, $project, [$requirement->id => $this->pdf('new-upload.pdf')], 'submit');
            $this->fail('A submission must roll back if its audit record cannot be saved.');
        } catch (\RuntimeException $error) {
            $this->assertSame('Simulated compliance history failure', $error->getMessage());
        } finally {
            AuditLog::flushEventListeners();
        }
        $this->assertSame('awaiting_submission', $project->fresh()->csa_state);
        $this->assertSame($beforeDocument->id, $this->latest($project)->currentDocuments()->firstOrFail()->id);
        $this->assertSame($beforeFiles, Storage::disk('local')->allFiles());
    }

    public function test_required_to_optional_correction_updates_pi_validation_and_notifies_the_owner(): void
    {
        $standard = $this->standard('Letter of Intent');
        [$owner, $project] = $this->endorsed();
        $copy = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $oldToken = $this->latest($project)->edit_token;
        $this->save($owner, $project, [], 'submit')->assertSessionHasErrors('documents.'.$copy->id);
        Notification::fake();
        $csa = $this->user('csa_director');
        $this->actingAs($csa)->get(route('csa.requirements.index'))->assertOk()
            ->assertViewHas('impactCounts', fn ($counts) => $counts[$standard->id]['optional'] === 1);
        $this->put(route('csa.requirements.update', $standard), [
            'title' => $standard->title, 'is_required' => 0, 'is_active' => 1,
            'change_reason' => 'This was marked required by mistake.',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($copy->fresh()->is_required);
        $this->assertNotSame($oldToken, $this->latest($project)->edit_token);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $csa->id, 'subject_id' => $project->id, 'action' => 'project.csa_requirement_updated']);
        $event = $project->workflowHistory()->where('action', 'project.csa_requirement_updated')->firstOrFail();
        $this->assertTrue($event->context['was_required']);
        $this->assertFalse($event->context['is_required']);
        Notification::assertSentTo($owner, ProjectStatusChanged::class, fn ($notification) => str_contains($notification->body, 'Required to Optional.')
            && str_contains($notification->body, 'marked required by mistake')
            && $notification->url === route('projects.csa_compliance.show', $project));
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertOk()
            ->assertViewHas('requirements', fn ($items) => ! $items->first()->is_required)
            ->assertDontSee('Correct Required/Optional settings');
        $this->post(route('projects.csa_compliance.save', $project), ['action' => 'submit', 'edit_token' => $oldToken])
            ->assertSessionHasErrors('compliance');
        $this->save($owner, $project, [], 'submit')->assertSessionHasNoErrors();
        $this->review($csa, $project, 'clear')->assertSessionHasErrors('compliance');
        $this->assertSame('approved', $project->fresh()->status);
    }

    public function test_future_only_changes_can_later_be_applied_to_existing_checklists_and_preserve_uploads(): void
    {
        $standard = $this->standard();
        [$owner, $project] = $this->endorsed();
        $copy = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $this->save($owner, $project, [$copy->id => $this->pdf('saved.pdf', 'keep this upload')], 'save')->assertSessionHasNoErrors();
        $document = $this->latest($project)->currentDocuments()->firstOrFail();
        $token = $this->latest($project)->edit_token;
        $attributes = ['title' => $standard->title, 'is_required' => 0, 'is_active' => 1, 'update_scope' => 'future'];
        $csa = $this->user('csa_director');
        $this->actingAs($csa)->put(route('csa.requirements.update', $standard), $attributes)->assertSessionHasNoErrors();
        $this->assertTrue($copy->fresh()->is_required);
        $this->assertSame($token, $this->latest($project)->edit_token);
        $this->assertSame(0, $project->workflowHistory()->where('action', 'project.csa_requirement_updated')->count());
        [$nextOwner, $nextProject] = $this->endorsed('college_department');
        $nextCopy = app(CsaComplianceService::class)->requirements($nextProject)->firstOrFail();
        $this->assertFalse($nextCopy->is_required);
        // Resaving an already-optional standard repairs an older required copy.
        $attributes['update_scope'] = 'unfinished';
        $this->actingAs($csa)->put(route('csa.requirements.update', $standard), $attributes)->assertSessionHasNoErrors();
        $this->assertFalse($copy->fresh()->is_required);
        $this->assertSame($document->id, $this->latest($project)->currentDocuments()->firstOrFail()->id);
        $this->assertSame($document->file_sha256, $document->fresh()->file_sha256);
        $this->assertStringContainsString('keep this upload', $this->actingAs($owner)->get(route('csa.documents.download', $document))->assertOk()->streamedContent());
        // The opposite correction must enforce a missing document again.
        $attributes['is_required'] = 1;
        $this->actingAs($csa)->put(route('csa.requirements.update', $standard), $attributes)->assertSessionHasNoErrors();
        $this->assertTrue($copy->fresh()->is_required);
        $this->assertTrue($nextCopy->fresh()->is_required);
        $this->save($nextOwner, $nextProject, [], 'submit')->assertSessionHasErrors('documents.'.$nextCopy->id);
        $this->assertSame(1, app(CsaComplianceService::class)->requirements($project)->count());
    }

    public function test_bulk_corrections_update_open_reviews_but_keep_cleared_archived_and_previous_cycles(): void
    {
        $standard = $this->standard();
        [$owner, $active] = $this->endorsed();
        $activeCopy = app(CsaComplianceService::class)->requirements($active)->firstOrFail();
        $oldCopy = $activeCopy->replicate();
        $oldCopy->review_cycle = $active->csa_review_cycle - 1;
        $oldCopy->save();
        [$submittedOwner, $submitted] = $this->endorsed();
        $this->submitAll($submittedOwner, $submitted);
        [$clearedOwner, $cleared] = $this->endorsed();
        $this->submitAll($clearedOwner, $cleared);
        $csa = $this->user('csa_director');
        $doc = $this->latest($cleared)->currentDocuments()->firstOrFail();
        $this->completeClearance($csa, $cleared, [$doc->id => ['status' => 'accepted']]);
        [$archivedOwner, $archived] = $this->endorsed();
        $archived->delete();
        $tokens = [$submitted->id => $this->latest($submitted)->edit_token, $cleared->id => $this->latest($cleared)->edit_token];
        $this->actingAs($csa)->put(route('csa.requirements.update', $standard), [
            'title' => $standard->title, 'is_required' => 0, 'is_active' => 1, 'update_scope' => 'unfinished',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($activeCopy->fresh()->is_required);
        $this->assertTrue($oldCopy->fresh()->is_required);
        $this->assertFalse(CsaRequirement::where('project_id', $submitted->id)->firstOrFail()->is_required);
        $this->assertNotSame($tokens[$submitted->id], $this->latest($submitted)->edit_token);
        $this->assertSame('submitted', $submitted->fresh()->csa_state);
        $this->actingAs($submittedOwner)->get(route('projects.csa_compliance.show', $submitted))->assertOk()->assertSee('Optional');
        foreach ([$cleared, $archived] as $excluded) {
            $this->assertTrue(CsaRequirement::where('project_id', $excluded->id)->firstOrFail()->is_required);
        }
        foreach ([$cleared] as $excluded) {
            $this->assertSame($tokens[$excluded->id], $this->latest($excluded)->edit_token);
        }
        $this->assertSame('csa_cleared', $cleared->fresh()->status);
    }

    public function test_activity_corrections_preserve_legacy_historical_checklists_and_uploaded_documents(): void
    {
        $standard = $this->standard();
        [$owner, $project] = $this->endorsed();
        $this->submitAll($owner, $project);
        $first = $this->latest($project);
        $copy = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $document = $first->currentDocuments()->firstOrFail();
        $first->update(['checklist_snapshot' => [$copy->id]]);
        $csa = $this->user('csa_director');
        $this->actingAs($csa)->patch(route('projects.csa_compliance.requirements.update', [$project, $copy]), [
            'edit_token' => $first->edit_token, 'is_required' => 0, 'change_reason' => 'Optional for this activity.',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($copy->fresh()->is_required);
        $this->assertTrue($standard->fresh()->is_required);
        $this->assertSame('submitted', $project->fresh()->csa_state);
        $this->review($csa, $project, 'request_documents', [], 'Please confirm the updated checklist.')->assertSessionHasNoErrors();
        $this->save($owner, $project, [], 'submit')->assertSessionHasNoErrors();
        $this->assertSame(2, $this->latest($project)->version);
        $this->actingAs($owner)->get(route('projects.csa_compliance.show', ['project' => $project, 'version' => 1]))
            ->assertOk()->assertViewHas('requirements', fn ($items) => $items->first()->is_required);
        $this->get(route('projects.csa_compliance.show', $project))->assertOk()
            ->assertViewHas('requirements', fn ($items) => ! $items->first()->is_required);
        $this->assertStringContainsString('original contents', $this->get(route('csa.documents.download', $document))->assertOk()->streamedContent());
    }

    public function test_a_missing_optional_document_made_required_during_review_returns_to_the_pi(): void
    {
        $standard = $this->standard();
        $standard->update(['is_required' => false]);
        [$owner, $project] = $this->endorsed();
        $copy = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $this->save($owner, $project, [], 'submit')->assertSessionHasNoErrors();
        $this->actingAs($this->user('csa_director'))->patch(route('projects.csa_compliance.requirements.update', [$project, $copy]), [
            'edit_token' => $this->latest($project)->edit_token, 'is_required' => 1,
            'change_reason' => 'This document is required for this activity.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('changes_requested', $project->fresh()->csa_state);
        $this->assertSame('changes_requested', $this->latest($project)->status);
        $this->save($owner, $project, [], 'submit')->assertSessionHasErrors('documents.'.$copy->id);
        $this->save($owner, $project, [$copy->id => $this->pdf()], 'submit')->assertSessionHasNoErrors();
        $this->assertSame('submitted', $project->fresh()->csa_state);
        $this->assertSame(2, $this->latest($project)->version);
    }

    public function test_requirement_corrections_enforce_roles_activity_ownership_reasons_and_stale_tokens(): void
    {
        $standard = $this->standard();
        [$owner, $project] = $this->endorsed();
        $copy = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $url = route('projects.csa_compliance.requirements.update', [$project, $copy]);
        $attributes = ['edit_token' => $this->latest($project)->edit_token, 'is_required' => 0, 'change_reason' => 'Correction.'];
        foreach ([$owner, $this->user('celp_head'), $this->user('participant')] as $forbidden) {
            $this->actingAs($forbidden)->patch($url, $attributes)->assertForbidden();
            $this->put(route('csa.requirements.update', $standard), [
                'title' => $standard->title, 'is_required' => 0, 'is_active' => 1,
            ])->assertForbidden();
        }
        $csa = $this->user('csa_director');
        $this->actingAs($csa)->patch($url, [...$attributes, 'change_reason' => ''])->assertSessionHasErrors('change_reason');
        $this->save($owner, $project, [], 'save')->assertSessionHasNoErrors();
        $this->actingAs($csa)->patch($url, $attributes)->assertSessionHasErrors('compliance');
        [$otherOwner, $other] = $this->endorsed();
        $this->actingAs($csa)->patch(route('projects.csa_compliance.requirements.update', [$other, $copy]), [
            ...$attributes, 'edit_token' => $this->latest($other)->edit_token,
        ])->assertNotFound();
        $this->put(route('csa.requirements.update', $standard), [
            'title' => $standard->title, 'is_required' => 0, 'is_active' => 1, 'update_scope' => 'all',
        ])->assertSessionHasErrors('update_scope');
        $this->assertTrue($copy->fresh()->is_required);
        $project->forceFill(['status' => 'csa_cleared', 'csa_state' => 'cleared'])->save();
        $this->patch($url, [...$attributes, 'edit_token' => $this->latest($project)->edit_token])->assertForbidden();
        $project->delete();
        $this->patch($url, $attributes)->assertNotFound();
    }

    public function test_requirement_corrections_roll_back_if_the_change_history_cannot_be_saved(): void
    {
        $standard = $this->standard();
        [$owner, $project] = $this->endorsed();
        $copy = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $token = $this->latest($project)->edit_token;
        Notification::fake();
        AuditLog::creating(static function ($entry): void {
            if ($entry->action === 'project.csa_requirement_updated') {
                throw new \RuntimeException('Simulated checklist history failure');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->user('csa_director'))->put(route('csa.requirements.update', $standard), [
                'title' => $standard->title, 'is_required' => 0, 'is_active' => 1, 'update_scope' => 'unfinished',
            ]);
            $this->fail('Requirement corrections must roll back with their history.');
        } catch (\RuntimeException $error) {
            $this->assertSame('Simulated checklist history failure', $error->getMessage());
        } finally {
            AuditLog::flushEventListeners();
        }
        $this->assertTrue($standard->fresh()->is_required);
        $this->assertTrue($copy->fresh()->is_required);
        $this->assertSame($token, $this->latest($project)->edit_token);
        Notification::assertNothingSent();
    }

    public function test_repeated_document_names_are_rejected_and_legacy_duplicates_are_not_copied_again(): void
    {
        $standard = $this->standard('Letter of Intent');
        $csa = $this->user('csa_director');
        $this->actingAs($csa)->post(route('csa.requirements.store'), [
            'title' => ' letter   OF intent ', 'is_required' => 1, 'is_active' => 1,
        ])->assertSessionHasErrors('title');
        $duplicate = $standard->replicate();
        $duplicate->save();
        [$owner, $project] = $this->endorsed();
        $this->assertSame(1, app(CsaComplianceService::class)->requirements($project)->count());
        $this->actingAs($csa)->get(route('csa.requirements.index'))->assertOk()->assertSee('Identical document titles found');
        $this->post(route('projects.csa_compliance.requirements', $project), [
            'title' => ' LETTER of INTENT ', 'instructions' => 'Same document.', 'is_required' => 1,
            'edit_token' => $this->latest($project)->edit_token,
        ])->assertSessionHasErrors('title');
        $this->post(route('projects.csa_compliance.apply_standard', $project), [
            'edit_token' => $this->latest($project)->edit_token,
        ])->assertSessionHasErrors('compliance');
        $this->assertSame(1, app(CsaComplianceService::class)->requirements($project)->count());
    }

    public function test_incomplete_final_submission_lists_all_missing_titles_and_optional_rows_can_be_empty(): void
    {
        foreach (['Medical certificate', 'Program of activities', 'List of participants'] as $title) {
            $this->standard($title);
        }
        $this->standard('Optional budget')->update(['is_required' => false]);
        [$owner, $project] = $this->endorsed();
        $requirements = app(CsaComplianceService::class)->requirements($project);
        $this->save($owner, $project, [], 'save')->assertSessionHasNoErrors();
        $response = $this->actingAs($owner)->postJson(route('projects.csa_compliance.save', $project), [
            'action' => 'submit', 'edit_token' => $this->latest($project)->edit_token,
        ])->assertUnprocessable();
        foreach ($requirements->where('is_required', true) as $item) {
            $response->assertJsonValidationErrors('documents.'.$item->id);
            $this->assertStringContainsString($item->title.' — A required document is missing.', $response->json('errors')['documents.'.$item->id][0]);
        }
        $this->assertCount(3, $response->json('errors'));
        $this->assertSame('draft', $this->latest($project)->status);
        $this->assertSame('awaiting_submission', $project->fresh()->csa_state);
    }

    public function test_upload_diagnostics_resolves_the_requirement_key_to_its_actual_title(): void
    {
        $this->standard('Activity medical certificate');
        [$owner, $project] = $this->endorsed();
        $requirement = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $this->artisan('csa:upload-diagnostics', ['--requirement' => (string) $requirement->id])
            ->expectsOutputToContain('documents['.$requirement->id.']')
            ->expectsOutputToContain('Activity medical certificate')->assertExitCode(0);
    }

    public function test_complete_submission_combines_saved_and_new_attachments_without_requiring_optional_files(): void
    {
        $this->standard('Saved letter');
        $this->standard('New participant list');
        $this->standard('Optional budget')->update(['is_required' => false]);
        [$owner, $project] = $this->endorsed();
        $items = app(CsaComplianceService::class)->requirements($project);
        $this->save($owner, $project, [$items[0]->id => $this->pdf('saved.pdf')], 'save')->assertSessionHasNoErrors();
        $saved = $this->latest($project)->currentDocuments()->firstOrFail();
        $this->save($owner, $project, [$items[1]->id => $this->pdf('participants.pdf')], 'submit')->assertSessionHasNoErrors();
        $this->assertSame('submitted', $this->latest($project)->status);
        $this->assertSame('submitted', $project->fresh()->csa_state);
        $this->assertCount(2, $this->latest($project)->currentDocuments()->get());
        $this->assertNull($saved->fresh()->replaced_at);
        $this->actingAs($this->user('csa_director'))->get(route('projects.csa_compliance.show', $project))
            ->assertOk()->assertSee('Accept initial documents')->assertSee('value="accept_initial"', false);
    }

    public function test_php_upload_failures_name_the_requirement_and_preserve_the_saved_replacement_for_both_actions(): void
    {
        $this->standard('Medical certificate');
        [$owner, $project] = $this->endorsed();
        $item = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $this->save($owner, $project, [$item->id => $this->pdf('original.pdf')], 'save')->assertSessionHasNoErrors();
        $original = $this->latest($project)->currentDocuments()->firstOrFail();
        $valid = $this->pdf('replacement.pdf');
        foreach (['save', 'submit'] as $action) {
            foreach ([UPLOAD_ERR_INI_SIZE => 'server per-file limit', UPLOAD_ERR_PARTIAL => 'only part', UPLOAD_ERR_NO_TMP_DIR => 'temporary folder', UPLOAD_ERR_CANT_WRITE => 'could not write', UPLOAD_ERR_EXTENSION => 'PHP extension'] as $code => $reason) {
                $failed = new UploadedFile($valid->getPathname(), 'replacement.pdf', 'application/pdf', $code, true);
                $response = $this->save($owner, $project, [$item->id => $failed], $action)->assertSessionHasErrors('documents.'.$item->id)->assertSessionMissing('status');
                $message = session('errors')->first('documents.'.$item->id);
                $this->assertStringContainsString('Medical certificate — The selected file failed to upload:', $message);
                $this->assertStringContainsString($reason, $message);
                $this->assertSame($original->id, $this->latest($project)->currentDocuments()->firstOrFail()->id);
                $this->assertNull($original->fresh()->replaced_at);
                $this->assertSame('draft', $this->latest($project)->status);
                $this->assertSame('awaiting_submission', $project->fresh()->csa_state);
                $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))
                    ->assertOk()->assertSee($message)->assertSee('original.pdf')->assertSee('select these files again');
            }
        }
    }

    public function test_a_selected_file_dropped_by_php_is_an_upload_failure_not_a_missing_required_document(): void
    {
        $this->standard('Medical certificate');
        [$owner, $project] = $this->endorsed();
        $item = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $response = $this->actingAs($owner)->postJson(route('projects.csa_compliance.save', $project), [
            'action' => 'save', 'edit_token' => $this->latest($project)->edit_token,
            'selected_documents' => [$item->id => 'selected.pdf'],
        ])->assertUnprocessable()->assertJsonValidationErrors('documents.'.$item->id);
        $this->assertStringContainsString('Medical certificate — The selected file did not reach the server.', $response->json('errors')['documents.'.$item->id][0]);
        $this->assertSame('draft', $this->latest($project)->status);
        $this->assertCount(0, $this->latest($project)->currentDocuments()->get());
    }

    public function test_storage_failure_keeps_the_original_and_returns_a_row_error_without_advancing(): void
    {
        $this->standard('Medical certificate');
        [$owner, $project] = $this->endorsed();
        $item = app(CsaComplianceService::class)->requirements($project)->firstOrFail();
        $this->save($owner, $project, [$item->id => $this->pdf('original.pdf')], 'save')->assertSessionHasNoErrors();
        $original = $this->latest($project)->currentDocuments()->firstOrFail();
        $disk = Storage::disk('local');
        $failingDisk = \Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('put')->once()->andReturnFalse();
        Storage::set('local', $failingDisk);
        $this->save($owner, $project, [$item->id => $this->pdf('replacement.pdf')], 'submit')
            ->assertSessionHasErrors('documents.'.$item->id)->assertSessionMissing('status');
        $this->assertStringContainsString('Medical certificate — The selected file reached the server but could not be saved.', session('errors')->first('documents.'.$item->id));
        $this->assertNull($original->fresh()->replaced_at);
        $this->assertSame($original->id, $this->latest($project)->currentDocuments()->firstOrFail()->id);
        Storage::set('local', $disk);
        Storage::disk('local')->assertExists($original->file_path);
        $this->assertSame('draft', $this->latest($project)->status);
        $this->assertSame('awaiting_submission', $project->fresh()->csa_state);
    }

    public function test_several_new_files_keep_their_requirement_keys_and_draft_action(): void
    {
        foreach (['Medical certificate', 'Participant list', 'Program of activities'] as $title) {
            $this->standard($title);
        }
        [$owner, $project] = $this->endorsed();
        $items = app(CsaComplianceService::class)->requirements($project);
        $files = $items->mapWithKeys(fn ($item) => [$item->id => $this->pdf('document-'.$item->id.'.pdf')])->all();
        $manifest = $items->mapWithKeys(fn ($item) => [$item->id => 'document-'.$item->id.'.pdf'])->all();
        $this->actingAs($owner)->withHeader('Accept', 'application/json')->post(route('projects.csa_compliance.save', $project), [
            'action' => 'save', 'edit_token' => $this->latest($project)->edit_token, 'documents' => $files, 'selected_documents' => $manifest,
        ])->assertOk()->assertJsonPath('redirect', route('projects.csa_compliance.show', $project));
        foreach ($items as $item) {
            $this->assertDatabaseHas('csa_documents', ['requirement_id' => $item->id, 'original_name' => 'document-'.$item->id.'.pdf', 'replaced_at' => null]);
        }
        $this->assertSame('draft', $this->latest($project)->status);
        $this->assertSame('awaiting_submission', $project->fresh()->csa_state);
    }

    public function test_whole_request_rejection_has_a_form_error_and_does_not_enter_the_workflow(): void
    {
        $this->standard();
        [$owner, $project] = $this->endorsed();
        $this->actingAs($owner)->call('POST', route('projects.csa_compliance.save', $project), [], [], [], [
            'CONTENT_LENGTH' => app(CsaUploadLimits::class)->current()['post_bytes'] + 1,
            'HTTP_ACCEPT' => 'application/json',
        ])->assertStatus(413)->assertJsonValidationErrors('compliance');
        $this->actingAs($owner)->call('POST', route('projects.csa_compliance.save', $project), [], [], [], [
            'CONTENT_LENGTH' => app(CsaUploadLimits::class)->current()['post_bytes'] + 1,
        ])->assertStatus(413)->assertSee('The documents could not be uploaded')->assertSee('select all new files again');
        $this->assertSame('draft', $this->latest($project)->status);
        $this->assertCount(0, $this->latest($project)->currentDocuments()->get());
    }

    private function standard(string $title = 'CSA cover sheet', ?int $templateId = null): CsaRequirement
    {
        return CsaRequirement::create(['title' => $title, 'instructions' => 'Complete and sign this document.', 'is_required' => true, 'is_active' => true, 'template_id' => $templateId]);
    }

    private function form(string $source): Template
    {
        return Template::create(['source' => $source, 'original_name' => $source.'-form.pdf', 'file_path' => 'forms/'.$source.'.pdf', 'file_data' => '%PDF-1.4 form contents', 'file_mime' => 'application/pdf', 'uploaded_by' => $this->user($source === 'csa' ? 'csa_director' : 'celp_head')->id]);
    }

    private function endorsed(string $role = 'student_org'): array
    {
        $owner = $this->user($role);
        $project = Project::create(['title' => 'Community outreach', 'description' => 'An endorsed community activity.', 'created_by' => $owner->id, 'status' => 'endorsed_by_coordinator']);
        app(DocumentPreviewService::class)->storeUpload($this->pdf('proposal.pdf', 'endorsed original'), new ProjectAttachment(['project_id' => $project->id]), 'project_attachments');
        $head = User::factory()->create(['role' => 'celp_head', 'is_active' => true]);
        DB::table('workflow_stage_assignments')->where('stage', 'celp_head')->update(['user_id' => $head->id]);
        $this->actingAs($head)->post(route('projects.celp_head_review.update', $project), ['action' => 'approve'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('approved', $project->fresh()->status);

        return [$owner, $project->fresh()];
    }

    private function latest(Project $project): CsaSubmission
    {
        return app(CsaComplianceService::class)->latest($project->fresh());
    }

    private function pdf(string $name = 'compliance.pdf', string $body = 'original contents'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, '%PDF-1.4 '.$body);
    }

    private function save(User $owner, Project $project, array $files, string $action)
    {
        return $this->actingAs($owner)->post(route('projects.csa_compliance.save', $project), ['action' => $action, 'edit_token' => $this->latest($project)->edit_token, 'documents' => $files]);
    }

    private function submitAll(User $owner, Project $project): void
    {
        $files = app(CsaComplianceService::class)->requirements($project)->mapWithKeys(fn ($item) => [$item->id => $this->pdf()])->all();
        $this->save($owner, $project, $files, 'submit')->assertSessionHasNoErrors();
    }

    private function review(User $csa, Project $project, string $action, array $decisions = [], ?string $comments = null)
    {
        return $this->actingAs($csa)->post(route('projects.csa_compliance.review', $project), ['edit_token' => $this->latest($project)->edit_token, 'action' => $action, 'decisions' => $decisions, 'comments' => $comments]);
    }

    private function completeClearance(User $csa, Project $project, array $decisions = []): void
    {
        $submission = $this->latest($project);
        $this->actingAs($csa)->post(route('projects.csa_compliance.review', $project), [
            'edit_token' => $submission->edit_token, 'action' => 'accept_initial', 'decisions' => $decisions,
            'comments' => 'Please print the LOI, obtain signatures, attach a photo, and upload it for final verification.',
        ])->assertSessionHasNoErrors();
        $owner = User::findOrFail($project->created_by);
        $this->actingAs($owner)->post(route('projects.csa_compliance.signed_loi', $project), ['edit_token' => $this->latest($project)->edit_token, 'signed_loi' => $this->pdf('signed.pdf')])->assertSessionHasNoErrors();
        $this->actingAs($csa)->post(route('projects.csa_compliance.final_verification', $project), ['edit_token' => $this->latest($project)->edit_token, 'action' => 'clear', 'signature_verified' => 1, 'printed_received' => 1])->assertSessionHasNoErrors();
    }
}
