<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CsaDocument;
use App\Models\CsaRequirement;
use App\Models\CsaSubmission;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Models\User;
use App\Services\CsaComplianceService;
use App\Services\DocumentPreviewService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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
            $table->text('review_comments')->nullable();
            $table->timestamp('notification_seen_at')->nullable();
            $table->unsignedInteger('volunteers_count')->default(0);
            $table->unsignedInteger('hours_rendered')->default(0);
            $table->softDeletes('archived_at');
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
        $this->get(route('csa.documents.download', $documents[1]))->assertOk()->assertSee('original contents');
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
        $this->review($csa, $project, 'clear', [$document->id => ['status' => 'accepted']])->assertSessionHasNoErrors();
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
            'remove_attachments' => [$original->id], 'attachments' => [$this->pdf('amended-proposal.pdf')],
        ])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $project->fresh()->status);
        $this->get(route('projects.tracking.show', $project))->assertOk()->assertSee('0 of 4 complete');
        $this->get(route('csa.documents.download', $snapshot))->assertOk()->assertSee('endorsed original');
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
        $this->actingAs($owner)->get(route('csa.requirements.form', $requirement))->assertOk()->assertSee('original version')->assertDontSee('replacement version');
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
        return User::factory()->create(['role' => $role]);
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
        $this->actingAs($this->user('celp_head'))->post(route('projects.celp_head_review.update', $project), ['action' => 'approve'])->assertSessionHasNoErrors();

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
}
