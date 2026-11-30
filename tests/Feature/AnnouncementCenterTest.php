<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use App\Services\AnnouncementCenterService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('restored_at')->nullable();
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
            'status' => 'approved',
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
}
