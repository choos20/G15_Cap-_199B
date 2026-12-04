<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrganizationProposalDeletionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('participant');
            $table->string('organization_name')->nullable();
            $table->string('id_number')->nullable();
            $table->string('participant_type')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(false);
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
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
        Schema::create('project_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by');
            $table->string('title');
            $table->string('status')->default('draft');
            $table->timestamps();
        });
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('qr_token')->unique();
            $table->decimal('latitude', 10, 7)->default(0);
            $table->decimal('longitude', 10, 7)->default(0);
            $table->unsignedSmallInteger('radius_meters')->default(100);
            $table->string('status')->default('open');
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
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
    }

    public function test_both_initiator_roles_can_archive_and_restore_without_losing_documents_or_history(): void
    {
        foreach (['student_org', 'college_department'] as $role) {
            $owner = User::factory()->create(['role' => $role]);
            $projectId = $this->createProject($owner, 'returned_by_secretary');
            $bytes = \Tests\Support\DocumentFixtures::pdf();
            $filePath = 'project_attachments/'.$role.'-proposal.pdf';
            Storage::disk('public')->put($filePath, $bytes);
            $attachmentId = DB::table('project_attachments')->insertGetId([
                'project_id' => $projectId, 'file_name' => 'proposal.pdf', 'file_path' => $filePath,
                'mime_type' => 'application/pdf', 'file_size' => strlen($bytes), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $history = \App\Models\AuditLog::create([
                'actor_id' => $owner->id, 'actor_name' => 'Earlier reviewer', 'actor_role' => 'celp_head',
                'action' => 'project.advanced', 'subject_type' => \App\Models\Project::class, 'subject_id' => $projectId,
                'summary' => 'Recorded earlier review', 'context' => ['to_status' => 'approved', 'comments' => 'Earlier cycle feedback remains available.'],
            ]);
            $this->actingAs($owner)->post(route('student_org.projects.archive', $projectId))
                ->assertRedirect(route('student_org.proposals'))->assertSessionHas('status', 'Proposal archived. You can restore it from Archived.');
            $this->assertSoftDeleted('projects', ['id' => $projectId], deletedAtColumn: 'archived_at');
            $this->assertDatabaseHas('projects', ['id' => $projectId, 'status' => 'returned_by_secretary']);
            $this->assertDatabaseHas('project_attachments', ['id' => $attachmentId, 'project_id' => $projectId]);
            $this->assertDatabaseHas('audit_logs', ['id' => $history->id, 'summary' => 'Recorded earlier review']);
            $this->assertDatabaseHas('audit_logs', ['action' => 'project.archived', 'subject_id' => $projectId, 'actor_id' => $owner->id]);
            Storage::disk('public')->assertExists($filePath);

            $this->get(route('student_org.proposals'))->assertOk()->assertViewHas('projects', fn ($projects) => ! $projects->contains('id', $projectId));
            $this->get(route('student_org.proposals', ['archived' => 1]))->assertOk()->assertSee('Archived proposals')->assertSee('Restore')
                ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$projectId]);
            $this->get(route('projects.tracking.show', $projectId))->assertOk()->assertSee('Archived proposal')->assertSee('Proposal archived')
                ->assertSee('Earlier cycle feedback remains available.')->assertViewHas('canAct', false)->assertViewHas('canResubmit', false);
            $this->get(route('projects.attachments.preview', $attachmentId))->assertOk();
            $this->get(route('projects.attachments.preview.content', $attachmentId))->assertOk()->assertContent($bytes);
            $this->get(route('projects.attachments.download', $attachmentId))->assertOk()->assertContent($bytes);

            // A previously involved office retains history and attachment access after archiving.
            $csa = User::factory()->create(['role' => 'csa_director']);
            $this->actingAs($csa)->get(route('projects.tracking.show', $projectId))->assertOk()->assertViewHas('canAct', false);
            $this->get(route('projects.attachments.download', $attachmentId))->assertOk()->assertContent($bytes);
            $outsider = User::factory()->create(['role' => $role]);
            $this->actingAs($outsider)->get(route('student_org.proposals', ['archived' => 1]))->assertOk()->assertViewHas('projects', fn ($projects) => $projects->isEmpty());
            $this->get(route('projects.tracking.show', $projectId))->assertForbidden();
            $this->get(route('projects.attachments.download', $attachmentId))->assertForbidden();
            $this->post(route('student_org.projects.restore', $projectId))->assertForbidden();

            $this->actingAs($owner)->post(route('student_org.projects.restore', $projectId))->assertRedirect(route('student_org.proposals'))
                ->assertSessionHas('status', 'Proposal restored to your active proposals.');
            $this->assertDatabaseHas('projects', ['id' => $projectId, 'status' => 'returned_by_secretary', 'archived_at' => null]);
            $this->assertDatabaseHas('audit_logs', ['action' => 'project.restored', 'subject_id' => $projectId]);
            $this->get(route('student_org.proposals'))->assertOk()->assertViewHas('projects', fn ($projects) => $projects->contains('id', $projectId));
            $this->get(route('student_org.proposals', ['archived' => 1]))->assertOk()->assertViewHas('projects', fn ($projects) => $projects->isEmpty());
            Storage::disk('public')->assertExists($filePath);
        }
    }

    public function test_archiving_preserves_the_existing_owner_stage_and_linked_record_restrictions(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        foreach (['submitted', 'returned_by_secretary', 'returned_by_coordinator', 'returned_by_celp_head', 'returned_by_csa'] as $status) {
            $id = $this->createProject($owner, $status);
            $this->actingAs($owner)->post(route('student_org.projects.archive', $id))->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSoftDeleted('projects', ['id' => $id], deletedAtColumn: 'archived_at');
        }
        foreach (['endorsed_by_secretary', 'endorsed_by_coordinator', 'approved', 'csa_cleared'] as $status) {
            $id = $this->createProject($owner, $status);
            $this->post(route('student_org.projects.archive', $id))->assertForbidden();
            $this->assertDatabaseHas('projects', ['id' => $id, 'archived_at' => null]);
        }
        $otherOwner = User::factory()->create(['role' => 'college_department']);
        $otherId = $this->createProject($otherOwner, 'submitted');
        $this->post(route('student_org.projects.archive', $otherId))->assertForbidden();
        foreach (['participant', 'celp_secretary', 'coordinator', 'celp_head', 'csa_director'] as $role) {
            $actor = User::factory()->create(['role' => $role]);
            $id = $this->createProject($actor, 'submitted');
            $this->actingAs($actor)->post(route('student_org.projects.archive', $id))->assertForbidden();
        }
        foreach (['activity', 'attendance'] as $linked) {
            $id = $this->createProject($owner, 'returned_by_secretary');
            if ($linked === 'activity') {
                DB::table('announcements')->insert(['project_id' => $id, 'created_by' => $owner->id, 'title' => 'Linked activity', 'created_at' => now(), 'updated_at' => now()]);
            } else {
                DB::table('attendance_sessions')->insert(['project_id' => $id, 'qr_token' => 'archive-test-'.$id, 'created_at' => now(), 'updated_at' => now()]);
            }
            $this->actingAs($owner)->post(route('student_org.projects.archive', $id))->assertRedirect(route('student_org.proposals'))->assertSessionHasErrors('proposal');
            $this->assertDatabaseHas('projects', ['id' => $id, 'archived_at' => null]);
        }
    }

    public function test_archived_proposals_pause_review_and_the_legacy_delete_endpoint_is_disabled(): void
    {
        $owner = User::factory()->create(['role' => 'college_department']);
        $reviewer = User::factory()->create(['role' => 'celp_secretary']);
        $id = $this->createProject($owner, 'submitted');
        $response = $this->actingAs($owner)->delete('/student-org/projects/'.$id);
        $this->assertContains($response->getStatusCode(), [404, 405]);
        $this->assertDatabaseHas('projects', ['id' => $id, 'archived_at' => null]);
        $this->post(route('student_org.projects.archive', $id))->assertRedirect();
        $this->get(route('projects.edit', $id))->assertNotFound();
        $this->post(route('projects.update', $id), ['title' => 'Changed', 'description' => 'Changed'])->assertNotFound();
        $this->actingAs($reviewer)->get(route('projects.secretary_review'))->assertOk()->assertViewHas('projects', fn ($projects) => $projects->isEmpty());
        $this->post(route('projects.secretary_review.update', $id), ['action' => 'endorse'])->assertNotFound();
        $this->get(route('projects.tracking.show', $id))->assertOk()->assertViewHas('canAct', false)->assertDontSee('Open Proposal Endorsement');
        $this->post(route('student_org.projects.restore', $id))->assertForbidden();
        $this->actingAs($owner)->post(route('student_org.projects.restore', $id))->assertRedirect();
        $this->actingAs($reviewer)->get(route('projects.secretary_review'))->assertOk()->assertViewHas('projects', fn ($projects) => $projects->contains('id', $id));
        $this->post(route('projects.secretary_review.update', $id), ['action' => 'endorse'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('projects', ['id' => $id, 'status' => 'endorsed_by_secretary', 'archived_at' => null]);
    }

    public function test_archive_and_restore_roll_back_when_the_history_cannot_be_saved(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $id = $this->createProject($owner, 'submitted');
        $this->actingAs($owner)->withoutExceptionHandling();
        foreach (['archive', 'restore'] as $operation) {
            if ($operation === 'restore') {
                $this->post(route('student_org.projects.archive', $id))->assertRedirect();
            }
            \App\Models\AuditLog::creating(static function (): void { throw new \RuntimeException('Archive history unavailable'); });
            try {
                $this->post(route('student_org.projects.'.$operation, $id));
                $this->fail('The archive state must roll back with its history.');
            } catch (\RuntimeException $error) {
                $this->assertSame('Archive history unavailable', $error->getMessage());
            } finally {
                \App\Models\AuditLog::flushEventListeners();
            }
            $this->assertSame($operation === 'restore', \App\Models\Project::withTrashed()->findOrFail($id)->trashed());
        }
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_project_archive_migration_preserves_existing_proposals(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $id = $this->createProject($owner, 'submitted');
        Schema::table('projects', fn (Blueprint $table) => $table->dropSoftDeletes('archived_at'));
        $migration = require database_path('migrations/2026_12_04_000001_add_project_archiving.php');
        $migration->up();
        $this->assertTrue(Schema::hasColumn('projects', 'archived_at'));
        $this->assertDatabaseHas('projects', ['id' => $id, 'archived_at' => null]);
        $this->assertSame(1, \App\Models\Project::count());
        $migration->down();
        $this->assertFalse(Schema::hasColumn('projects', 'archived_at'));
        $this->assertDatabaseHas('projects', ['id' => $id, 'status' => 'submitted']);
    }

    public function test_authorized_reviewer_can_load_a_project_docx_for_preview(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $reviewer = User::factory()->create(['role' => 'celp_secretary']);
        $projectId = $this->createProject($owner, 'submitted');
        $filePath = 'project_attachments/review.docx';
        $fileContents = $this->minimalDocxBytes();

        Storage::disk('public')->put($filePath, $fileContents);
        $attachmentId = DB::table('project_attachments')->insertGetId([
            'project_id' => $projectId,
            'file_name' => 'review.docx',
            'file_path' => $filePath,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size' => strlen($fileContents),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($reviewer)
            ->get(route('projects.attachments.preview.content', $attachmentId))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->assertContent($fileContents);
    }

    public function test_incomplete_project_docx_is_not_rendered_but_remains_downloadable(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $reviewer = User::factory()->create(['role' => 'celp_secretary']);
        $projectId = $this->createProject($owner, 'submitted');
        $filePath = 'project_attachments/incomplete.docx';
        $fileContents = 'incomplete docx bytes';

        Storage::disk('public')->put($filePath, $fileContents);
        $attachmentId = DB::table('project_attachments')->insertGetId([
            'project_id' => $projectId,
            'file_name' => 'incomplete.docx',
            'file_path' => $filePath,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size' => strlen($fileContents),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($reviewer)
            ->get(route('projects.attachments.preview.content', $attachmentId))
            ->assertStatus(422);

        $this->actingAs($reviewer)
            ->get(route('projects.attachments.download', $attachmentId))
            ->assertOk()
            ->assertDownload('incomplete.docx');
    }

    private function minimalDocxBytes(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'projectlink-docx-');
        $zip = new \ZipArchive();
        $opened = $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $this->assertTrue($opened === true || $opened === \ZipArchive::ER_OK);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>');
        $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>');
        $zip->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Preview test</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        $bytes = file_get_contents($path);
        unlink($path);

        return $bytes;
    }

    private function createProject(User $owner, string $status): int
    {
        return DB::table('projects')->insertGetId([
            'title' => 'Test proposal title',
            'created_by' => $owner->id,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
