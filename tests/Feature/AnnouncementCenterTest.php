<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use App\Services\AnnouncementCenterService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnnouncementCenterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('participant');
            $table->string('organization_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->foreignId('created_by');
            $table->string('status')->default('approved');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->nullable();
            $table->foreignId('created_by');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->default('General');
            $table->string('status')->default('draft');
            $table->string('priority')->default('normal');
            $table->unsignedInteger('slots_needed')->nullable();
            $table->dateTime('application_deadline')->nullable();
            $table->dateTime('event_date')->nullable();
            $table->string('event_location')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->unsignedBigInteger('archived_by')->nullable();
            $table->timestamp('restored_at')->nullable();
            $table->unsignedBigInteger('restored_by')->nullable();
            $table->timestamps();
        });
        Schema::create('announcement_audiences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('announcement_id');
            $table->string('audience_key');
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
        Schema::create('announcement_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('announcement_id');
            $table->foreignId('user_id');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['announcement_id', 'user_id']);
        });
        Schema::create('announcement_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('announcement_id');
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        Schema::create('project_participant_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id');
            $table->foreignId('user_id');
            $table->timestamps();
        });
        Schema::create('volunteer_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('announcement_id');
            $table->foreignId('user_id');
            $table->string('status')->default('pending');
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id']);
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
    }

    public function test_publishing_materializes_unique_activity_recipients_and_keeps_notifications_separate(): void
    {
        $initiator = User::factory()->create(['role' => 'student_org', 'organization_name' => 'Green Campus Org']);
        $participant = User::factory()->create(['role' => 'participant']);
        $projectId = DB::table('projects')->insertGetId([
            'title' => 'Community garden',
            'created_by' => $initiator->id,
            'status' => 'csa_cleared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('project_participant_enrollments')->insert([
            'project_id' => $projectId,
            'user_id' => $participant->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($initiator)->post(route('announcement_center.store'), [
            'title' => 'Bring your gloves',
            'description' => 'Please bring gloves to the activity.',
            'priority' => 'normal',
            'status' => 'published',
            'project_id' => $projectId,
            'audiences' => ['activity_everyone', 'activity_registered'],
            'confirm_publish' => 1,
            'recipient_count' => 2,
        ]);

        $announcement = Announcement::query()->firstOrFail();
        $response->assertRedirect(route('announcement_center.index', ['tab' => 'mine']))
            ->assertSessionHas('status', 'Announcement published successfully.');
        $this->assertSame(2, DB::table('announcement_recipients')->where('announcement_id', $announcement->id)->count());
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'announcement.created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'announcement.published']);

        $center = app(AnnouncementCenterService::class);
        $this->assertSame(1, $center->unreadCount($participant));
        $this->assertSame(1, $center->unreadCount($initiator));

        $this->actingAs($participant)
            ->get(route('announcement_center.show', $announcement))
            ->assertOk()
            ->assertSee('Bring your gloves');

        $this->assertSame(0, $center->unreadCount($participant));
        $this->assertDatabaseCount('notifications', 0);
    }

    #[DataProvider('announcementOwnerRoles')]
    public function test_publishers_can_archive_view_and_restore_their_own_announcements(string $role): void
    {
        $publisher = User::factory()->create(['role' => $role]);
        $otherPublisher = User::factory()->create(['role' => $role]);
        $announcement = Announcement::create([
            'created_by' => $publisher->id,
            'title' => 'Community garden update',
            'description' => 'The garden meeting notes remain available after archiving.',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $activeAnnouncement = Announcement::create([
            'created_by' => $publisher->id,
            'title' => 'Upcoming garden meeting',
            'status' => 'draft',
        ]);
        $otherAnnouncement = Announcement::create([
            'created_by' => $otherPublisher->id,
            'title' => 'Another publisher archived notice',
            'status' => 'published',
        ]);
        $otherAnnouncement->forceFill(['archived_at' => now(), 'archived_by' => $otherPublisher->id])->save();
        $activeUrl = route('announcement_center.manage');
        $archivedUrl = route('announcement_center.manage', ['archived' => 1]);

        $this->actingAs($publisher)
            ->from($activeUrl)
            ->post(route('announcement_center.archive', $announcement))
            ->assertRedirect($activeUrl)
            ->assertSessionHas('status', 'Announcement archived.');

        $this->assertNotNull($announcement->fresh()->archived_at);
        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'archived_by' => $publisher->id]);
        $this->get($activeUrl)->assertOk()
            ->assertSee($activeAnnouncement->title)
            ->assertViewHas('announcements', fn ($announcements) => $announcements->total() === 1 && $announcements->first()->is($activeAnnouncement));
        $this->get($archivedUrl)->assertOk()
            ->assertSee($announcement->title)
            ->assertSee(route('announcement_center.restore', $announcement), false)
            ->assertViewHas('announcements', fn ($announcements) => $announcements->total() === 1 && $announcements->first()->is($announcement))
            ->assertDontSee('No announcements are in this view.');
        $this->get(route('announcement_center.show', $announcement))->assertOk()
            ->assertSee($announcement->description);
        $this->assertFalse(app(AnnouncementCenterService::class)->mineQuery($publisher)->whereKey($announcement->id)->exists());
        $this->assertFalse(app(AnnouncementCenterService::class)->receivedQuery($otherPublisher)->whereKey($announcement->id)->exists());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'announcement.archived', 'actor_id' => $publisher->id, 'subject_id' => $announcement->id,
        ]);

        $this->from($archivedUrl)
            ->post(route('announcement_center.restore', $announcement))
            ->assertRedirect($archivedUrl)
            ->assertSessionHas('status', 'Announcement restored as a draft.');

        $restored = $announcement->fresh();
        $this->assertNull($restored->archived_at);
        $this->assertSame('draft', $restored->status);
        $this->assertNull($restored->published_at);
        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'restored_by' => $publisher->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'announcement.restored', 'actor_id' => $publisher->id, 'subject_id' => $announcement->id,
        ]);
        $this->get($archivedUrl)->assertOk()->assertViewHas('announcements', fn ($announcements) => $announcements->isEmpty());
        $this->get($activeUrl)->assertOk()->assertSee($announcement->title)->assertSee($activeAnnouncement->title);
    }

    #[DataProvider('announcementOwnerRoles')]
    public function test_publishers_cannot_archive_or_restore_another_publishers_announcements(string $role): void
    {
        $publisher = User::factory()->create(['role' => $role]);
        $otherPublisher = User::factory()->create(['role' => $role]);
        $active = Announcement::create([
            'created_by' => $otherPublisher->id, 'title' => 'Another publisher active notice', 'status' => 'published',
        ]);
        $archived = Announcement::create([
            'created_by' => $otherPublisher->id, 'title' => 'Another publisher archived notice', 'status' => 'published',
        ]);
        $archived->forceFill(['archived_at' => now(), 'archived_by' => $otherPublisher->id])->save();

        $this->actingAs($publisher)
            ->post(route('announcement_center.archive', $active))->assertForbidden();
        $this->post(route('announcement_center.restore', $archived))->assertForbidden();
        $this->get(route('announcement_center.show', $archived))->assertForbidden();

        $this->assertNull($active->fresh()->archived_at);
        $this->assertNotNull($archived->fresh()->archived_at);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public static function announcementOwnerRoles(): array
    {
        return [
            'student organization initiator' => ['student_org'],
            'college department initiator' => ['college_department'],
            'coordinator' => ['coordinator'],
            'CELP secretary' => ['celp_secretary'],
        ];
    }

    public function test_project_initiator_cannot_target_an_unrelated_activity(): void
    {
        $initiator = User::factory()->create(['role' => 'student_org']);
        $otherInitiator = User::factory()->create(['role' => 'student_org']);
        $projectId = DB::table('projects')->insertGetId([
            'title' => 'Another organization activity',
            'created_by' => $otherInitiator->id,
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($initiator)
            ->from(route('announcement_center.create'))
            ->post(route('announcement_center.store'), [
                'title' => 'Unauthorized activity notice',
                'description' => 'This should not be published.',
                'priority' => 'normal',
                'status' => 'draft',
                'project_id' => $projectId,
                'audiences' => ['activity_everyone'],
            ])
            ->assertRedirect(route('announcement_center.create'))
            ->assertSessionHasErrors('project_id');

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_csa_cleared_project_initiator_can_publish_recruitment_with_capacity_and_deadline(): void
    {
        $initiator = User::factory()->create(['role' => 'college_department']);
        $projectId = DB::table('projects')->insertGetId([
            'title' => 'Community garden',
            'created_by' => $initiator->id,
            'status' => 'csa_cleared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $deadline = now('Asia/Manila')->addDays(4)->startOfMinute();
        $eventDate = now('Asia/Manila')->addDays(8)->startOfMinute();

        $this->actingAs($initiator)->get(route('announcement_center.create'))
            ->assertOk()
            ->assertSee('Plain announcement')
            ->assertSee('Volunteer recruitment')
            ->assertSee('Volunteer slots');

        $this->actingAs($initiator)->post(route('announcement_center.store'), [
            'title' => 'Garden volunteer recruitment',
            'description' => 'Join the community garden team.',
            'category' => 'Volunteer recruitment',
            'priority' => 'normal',
            'status' => 'published',
            'project_id' => $projectId,
            'slots_needed' => 6,
            'application_deadline' => $deadline->format('Y-m-d\TH:i'),
            'event_date' => $eventDate->format('Y-m-d\TH:i'),
            'event_location' => 'Community garden',
            'audiences' => ['activity_everyone'],
            'confirm_publish' => 1,
            'recipient_count' => 1,
        ])->assertRedirect(route('announcement_center.index', ['tab' => 'mine']));

        $announcement = Announcement::query()->firstOrFail();
        $this->assertSame('Volunteer recruitment', $announcement->category);
        $this->assertSame(6, $announcement->slots_needed);
        $this->assertTrue($announcement->application_deadline->equalTo($deadline->utc()));
        $this->assertSame('Community garden', $announcement->event_location);
        $this->assertDatabaseHas('announcement_recipients', [
            'announcement_id' => $announcement->id,
            'user_id' => $initiator->id,
        ]);
        $this->actingAs($initiator)->get(route('announcement_center.manage'))
            ->assertOk()
            ->assertSee('Review applicants')
            ->assertSee(route('student_org.volunteers.show', $announcement), false)
            ->assertSee('Open for applications')
            ->assertSee('0 / 6 accepted');
    }

    public function test_recruitment_selector_only_lists_owned_active_celp_approved_projects(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $other = User::factory()->create(['role' => 'student_org']);
        $eligible = [];
        foreach (['submitted', 'endorsed_by_secretary', 'endorsed_by_coordinator', 'returned_by_secretary', 'returned_by_coordinator', 'returned_by_celp_head', 'returned_by_csa', 'approved', 'csa_cleared'] as $status) {
            $id = DB::table('projects')->insertGetId(['title' => 'Project '.$status, 'created_by' => $owner->id, 'status' => $status]);
            if (in_array($status, ['approved', 'csa_cleared'], true)) $eligible[] = $id;
        }
        DB::table('projects')->insert(['title' => 'Another owner', 'created_by' => $other->id, 'status' => 'approved']);
        DB::table('projects')->insert(['title' => 'Archived project', 'created_by' => $owner->id, 'status' => 'approved', 'archived_at' => now()]);

        $this->actingAs($owner)->get(route('announcement_center.create'))->assertOk()
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->sort()->values()->all() === $eligible)
            ->assertSee('Approved by CELP Head')->assertSee('Only your CELP-approved activities');
    }

    public function test_celp_approved_initiators_can_save_and_publish_recruitments_before_csa_clearance(): void
    {
        foreach (['student_org', 'college_department'] as $role) {
            $owner = User::factory()->create(['role' => $role]);
            foreach (['draft', 'published'] as $status) {
                $project = DB::table('projects')->insertGetId(['title' => 'Approved activity', 'created_by' => $owner->id, 'status' => 'approved']);
                $this->actingAs($owner)->post(route('announcement_center.store'), [
                    'title' => 'Recruit volunteers', 'description' => 'Join our approved activity.',
                    'category' => 'Volunteer recruitment', 'priority' => 'normal', 'status' => $status,
                    'project_id' => $project, 'slots_needed' => 5, 'audiences' => ['activity_everyone'],
                    'confirm_publish' => 1, 'recipient_count' => 1,
                ])->assertRedirect()->assertSessionHasNoErrors();
                $this->assertDatabaseHas('announcements', ['project_id' => $project, 'status' => $status, 'slots_needed' => 5]);
            }
        }
    }

    public function test_recruitment_rejects_unapproved_projects_on_create_and_update(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = DB::table('projects')->insertGetId(['title' => 'Unapproved activity', 'created_by' => $owner->id, 'status' => 'approved']);
        $existing = Announcement::create(['created_by' => $owner->id, 'project_id' => $project, 'title' => 'Original recruitment', 'description' => 'Original details', 'category' => 'Volunteer recruitment', 'status' => 'draft', 'slots_needed' => 5]);
        $existing->audiences()->create(['audience_key' => 'activity_everyone']);
        foreach (['submitted', 'endorsed_by_secretary', 'endorsed_by_coordinator', 'returned_by_secretary', 'returned_by_coordinator', 'returned_by_celp_head', 'returned_by_csa'] as $phase) {
            DB::table('projects')->where('id', $project)->update(['status' => $phase]);
            foreach (['draft', 'published'] as $status) {
                $data = ['title' => 'Unapproved recruitment', 'description' => 'Must not save.', 'category' => 'Volunteer recruitment', 'priority' => 'normal', 'status' => $status, 'project_id' => $project, 'slots_needed' => 5, 'audiences' => ['activity_everyone'], 'confirm_publish' => 1, 'recipient_count' => 1];
                $this->actingAs($owner)->post(route('announcement_center.store'), $data)->assertSessionHasErrors('project_id');
                $this->put(route('announcement_center.update', $existing), $data)->assertSessionHasErrors('project_id');
            }
        }
        $this->assertDatabaseCount('announcements', 1);
        $this->assertSame('Original recruitment', $existing->fresh()->title);
    }

    public function test_project_initiator_cannot_publish_from_an_uncleared_activity(): void
    {
        $initiator = User::factory()->create(['role' => 'student_org']);
        $projectId = DB::table('projects')->insertGetId([
            'title' => 'Awaiting CSA activity',
            'created_by' => $initiator->id,
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($initiator)->from(route('announcement_center.create'))
            ->post(route('announcement_center.store'), [
                'title' => 'Not ready to publish',
                'description' => 'This project is still awaiting final clearance.',
                'category' => 'General',
                'priority' => 'normal',
                'status' => 'published',
                'project_id' => $projectId,
                'audiences' => ['activity_everyone'],
                'confirm_publish' => 1,
                'recipient_count' => 1,
            ])
            ->assertRedirect(route('announcement_center.create'))
            ->assertSessionHasErrors('project_id');

        $this->assertDatabaseCount('announcements', 0);
    }
}
