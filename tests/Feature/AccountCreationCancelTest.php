<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountCreationCancelTest extends TestCase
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
            $table->string('profile_photo_path')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('privacy_notice_required_at')->nullable();
            $table->timestamp('privacy_notice_prelogin_shown_at')->nullable();
            $table->unsignedBigInteger('privacy_notice_prelogin_shown_by')->nullable();
            $table->timestamp('privacy_notice_accepted_at')->nullable();
            $table->string('privacy_notice_version', 20)->nullable();
            $table->string('privacy_notice_ip', 45)->nullable();
            $table->text('privacy_notice_user_agent')->nullable();
            $table->timestamps();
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

    public function test_csa_director_must_confirm_before_leaving_account_creation(): void
    {
        $director = User::factory()->create([
            'role' => 'csa_director',
            'privacy_notice_accepted_at' => now(),
            'privacy_notice_version' => '1.0',
        ]);

        $this->actingAs($director)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('href="'.route('csa.director.dashboard').'" class="cu-btn-secondary"', false)
            ->assertSee('data-confirm-title="Cancel account creation?"', false)
            ->assertSee('data-confirm-body="Any information you entered will be lost."', false)
            ->assertSee('data-confirm-ok="Leave page"', false)
            ->assertSee('data-confirm-cancel="Keep creating"', false)
            ->assertSee('data-confirm-navigation', false)
            ->assertSee('data-confirm-title="Leave account creation?"', false)
            ->assertSee('data-confirm-body="You have unsaved changes. If you leave now, they will be lost."', false)
            ->assertSee('autocomplete="email"', false)
            ->assertDontSee('Institutional or personal address')
            ->assertDontSee('paste is disabled')
            ->assertDontSee('onpaste="return false;"', false);

        foreach (['celp_head', 'coordinator', 'celp_secretary'] as $role) {
            $creator = User::factory()->create([
                'role' => $role,
                'privacy_notice_accepted_at' => now(),
                'privacy_notice_version' => '1.0',
            ]);

            $this->actingAs($creator)
                ->get(route('users.create'))
                ->assertOk()
                ->assertSee('data-confirm-navigation', false)
                ->assertSee('data-confirm-title="Leave account creation?"', false)
                ->assertSee('data-confirm-body="You have unsaved changes. If you leave now, they will be lost."', false);
        }
    }

    public function test_manage_accounts_keeps_create_account_in_the_header_only(): void
    {
        foreach (['celp_head', 'coordinator', 'celp_secretary'] as $role) {
            $creator = User::factory()->create([
                'role' => $role,
                'privacy_notice_accepted_at' => now(),
                'privacy_notice_version' => '1.0',
            ]);

            $response = $this->actingAs($creator)->get(route('users.index'));
            $html = $response->getContent();

            $response->assertOk()
                ->assertSee('<span>Manage accounts</span>', false)
                ->assertSee('href="'.route('users.create').'"', false)
                ->assertSee('Create account');

            $this->assertStringNotContainsString('<span>Create account</span>', $html);
        }

        $director = User::factory()->create([
            'role' => 'csa_director',
            'privacy_notice_accepted_at' => now(),
            'privacy_notice_version' => '1.0',
        ]);
        $response = $this->actingAs($director)->get(route('users.index'));
        $html = $response->getContent();

        $response->assertOk()
            ->assertSee('<span>Manage org</span>', false)
            ->assertSee('href="'.route('users.create').'"', false)
            ->assertSee('Create Organization');

        $this->assertStringNotContainsString('<span>Create org</span>', $html);
    }

    public function test_participant_creation_shows_privacy_notice_but_does_not_record_personal_acceptance(): void
    {
        $creator = User::factory()->create([
            'role' => 'celp_head',
            'privacy_notice_accepted_at' => now(),
            'privacy_notice_version' => '1.0',
        ]);

        $response = $this->actingAs($creator)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('participant-privacy-notice', false)
            ->assertSee('I showed this Privacy Notice to the participant', false)
            ->assertSee('personally accept it on first login', false);

        $this->assertStringContainsString('Privacy Notice and Acceptable Use', $response->getContent());
    }

    public function test_privacy_acceptance_is_required_after_password_change_and_is_recorded(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'must_change_password' => false,
            'privacy_notice_required_at' => now(),
            'privacy_notice_accepted_at' => null,
        ]);

        $this->actingAs($participant)
            ->get(route('participant.dashboard'))
            ->assertRedirect(route('privacy.notice'));

        $this->get(route('privacy.notice'))
            ->assertOk()
            ->assertSee('Privacy Notice and Acceptable Use')
            ->assertSee('Agree and continue');

        $this->post(route('privacy.accept'))
            ->assertRedirect(route('participant.dashboard'))
            ->assertSessionHas('status', 'Privacy Notice accepted.');

        $participant->refresh();
        $this->assertNotNull($participant->privacy_notice_accepted_at);
        $this->assertSame('1.0', $participant->privacy_notice_version);

        $acceptedAt = $participant->privacy_notice_accepted_at->toDateTimeString();
        $this->get(route('privacy.notice'))
            ->assertOk()
            ->assertSee('Notice accepted')
            ->assertDontSee('Agree and continue')
            ->assertDontSee('Disagree and sign out');

        $this->post(route('privacy.accept'))
            ->assertRedirect(route('participant.dashboard'))
            ->assertSessionHas('status', 'You have already accepted the Privacy Notice.');
        $this->assertSame($acceptedAt, $participant->fresh()->privacy_notice_accepted_at->toDateTimeString());
    }

    public function test_disagree_signs_out_and_ends_the_session(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'must_change_password' => false,
            'privacy_notice_required_at' => now(),
            'privacy_notice_accepted_at' => null,
        ]);

        $this->actingAs($participant)
            ->post(route('privacy.disagree'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
    }
}
