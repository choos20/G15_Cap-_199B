<?php

namespace Tests\Feature;

use App\Http\Controllers\OrganizationDirectoryController;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\DocumentFixtures;
use Tests\TestCase;

class InitiatorActivityArchiveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\EnsureMfaVerified::class);
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->unique(); $t->timestamp('email_verified_at')->nullable();
            $t->string('password'); $t->string('role'); $t->boolean('is_active')->default(true); $t->string('organization_name')->nullable(); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('projects', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('created_by'); $t->string('title'); $t->string('status'); $t->timestamp('archived_at')->nullable(); $t->timestamps(); });
        Schema::create('announcements', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('project_id'); $t->unsignedBigInteger('created_by'); $t->string('title'); $t->string('status');
            $t->string('category')->nullable(); $t->integer('slots_needed')->nullable(); $t->timestamp('event_date')->nullable(); $t->timestamp('published_at')->nullable();
            $t->timestamp('archived_at')->nullable(); $t->unsignedBigInteger('archived_by')->nullable(); $t->timestamp('restored_at')->nullable(); $t->unsignedBigInteger('restored_by')->nullable(); $t->timestamps();
        });
        Schema::create('announcement_attachments', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('announcement_id'); $t->string('original_name'); $t->string('file_path')->nullable(); $t->string('mime_type')->nullable();
            $t->unsignedBigInteger('size'); $t->binary('file_data')->nullable(); $t->string('file_mime')->nullable(); $t->string('file_sha256')->nullable(); $t->timestamp('archived_at')->nullable(); $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('actor_id')->nullable(); $t->string('actor_name'); $t->string('actor_role'); $t->string('action'); $t->string('subject_type');
            $t->unsignedBigInteger('subject_id'); $t->string('subject_label'); $t->text('summary'); $t->json('context')->nullable(); $t->timestamps();
        });
        Schema::create('org_officers', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->integer('sort_order')->default(0); });
        Schema::create('attendance_sessions', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('project_id'); });
        Schema::create('attendance_records', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('session_id'); $t->unsignedBigInteger('user_id'); $t->string('status'); });
        Schema::create('volunteer_applications', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('announcement_id'); $t->unsignedBigInteger('user_id'); $t->string('status'); });
        Schema::create('evaluations', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('announcement_id'); $t->timestamp('submitted_at'); });
        Schema::create('notifications', function (Blueprint $t) { $t->string('id')->primary(); $t->string('type'); $t->morphs('notifiable'); $t->text('data'); $t->timestamp('read_at')->nullable(); $t->timestamps(); });
    }

    private function activity(User $owner, array $changes = []): Announcement
    {
        $project = DB::table('projects')->insertGetId(['created_by' => $owner->id, 'title' => 'Outreach', 'status' => 'csa_cleared']);
        return Announcement::create(array_merge(['project_id' => $project, 'created_by' => $owner->id, 'title' => 'Past outreach', 'status' => 'published', 'category' => 'General', 'event_date' => now()->subDays(3), 'published_at' => now()->subDays(4)], $changes));
    }

    public function test_owner_can_archive_and_restore_without_changing_publication_or_related_records(): void
    {
        foreach (['student_org', 'college_department'] as $role) {
            $owner = User::factory()->create(['role' => $role]);
            $activity = $this->activity($owner);
            DB::table('evaluations')->insert(['announcement_id' => $activity->id, 'submitted_at' => now()]);
            DB::table('volunteer_applications')->insert(['announcement_id' => $activity->id, 'user_id' => $owner->id, 'status' => 'approved']);
            $publication = $activity->published_at;
            $this->actingAs($owner)->post(route('activities.archive', $activity))->assertRedirect();
            $this->assertNotNull($activity->refresh()->archived_at);
            $this->assertSame($owner->id, $activity->archived_by);
            $this->post(route('activities.archive', $activity))->assertStatus(409);
            $this->post(route('activities.restore', $activity))->assertRedirect();
            $this->assertNull($activity->refresh()->archived_at);
            $this->assertSame('published', $activity->status);
            $this->assertTrue($publication->equalTo($activity->published_at));
            $this->assertDatabaseHas('evaluations', ['announcement_id' => $activity->id]);
            $this->assertDatabaseHas('volunteer_applications', ['announcement_id' => $activity->id]);
            $this->assertDatabaseHas('audit_logs', ['subject_id' => $activity->id, 'action' => 'announcement.archived']);
            $this->assertDatabaseHas('audit_logs', ['subject_id' => $activity->id, 'action' => 'announcement.restored']);
        }
    }

    public function test_archive_requires_ownership_a_past_date_and_a_cleared_project(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $activity = $this->activity($owner);
        foreach (['student_org', 'participant', 'celp_secretary', 'coordinator', 'celp_head', 'csa_director'] as $role) {
            $other = User::factory()->create(['role' => $role]);
            $this->actingAs($other)->post(route('activities.archive', $activity))->assertForbidden();
            $this->post(route('activities.restore', $activity))->assertForbidden();
        }
        $future = $this->activity($owner, ['event_date' => now()->addDay()]);
        $this->actingAs($owner)->post(route('activities.archive', $future))->assertStatus(409);
        $undated = $this->activity($owner, ['event_date' => null]);
        $this->post(route('activities.archive', $undated))->assertStatus(409);
        DB::table('projects')->where('id', $activity->project_id)->update(['status' => 'submitted']);
        $this->post(route('activities.archive', $activity))->assertStatus(409);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_profile_paginates_ten_activities_and_only_owner_can_list_archived_ones(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        for ($i = 0; $i < 23; $i++) { $this->activity($owner, ['title' => 'Outreach '.$i]); }
        $archived = $this->activity($owner, ['title' => 'Archived outreach']);
        $archived->forceFill(['archived_at' => now()])->save();
        $this->actingAs($owner);
        foreach ([['', 10, 23], ['?activities_page=3', 3, 23], ['?activities=archived', 1, 1]] as [$query, $count, $total]) {
            $request = Request::create('/organizations/'.$owner->id.$query);
            $request->setUserResolver(fn () => $owner);
            // The paginator resolves page numbers from the container request.
            $this->app->instance('request', $request);
            $data = app(OrganizationDirectoryController::class)->show($request, $owner)->getData();
            $this->assertCount($count, $data['activities']);
            $this->assertSame($total, $data['activities']->total());
            $this->assertSame(10, $data['activities']->perPage());
        }
        $other = User::factory()->create(['role' => 'student_org']);
        $this->actingAs($other);
        $request = Request::create('/organizations/'.$owner->id.'?activities=archived');
        $request->setUserResolver(fn () => $other);
        $this->app->instance('request', $request);
        $data = app(OrganizationDirectoryController::class)->show($request, $owner)->getData();
        $this->assertFalse($data['archivedActivities']);
        $this->assertSame(23, $data['activities']->total());
        $this->actingAs($owner)->get(route('organizations.show', $owner))->assertOk()
            ->assertSee('Archived')->assertSee('Archive activity?', false)->assertSee('1&ndash;10 of 23', false);
        $this->get(route('organizations.show', ['organization' => $owner, 'activities' => 'archived']))->assertOk()
            ->assertSee('Archived outreach')->assertSee('Restore activity?', false);
    }

    public function test_archived_attachment_preview_is_owner_only_and_rejects_mismatched_files(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $activity = $this->activity($owner);
        $bytes = DocumentFixtures::docx();
        $attachment = $activity->attachments()->create(['original_name' => 'outreach.docx', 'size' => strlen($bytes), 'file_data' => $bytes, 'file_sha256' => hash('sha256', $bytes)]);
        $this->actingAs($owner)->get(route('activities.show', $activity))->assertOk()->assertSee('Preview')->assertSee('Download')->assertSee('Archive activity?', false);
        $preview = $this->actingAs($owner)->get(route('activities.attachments.preview', [$activity, $attachment]))->assertOk()->assertContent($bytes);
        $this->assertStringContainsString('private', $preview->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $preview->headers->get('Cache-Control'));
        $this->get(route('activities.attachments.download', [$activity, $attachment]))->assertOk()->assertDownload('outreach.docx')->assertStreamedContent($bytes);
        $this->post(route('activities.archive', $activity))->assertRedirect();
        $this->get(route('activities.attachments.preview', [$activity, $attachment]))->assertOk()->assertContent($bytes);
        $different = $this->activity($owner);
        $this->get(route('activities.attachments.preview', [$different, $attachment]))->assertNotFound();
        $other = User::factory()->create(['role' => 'student_org']);
        $this->actingAs($other)->get(route('activities.attachments.preview', [$activity, $attachment]))->assertNotFound();
        $activity->forceFill(['archived_at' => null])->save();
        $this->get(route('activities.attachments.preview', [$activity, $attachment]))->assertOk();
        $activity->update(['status' => 'draft']);
        $this->get(route('activities.attachments.preview', [$activity, $attachment]))->assertNotFound();
    }
}
