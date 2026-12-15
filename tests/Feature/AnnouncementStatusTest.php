<?php

namespace Tests\Feature;

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ParticipantController;
use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AnnouncementStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('participant');
            $table->string('organization_name')->nullable();
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
            $table->softDeletes('archived_at');
            $table->id();
            $table->foreignId('created_by');
            $table->string('title')->default('Approved project');
            $table->string('status')->default('approved');
            $table->timestamps();
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable();
            $table->foreignId('created_by');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->default('General');
            $table->string('status')->default('draft');
            $table->unsignedInteger('slots_needed')->nullable();
            $table->dateTime('application_deadline')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('event_date')->nullable();
            $table->string('event_location')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });
        Schema::create('announcement_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id');
            $table->string('original_name')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id');
            $table->foreignId('user_id');
            $table->string('status')->default('pending');
            $table->timestamps();
        });
        Schema::create('saved_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('announcement_id');
            $table->timestamps();
            $table->unique(['user_id', 'announcement_id']);
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_create_form_draft_intent_is_saved_as_draft(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $projectId = $this->createProject($owner);
        $this->mockAnnouncementRedirect();
        $deadline = now('Asia/Manila')->addDay()->setTime(18, 30);
        $request = Request::create('/student-org/announcements', 'POST', [
            'title' => 'Upcoming activity',
            'description' => 'Activity information',
            'category' => 'Volunteer recruitment',
            'project_id' => $projectId,
            'slots_needed' => 5,
            'status' => 'draft',
        ]);
        $request->setUserResolver(fn () => $owner);

        app(AnnouncementController::class)->store($request);

        $this->assertDatabaseHas('announcements', [
            'title' => 'Upcoming activity',
            'created_by' => $owner->id,
            'status' => 'draft',
            'published_at' => null,
        ]);
    }

    public function test_only_one_volunteer_recruitment_announcement_can_be_created_per_project(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $projectId = $this->createProject($owner);
        $this->mockAnnouncementRedirect();
        $request = Request::create('/student-org/announcements', 'POST', [
            'title' => 'First recruitment',
            'category' => 'Volunteer recruitment',
            'project_id' => $projectId,
            'slots_needed' => 5,
            'status' => 'draft',
        ]);
        $request->setUserResolver(fn () => $owner);

        app(AnnouncementController::class)->store($request);

        $duplicateRequest = Request::create('/student-org/announcements', 'POST', [
            'title' => 'Duplicate recruitment',
            'category' => 'Volunteer recruitment',
            'project_id' => $projectId,
            'slots_needed' => 10,
            'status' => 'published',
        ]);
        $duplicateRequest->setUserResolver(fn () => $owner);

        try {
            app(AnnouncementController::class)->store($duplicateRequest);
            $this->fail('A project must not have a second recruitment announcement.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('project_id', $exception->errors());
        }

        $this->assertDatabaseCount('announcements', 1);
        $this->assertDatabaseHas('announcements', [
            'project_id' => $projectId,
            'title' => 'First recruitment',
            'status' => 'draft',
        ]);
    }

    public function test_a_different_approved_project_can_have_its_own_recruitment(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $firstProjectId = $this->createProject($owner);
        $secondProjectId = $this->createProject($owner);

        foreach ([$firstProjectId, $secondProjectId] as $index => $projectId) {
            $this->mockAnnouncementRedirect();
            $request = Request::create('/student-org/announcements', 'POST', [
                'title' => 'Recruitment '.($index + 1),
                'category' => 'Volunteer recruitment',
                'project_id' => $projectId,
                'slots_needed' => 5,
                'status' => 'draft',
            ]);
            $request->setUserResolver(fn () => $owner);

            app(AnnouncementController::class)->store($request);
        }

        $this->assertDatabaseCount('announcements', 2);
        $this->assertDatabaseHas('announcements', [
            'project_id' => $firstProjectId,
            'category' => 'Volunteer recruitment',
        ]);
        $this->assertDatabaseHas('announcements', [
            'project_id' => $secondProjectId,
            'category' => 'Volunteer recruitment',
        ]);
    }

    public function test_existing_recruitment_can_be_edited_to_change_slot_count(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $projectId = $this->createProject($owner);
        $announcement = Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Existing recruitment',
            'category' => 'Volunteer recruitment',
            'status' => 'draft',
            'slots_needed' => 5,
        ]);
        Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Legacy duplicate',
            'category' => 'Volunteer recruitment',
            'status' => 'draft',
            'slots_needed' => 5,
        ]);
        $redirector = \Mockery::mock(Redirector::class);
        $response = new RedirectResponse('/student-org/announcements/'.$announcement->id);
        $response->setSession($this->app['session.store']);
        $redirector->shouldReceive('route')
            ->once()
            ->with('student_org.announcements.show', $announcement)
            ->andReturn($response);
        $this->app->instance('redirect', $redirector);

        $request = Request::create('/student-org/announcements/'.$announcement->id, 'PUT', [
            'title' => 'Existing recruitment',
            'category' => 'Volunteer recruitment',
            'project_id' => $projectId,
            'slots_needed' => 8,
        ]);
        $request->setUserResolver(fn () => $owner);

        app(AnnouncementController::class)->update($request, $announcement);

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'slots_needed' => 8,
        ]);
    }

    public function test_existing_recruitment_cannot_be_moved_or_converted_to_general(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $projectId = $this->createProject($owner);
        $otherProjectId = $this->createProject($owner);
        $announcement = Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Existing recruitment',
            'category' => 'Volunteer recruitment',
            'status' => 'draft',
            'slots_needed' => 5,
        ]);

        foreach ([
            ['category' => 'General', 'project_id' => $projectId],
            ['category' => 'Volunteer recruitment', 'project_id' => $otherProjectId],
        ] as $change) {
            $request = Request::create('/student-org/announcements/'.$announcement->id, 'PUT', [
                'title' => 'Edited recruitment',
                'slots_needed' => 5,
                ...$change,
            ]);
            $request->setUserResolver(fn () => $owner);

            try {
                app(AnnouncementController::class)->update($request, $announcement);
                $this->fail('A recruitment announcement must remain attached to its original activity.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('category', $exception->errors());
            }
        }

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'project_id' => $projectId,
            'category' => 'Volunteer recruitment',
        ]);
    }

    public function test_expired_or_full_recruitment_is_not_mislabeled_as_invisible(): void
    {
        $project = new Project(['status' => 'csa_cleared']);
        $announcement = new Announcement([
            'category' => 'Volunteer recruitment',
            'project_id' => 1,
            'status' => 'published',
            'application_deadline' => now()->subHour(),
            'slots_needed' => 5,
            'approved_volunteers' => 2,
        ]);
        $announcement->setAttribute('approved_volunteers', 2);
        $announcement->setRelation('project', $project);

        $this->assertNull($announcement->participantVisibilityIssue());
        $this->assertSame(
            'Applications closed — the deadline has passed.',
            $announcement->participantApplicationIssue()
        );

        $announcement->setAttribute('application_deadline', null);
        $announcement->setAttribute('slots_needed', 2);

        $this->assertNull($announcement->participantVisibilityIssue());
        $this->assertSame(
            'Recruitment full — no slots remain.',
            $announcement->participantApplicationIssue()
        );
    }

    public function test_duplicate_draft_recruitment_cannot_be_published(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $projectId = $this->createProject($owner);
        Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Existing recruitment',
            'category' => 'Volunteer recruitment',
            'status' => 'published',
            'slots_needed' => 5,
        ]);
        $duplicate = Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Duplicate draft',
            'category' => 'Volunteer recruitment',
            'status' => 'draft',
            'slots_needed' => 5,
        ]);
        $this->mockBackRedirect();
        $request = Request::create('/student-org/announcements/'.$duplicate->id.'/status', 'PATCH', [
            'status' => 'published',
        ]);
        $request->setUserResolver(fn () => $owner);

        app(AnnouncementController::class)->updateStatus($request, $duplicate);

        $this->assertDatabaseHas('announcements', [
            'id' => $duplicate->id,
            'status' => 'draft',
        ]);
    }

    public function test_application_deadline_saves_the_selected_manila_time(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $projectId = $this->createProject($owner);
        $this->mockAnnouncementRedirect();
        $deadline = now('Asia/Manila')->addDay()->setTime(18, 30);
        $request = Request::create('/student-org/announcements', 'POST', [
            'title' => 'Volunteer recruitment',
            'category' => 'Volunteer recruitment',
            'project_id' => $projectId,
            'slots_needed' => 5,
            'application_deadline' => $deadline->format('Y-m-d\TH:i'),
            'status' => 'draft',
        ]);
        $request->setUserResolver(fn () => $owner);

        app(AnnouncementController::class)->store($request);

        $this->assertDatabaseHas('announcements', [
            'title' => 'Volunteer recruitment',
            'application_deadline' => $deadline->copy()->utc()->format('Y-m-d H:i:s'),
        ]);
    }

    public function test_volunteer_recruitment_requires_a_positive_whole_number_of_slots(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $projectId = $this->createProject($owner);

        foreach ([null, 0, '1.5'] as $slotsNeeded) {
            $request = Request::create('/student-org/announcements', 'POST', [
                'title' => 'Volunteer recruitment',
                'category' => 'Volunteer recruitment',
                'project_id' => $projectId,
                'slots_needed' => $slotsNeeded,
                'status' => 'draft',
            ]);
            $request->setUserResolver(fn () => $owner);

            try {
                app(AnnouncementController::class)->store($request);
                $this->fail('Volunteer recruitment must require at least one whole-number slot.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('slots_needed', $exception->errors());
            }
        }

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_general_announcement_can_be_created_without_a_project(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $this->mockAnnouncementRedirect();
        $request = Request::create('/student-org/announcements', 'POST', [
            'title' => 'Community notice',
            'description' => 'A notice for all participants',
            'category' => 'General',
            'status' => 'published',
        ]);
        $request->setUserResolver(fn () => $owner);

        app(AnnouncementController::class)->store($request);

        $this->assertDatabaseHas('announcements', [
            'title' => 'Community notice',
            'category' => 'General',
            'project_id' => null,
            'status' => 'published',
        ]);
    }

    public function test_shared_announcement_directory_is_available_to_roles_and_excludes_recruitment_posts(): void
    {
        $owner = User::factory()->create(['role' => 'student_org', 'organization_name' => 'Community Org']);
        $participant = User::factory()->create(['role' => 'participant']);
        $projectId = $this->createProject($owner);

        Announcement::create([
            'project_id' => null,
            'created_by' => $owner->id,
            'title' => 'General community notice',
            'description' => 'Read this important announcement.',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now(),
        ]);
        Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Volunteer recruitment post',
            'category' => 'Volunteer recruitment',
            'status' => 'published',
            'slots_needed' => 5,
            'published_at' => now(),
        ]);

        $this->actingAs($participant)
            ->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('General community notice')
            ->assertDontSee('Volunteer recruitment post');

        foreach (['student_org', 'college_department', 'celp_secretary', 'coordinator', 'celp_head', 'csa_director'] as $role) {
            $viewer = User::factory()->create(['role' => $role]);

            $this->actingAs($viewer)
                ->get(route('announcements.index'))
                ->assertOk()
                ->assertSee('Announcements');
        }

        $this->actingAs($participant)
            ->get(route('announcements.show', Announcement::where('title', 'General community notice')->first()))
            ->assertOk()
            ->assertSee('General community notice');
    }

    public function test_browse_activities_no_longer_displays_general_announcements(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $participant = User::factory()->create(['role' => 'participant']);
        $projectId = $this->createProject($owner);

        Announcement::create([
            'project_id' => null,
            'created_by' => $owner->id,
            'title' => 'General notice outside activities',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now(),
        ]);
        Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Visible recruitment activity',
            'category' => 'Volunteer recruitment',
            'status' => 'published',
            'slots_needed' => 3,
            'event_date' => now()->addDay(),
            'published_at' => now(),
        ]);

        $this->actingAs($participant)
            ->get(route('participant.activities'))
            ->assertOk()
            ->assertSee('Visible recruitment activity')
            ->assertDontSee('General notice outside activities');
    }

    public function test_archived_announcements_are_hidden_from_participants(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $participant = User::factory()->create(['role' => 'participant']);
        $projectId = $this->createProject($owner);
        $general = Announcement::create(['created_by' => $owner->id, 'title' => 'Archived general', 'category' => 'General', 'status' => 'published', 'published_at' => now()]);
        $recruitment = Announcement::create(['created_by' => $owner->id, 'project_id' => $projectId, 'title' => 'Archived recruitment', 'category' => 'Volunteer recruitment', 'status' => 'published', 'slots_needed' => 3, 'published_at' => now()]);
        $general->forceFill(['archived_at' => now()])->save();
        $recruitment->forceFill(['archived_at' => now()])->save();

        $this->actingAs($participant)->get(route('announcements.index'))->assertOk()->assertDontSee('Archived general');
        $this->get(route('announcements.show', $general))->assertNotFound();
        $this->get(route('participant.activities'))->assertOk()->assertDontSee('Archived recruitment');
        $this->get(route('participant.activities.show', $recruitment))->assertNotFound();
    }

    public function test_general_announcement_can_optionally_link_an_activity_without_recruitment_fields(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $projectId = $this->createProject($owner);
        $this->mockAnnouncementRedirect();
        $request = Request::create('/student-org/announcements', 'POST', [
            'title' => 'Community notice',
            'category' => 'General',
            'project_id' => $projectId,
            'slots_needed' => 5,
            'application_deadline' => now()->addWeek()->toDateString(),
            'event_date' => now()->addDays(10)->toDateTimeString(),
            'event_location' => 'Campus',
            'latitude' => 14.6,
            'longitude' => 121.0,
            'status' => 'published',
        ]);
        $request->setUserResolver(fn () => $owner);

        app(AnnouncementController::class)->store($request);

        $this->assertDatabaseHas('announcements', [
            'title' => 'Community notice',
            'category' => 'General',
            'project_id' => $projectId,
            'slots_needed' => null,
            'application_deadline' => null,
            'event_date' => null,
            'event_location' => null,
            'latitude' => null,
            'longitude' => null,
        ]);
    }

    public function test_participant_cannot_apply_to_a_general_announcement(): void
    {
        $participant = User::factory()->create(['role' => 'participant']);
        $announcement = new Announcement([
            'category' => 'General',
            'status' => 'published',
            'slots_needed' => null,
        ]);
        $request = Request::create('/participant/activities/1/apply', 'POST');
        $request->setUserResolver(fn () => $participant);

        try {
            app()->call([app(ParticipantController::class), 'apply'], ['request' => $request, 'announcement' => $announcement]);
            $this->fail('Participants must not apply to a General announcement.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }
    }

    public function test_participant_can_open_a_published_general_announcement(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $participant = User::factory()->create(['role' => 'participant']);
        $announcement = Announcement::create([
            'project_id' => null,
            'created_by' => $owner->id,
            'title' => 'Community notice',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $request = Request::create('/participant/activities/'.$announcement->id);
        $request->setUserResolver(fn () => $participant);

        $response = app(ParticipantController::class)->show($request, $announcement);

        $this->assertSame('PARTICIPANT.activity_show', $response->name());
    }

    public function test_participant_can_open_a_general_announcement_linked_to_an_approved_activity(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $participant = User::factory()->create(['role' => 'participant']);
        $projectId = $this->createProject($owner);
        $announcement = Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Activity information',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $request = Request::create('/participant/activities/'.$announcement->id);
        $request->setUserResolver(fn () => $participant);

        $response = app(ParticipantController::class)->show($request, $announcement);

        $this->assertSame('PARTICIPANT.activity_show', $response->name());
    }

    public function test_participant_can_preview_and_download_attachments_from_a_viewable_activity(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'student_org']);
        $participant = User::factory()->create(['role' => 'participant']);
        $announcement = Announcement::create([
            'project_id' => $this->createProject($owner),
            'created_by' => $owner->id,
            'title' => 'Activity with a guide',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $attachment = AnnouncementAttachment::create([
            'announcement_id' => $announcement->id,
            'original_name' => 'activity-guide.pdf',
            'file_path' => 'announcement_attachments/activity-guide.pdf',
        ]);
        $bytes = '%PDF-1.4 example activity guide';
        Storage::disk('public')->put($attachment->file_path, $bytes);
        $previewUrl = route('participant.activities.attachments.preview.content', [$announcement, $attachment]);
        $downloadUrl = route('participant.activities.attachments.download', [$announcement, $attachment]);

        $this->actingAs($participant)
            ->get(route('participant.activities.show', $announcement))
            ->assertOk()
            ->assertSee('Preview')
            ->assertSee('Download')
            ->assertSee($previewUrl, false)
            ->assertSee($downloadUrl, false);

        $this->get($previewUrl)
            ->assertOk()
            ->assertContent($bytes)
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderContains('Content-Disposition', 'inline')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($downloadUrl)
            ->assertDownload('activity-guide.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_activity_attachments_are_only_served_to_participants_who_can_view_the_activity(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'student_org']);
        $participant = User::factory()->create(['role' => 'participant']);
        $otherParticipant = User::factory()->create(['role' => 'participant']);
        $projectId = $this->createProject($owner);
        $published = Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Published activity',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $draft = Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Draft activity',
            'category' => 'General',
            'status' => 'draft',
        ]);
        $otherPublished = Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Another published activity',
            'category' => 'General',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $attachment = AnnouncementAttachment::create([
            'announcement_id' => $published->id,
            'original_name' => 'activity-guide.pdf',
            'file_path' => 'announcement_attachments/activity-guide.pdf',
        ]);
        Storage::disk('public')->put($attachment->file_path, 'pdf bytes');

        $previewUrl = route('participant.activities.attachments.preview.content', [$published, $attachment]);
        $downloadUrl = route('participant.activities.attachments.download', [$published, $attachment]);
        $mismatchedPreviewUrl = route('participant.activities.attachments.preview.content', [$otherPublished, $attachment]);

        $this->actingAs($owner)->get($previewUrl)->assertForbidden();
        $this->actingAs($participant)->get($mismatchedPreviewUrl)->assertNotFound();
        $this->get(route('participant.activities.attachments.download', [$draft, $attachment]))->assertNotFound();
        $this->actingAs($otherParticipant)->get($downloadUrl)->assertOk();
        $published->forceFill(['archived_at' => now()])->save();
        $this->get($downloadUrl)->assertNotFound();
    }

    public function test_owner_can_unpublish_and_participants_cannot_open_the_draft(): void
    {
        $owner = User::factory()->create(['role' => 'college_department']);
        $projectId = $this->createProject($owner);
        $announcement = Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Upcoming activity',
            'category' => 'Volunteer recruitment',
            'status' => 'published',
            'slots_needed' => 5,
            'published_at' => now(),
        ]);
        $this->mockAnnouncementRedirect();
        $request = Request::create('/student-org/announcements/'.$announcement->id.'/status', 'PATCH', [
            'status' => 'draft',
        ]);
        $request->setUserResolver(fn () => $owner);

        app(AnnouncementController::class)->updateStatus($request, $announcement);

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'status' => 'draft',
            'published_at' => null,
        ]);

        $participant = User::factory()->create(['role' => 'participant']);
        $participantRequest = Request::create('/participant/activities/'.$announcement->id);
        $participantRequest->setUserResolver(fn () => $participant);

        try {
            app(ParticipantController::class)->show($participantRequest, $announcement->fresh());
            $this->fail('Unpublished announcements must not be visible to participants.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }
    }

    private function createProject(User $owner): int
    {
        return (int) DB::table('projects')->insertGetId([
            'created_by' => $owner->id,
            'status' => 'csa_cleared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_recruitment_drafts_are_allowed_after_celp_but_publishing_requires_csa_clearance(): void
    {
        $owner = User::factory()->create(['role' => 'college_department']);
        $projectId = $this->createProject($owner);
        DB::table('projects')->where('id', $projectId)->update(['status' => 'approved']);
        $this->mockAnnouncementRedirect();
        $data = ['title' => 'Recruitment awaiting CSA', 'category' => 'Volunteer recruitment', 'project_id' => $projectId, 'slots_needed' => 5, 'status' => 'draft'];
        $request = Request::create('/student-org/announcements', 'POST', $data);
        $request->setUserResolver(fn () => $owner);
        app(AnnouncementController::class)->store($request);
        $draft = Announcement::where('project_id', $projectId)->firstOrFail();
        $this->assertSame('draft', $draft->status);
        $this->assertFalse($draft->recruitmentIsOpen());
        $this->mockBackRedirect();
        $publish = Request::create('/student-org/announcements/'.$draft->id.'/status', 'PATCH', ['status' => 'published']);
        $publish->setUserResolver(fn () => $owner);
        app(AnnouncementController::class)->updateStatus($publish, $draft);
        $this->assertSame('draft', $draft->fresh()->status);
        DB::table('projects')->where('id', $projectId)->update(['status' => 'csa_cleared']);
        $this->mockAnnouncementRedirect();
        app(AnnouncementController::class)->updateStatus($publish, $draft);
        $this->assertSame('published', $draft->fresh()->status);
        $this->assertTrue($draft->fresh()->recruitmentIsOpen());
    }

    public function test_expired_recruitment_deadline_is_shown_and_blocks_publish(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $projectId = $this->createProject($owner);
        $announcement = Announcement::create([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Expired recruitment',
            'category' => 'Volunteer recruitment',
            'status' => 'draft',
            'slots_needed' => 5,
            'application_deadline' => now()->subHour(),
        ]);
        $this->assertTrue($announcement->fresh()->application_deadline->lte(now('Asia/Manila')));

        $this->actingAs($owner)
            ->get(route('student_org.announcements.show', $announcement))
            ->assertOk()
            ->assertSee('Expired deadline')
            ->assertSee('Created');

        $this->actingAs($owner)
            ->from(route('student_org.announcements.show', $announcement))
            ->patch(route('student_org.announcements.status', $announcement), ['status' => 'published'])
            ->assertRedirect(route('student_org.announcements.show', $announcement))
            ->assertSessionHasErrors(['status' => 'The application deadline has passed. Update the deadline before publishing this recruitment.']);

        $this->assertSame('draft', $announcement->fresh()->status);
    }

    private function mockAnnouncementRedirect(): void
    {
        $redirector = \Mockery::mock(Redirector::class);
        $response = new RedirectResponse('/student-org/announcements');
        $response->setSession($this->app['session.store']);
        $redirector->shouldReceive('route')
            ->once()
            ->with('student_org.announcements')
            ->andReturn($response);

        $this->app->instance('redirect', $redirector);
    }

    private function mockBackRedirect(): void
    {
        $redirector = \Mockery::mock(Redirector::class);
        $response = new RedirectResponse('/student-org/announcements');
        $response->setSession($this->app['session.store']);
        $redirector->shouldReceive('back')
            ->once()
            ->andReturn($response);

        $this->app->instance('redirect', $redirector);
    }
}
