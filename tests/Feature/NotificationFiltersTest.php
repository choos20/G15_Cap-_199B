<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationFiltersTest extends TestCase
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

        Schema::create('notifications', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
            $table->softDeletes('archived_at');
            $table->id();
            $table->unsignedBigInteger('created_by');
            $table->string('title');
            $table->string('status');
        });
    }

    public function test_notifications_can_be_filtered_by_read_status_and_searched(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $this->createNotification($user, 'Project approved', 'Your project has been approved.');
        $this->createNotification($user, 'Activity reminder', 'The event starts tomorrow.', now());

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertViewHas('notifications', function ($notifications) {
                return $notifications->count() === 1
                    && $notifications->first()->data['title'] === 'Project approved';
            });

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'read']))
            ->assertOk()
            ->assertViewHas('notifications', function ($notifications) {
                return $notifications->count() === 1
                    && $notifications->first()->data['title'] === 'Activity reminder';
            });

        $this->actingAs($user)
            ->get(route('notifications.index', ['search' => 'tomorrow']))
            ->assertOk()
            ->assertViewHas('notifications', function ($notifications) {
                return $notifications->count() === 1
                    && $notifications->first()->data['title'] === 'Activity reminder';
            });

        $this->actingAs($user)
            ->get(route('notifications.index', ['search' => 'PROJECT']))
            ->assertOk()
            ->assertViewHas('notifications', function ($notifications) {
                return $notifications->count() === 1
                    && $notifications->first()->data['title'] === 'Project approved';
            });
    }

    public function test_notification_pagination_uses_shared_chevron_controls_without_page_numbers(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        for ($index = 0; $index < 21; $index++) {
            $this->createNotification($user, 'Update '.$index, 'Notification body '.$index, now()->subMinutes($index));
        }

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('1&ndash;20 of 21', false)
            ->assertSee('aria-label="Previous page"', false)
            ->assertSee('aria-label="Next page"', false)
            ->assertDontSee('Go to page', false);
    }

    public function test_all_authenticated_role_sidebars_use_the_bell_for_notifications(): void
    {
        $roles = [
            'participant',
            'student_org',
            'college_department',
            'celp_secretary',
            'coordinator',
            'celp_head',
            'csa_director',
        ];

        foreach ($roles as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->withViewErrors([]);
            $this->actingAs($user);
            $html = view('layouts.admin')->render();
            $notificationsUrl = route('notifications.index');

            $this->assertSame(1, substr_count($html, 'href="'.$notificationsUrl.'"'), $role);
            $this->assertStringContainsString('id="notif-bell"', $html);
            $this->assertStringContainsString('>View all</a>', $html);
            $this->assertStringNotContainsString('<span>Notifications</span>', $html);
        }
    }

    public function test_clicking_a_notification_marks_it_read_and_opens_its_internal_destination(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $notification = $this->createNotification(
            $user,
            'Project approved',
            'Your project has been approved.',
            null,
            ['url' => route('notifications.index')]
        );

        $this->actingAs($user)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_a_user_can_remove_only_their_own_notification_and_the_unread_count_updates(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $other = User::factory()->create(['role' => 'participant']);
        $unread = $this->createNotification($user, 'Unread update', 'Needs attention.');
        $read = $this->createNotification($user, 'Read update', 'Already reviewed.', now());
        $otherNotification = $this->createNotification($other, 'Private update', 'Not yours.');

        $this->actingAs($user)
            ->deleteJson(route('notifications.dismiss', $unread->id))
            ->assertOk()
            ->assertJsonPath('message', 'Notification removed.')
            ->assertJsonPath('unread_count', 0);

        $this->assertNotNull($unread->fresh()->dismissed_at);
        $this->assertNull($read->fresh()->dismissed_at);

        $this->actingAs($user)
            ->get(route('notifications.index', ['search' => 'update']))
            ->assertViewHas('notifications', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $read->id)
            ->assertViewHas('unreadCount', 0);

        $this->actingAs($user)
            ->deleteJson(route('notifications.dismiss', $otherNotification->id))
            ->assertNotFound();

        $this->assertNull($otherNotification->fresh()->dismissed_at);
    }

    public function test_undo_restores_a_notification_without_changing_its_previous_read_state(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $notification = $this->createNotification($user, 'Restorable update', 'Restore me.');
        $notification->forceFill(['dismissed_at' => now()])->save();

        $this->actingAs($user)
            ->postJson(route('notifications.restore', $notification->id))
            ->assertOk()
            ->assertJsonPath('message', 'Notification restored.')
            ->assertJsonPath('unread_count', 1);

        $restored = $notification->fresh();
        $this->assertNull($restored->dismissed_at);
        $this->assertNull($restored->read_at);
    }

    public function test_notification_read_state_can_be_toggled_for_the_authenticated_recipient(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $notification = $this->createNotification($user, 'Toggle update', 'Read state changes.');

        $this->actingAs($user)
            ->postJson(route('notifications.toggle_read', $notification->id))
            ->assertOk()
            ->assertJsonPath('read', true)
            ->assertJsonPath('unread_count', 0);
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($user)
            ->postJson(route('notifications.toggle_read', $notification->id))
            ->assertOk()
            ->assertJsonPath('read', false)
            ->assertJsonPath('unread_count', 1);
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_mandatory_critical_security_notifications_cannot_be_removed(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $notification = $this->createNotification($user, 'Security alert', 'Action required.', null, [
            'category' => 'security',
            'severity' => 'critical',
            'security_alert' => true,
            'requires_acknowledgment' => true,
        ]);

        $this->actingAs($user)
            ->deleteJson(route('notifications.dismiss', $notification->id))
            ->assertStatus(422)
            ->assertJsonPath('message', 'This notification requires acknowledgment and cannot be removed.');

        $this->assertNull($notification->fresh()->dismissed_at);
    }

    public function test_notification_source_falls_back_when_actor_has_been_removed(): void
    {
        $viewer = User::factory()->create(['role' => 'participant']);
        $actor = User::factory()->create([
            'role' => 'student_org',
            'name' => 'Maria B. Representative',
            'organization_name' => 'United Balilinhon Students Association',
        ]);
        $actorNotification = $this->createNotification(
            $viewer,
            'Project approved',
            'Your project has been approved.',
            null,
            ['actor_id' => $actor->id, 'actor_type' => 'user']
        );
        $removedActorNotification = $this->createNotification(
            $viewer,
            'Review completed',
            'The review was completed by an account that is no longer available.',
            null,
            ['actor_id' => 999999, 'actor_type' => 'user']
        );

        $this->actingAs($viewer)
            ->get(route('notifications.index'))
            ->assertViewHas('notificationSources', function (array $sources) use ($actor, $actorNotification, $removedActorNotification) {
                $actorSource = $sources[(string) $actorNotification->id] ?? [];
                $removedSource = $sources[(string) $removedActorNotification->id] ?? [];

                return $actorSource['label'] === $actor->organization_name
                    && $actorSource['initials'] === 'UB'
                    && $actorSource['avatar_type'] === 'organization'
                    && $actorSource['fallback'] === false
                    && $removedSource['label'] === 'Former account'
                    && $removedSource['fallback'] === true
                    && $removedSource['avatar_url'] === null;
            });
    }

    public function test_initiator_filters_combine_and_are_scoped_to_the_recipient(): void
    {
        $metadataQueries = [];
        \DB::listen(function ($query) use (&$metadataQueries) {
            if (str_contains(strtolower($query->sql), 'select distinct') && str_contains($query->sql, 'actor_role')) {
                $metadataQueries[] = strtolower($query->sql);
            }
        });
        $viewer = User::factory()->create(['role' => 'student_org']);
        $other = User::factory()->create(['role' => 'student_org']);
        $secretary = User::factory()->create(['role' => 'celp_secretary', 'name' => 'Leah Secretary']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $this->createNotification($viewer, 'Proposal endorsed', 'Review complete', null, ['actor_id' => $secretary->id, 'category' => 'proposal_updates']);
        $this->createNotification($viewer, 'Another update', 'Review complete', now(), ['actor_id' => $secretary->id, 'category' => 'proposal_updates']);
        $this->createNotification($viewer, 'Application', 'Volunteer joined', null, ['actor_id' => $coordinator->id, 'category' => 'volunteer_applications']);
        $this->createNotification($viewer, 'Old notice', 'Legacy record');
        $this->createNotification($other, 'Private notice', 'Not yours', null, ['actor_role' => 'csa_director', 'category' => 'security']);

        $this->actingAs($viewer)->get(route('notifications.index', [
            'filter' => 'unread', 'sender' => 'celp_secretary', 'category' => 'proposal_updates', 'search' => 'Leah', 'date' => 'today',
        ]))->assertOk()->assertViewHas('notifications', fn ($rows) => $rows->total() === 1 && $rows->first()->data['title'] === 'Proposal endorsed')
            ->assertViewHas('senderOptions', fn ($options) => ! $options->contains('csa_director'))
            ->assertViewHas('categoryOptions', fn ($options) => ! $options->contains('security'));
        $this->assertNotEmpty($metadataQueries);
        $this->assertStringNotContainsString('order by', $metadataQueries[0]);

        $this->actingAs($viewer)->get(route('notifications.index', ['sender' => 'unknown', 'category' => 'uncategorized']))
            ->assertOk()->assertViewHas('notifications', fn ($rows) => $rows->total() === 1 && $rows->first()->data['title'] === 'Old notice');
        $this->actingAs($viewer)->get(route('notifications.index', ['category' => 'security']))
            ->assertOk()->assertViewHas('notifications', fn ($rows) => $rows->total() === 0);
    }

    public function test_notification_avatar_uses_only_logo_or_initials_fallback(): void
    {
        $logoMarkup = view('components.notification-avatar', [
            'source' => [
                'initials' => 'UB',
                'avatar_url' => 'https://example.test/organization-logo.png',
                'avatar_type' => 'organization',
                'fallback' => false,
            ],
            'size' => 44,
        ])->render();

        $this->assertStringContainsString('<img src=', $logoMarkup);
        $this->assertStringContainsString('--notification-avatar-size: 44px', $logoMarkup);
        $this->assertStringContainsString('https://example.test/organization-logo.png', $logoMarkup);
        $this->assertStringNotContainsString('class="notification-avatar__initials"', $logoMarkup);

        $initialsMarkup = view('components.notification-avatar', [
            'source' => [
                'initials' => 'UB',
                'avatar_url' => null,
                'avatar_type' => 'organization',
                'fallback' => false,
            ],
            'size' => 44,
        ])->render();

        $this->assertStringContainsString('class="notification-avatar__initials"', $initialsMarkup);
        $this->assertStringContainsString('>UB</span>', $initialsMarkup);
        $this->assertStringNotContainsString('<img', $initialsMarkup);
    }

    private function createNotification(User $user, string $title, string $body, $readAt = null, array $extraData = [])
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'project.update',
            'data' => array_merge(['title' => $title, 'body' => $body], $extraData),
            'read_at' => $readAt,
        ]);
    }
}
