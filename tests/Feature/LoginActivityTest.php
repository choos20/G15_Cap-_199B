<?php

namespace Tests\Feature;

use App\Models\LoginActivity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginActivityTest extends TestCase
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
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('mfa_enabled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('login_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name')->nullable();
            $table->string('user_email')->nullable();
            $table->string('user_role')->nullable();
            $table->string('status');
            $table->text('ip_address')->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->string('location_label')->nullable();
            $table->string('device_type')->nullable();
            $table->string('browser')->nullable();
            $table->string('operating_system')->nullable();
            $table->boolean('mfa_used')->default(false);
            $table->boolean('is_suspicious')->default(false);
            $table->string('failure_reason')->nullable();
            $table->string('suspicious_reason')->nullable();
            $table->string('review_status')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id']);
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function test_a_user_can_only_see_their_own_login_activity(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $other = User::factory()->create(['name' => 'Private User', 'role' => 'participant']);

        LoginActivity::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'status' => LoginActivity::STATUS_SUCCESS,
            'location_label' => 'PH',
            'device_type' => 'Desktop',
            'browser' => 'Chrome',
            'operating_system' => 'Windows',
        ]);
        LoginActivity::create([
            'user_id' => $other->id,
            'user_name' => $other->name,
            'user_email' => $other->email,
            'user_role' => $other->role,
            'status' => LoginActivity::STATUS_SUCCESS,
            'location_label' => 'PH',
        ]);

        $this->actingAs($user)
            ->get(route('account.login_activity'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertDontSee($other->name);
    }

    public function test_device_icons_follow_recorded_types_in_personal_and_audit_views(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        foreach (['Desktop' => 'desktop', 'Mobile' => 'smartphone', 'Tablet' => 'tablet', 'Laptop' => 'laptop', 'Unknown' => 'circle-help', '' => 'circle-help'] as $type => $icon) {
            $activity = LoginActivity::create([
                'user_id' => $head->id, 'user_name' => $head->name, 'user_email' => $head->email,
                'user_role' => $head->role, 'status' => LoginActivity::STATUS_SUCCESS,
                'device_type' => $type, 'browser' => 'Chrome', 'operating_system' => 'Windows',
            ]);
            $this->assertSame($icon, $activity->deviceIcon());
        }

        foreach (['account.login_activity', 'login-audit.index'] as $route) {
            $response = $this->actingAs($head)->get(route($route))->assertOk();
            foreach (['desktop', 'smartphone', 'tablet', 'laptop', 'circle-help'] as $icon) {
                $response->assertSee('data-device-icon="'.$icon.'"', false);
            }
            $response->assertSee('Desktop · Chrome · Windows');
        }
    }

    public function test_celp_head_can_review_staff_login_activity_but_not_participant_activity(): void
    {
        $head = User::factory()->create(['role' => 'celp_head', 'name' => 'CELP Head']);
        $staff = User::factory()->create(['role' => 'celp_secretary', 'name' => 'CELP Secretary']);
        $participant = User::factory()->create(['role' => 'participant', 'name' => 'Participant Private']);

        foreach ([$staff, $participant] as $account) {
            LoginActivity::create([
                'user_id' => $account->id,
                'user_name' => $account->name,
                'user_email' => $account->email,
                'user_role' => $account->role,
                'status' => LoginActivity::STATUS_SUCCESS,
            ]);
        }

        $this->actingAs($head)
            ->get(route('login-audit.index'))
            ->assertOk()
            ->assertSee($staff->name)
            ->assertDontSee($participant->name);
    }

    public function test_participant_cannot_open_the_administrative_login_audit(): void
    {
        $participant = User::factory()->create(['role' => 'participant']);

        $this->actingAs($participant)
            ->get(route('login-audit.index'))
            ->assertForbidden();
    }

    public function test_audit_center_redirects_to_login_activity_and_preserves_access(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $director = User::factory()->create(['role' => 'csa_director']);
        $participant = User::factory()->create(['role' => 'participant']);

        $this->actingAs($head)
            ->get(route('security.audit_center'))
            ->assertRedirect(route('login-audit.index'));

        $this->actingAs($head)
            ->get(route('login-audit.index'))
            ->assertOk()
            ->assertSee('Login &amp; Security Activity', false)
            ->assertSee('System Audit Trail')
            ->assertSee('Back to Security')
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('>Audit Center</a>', false);

        $this->actingAs($director)
            ->get(route('security.audit_center'))
            ->assertRedirect(route('login-audit.index'));

        $this->actingAs($director)
            ->get(route('login-audit.index'))
            ->assertOk()
            ->assertSee('Login &amp; Security Activity', false)
            ->assertDontSee('System Audit Trail');

        $this->actingAs($participant)
            ->get(route('security.audit_center'))
            ->assertForbidden();

        foreach (['coordinator', 'celp_secretary'] as $role) {
            $staff = User::factory()->create(['role' => $role]);
            $this->actingAs($staff)->get(route('security.audit_center'))->assertForbidden();
            $this->actingAs($staff)->get(route('login-audit.index'))->assertForbidden();
        }
    }

    public function test_protected_user_can_view_personal_security_pages_before_mfa_enrollment(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);

        $this->be($head)
            ->get(route('account.security'))
            ->assertOk();

        $this->be($head)
            ->get(route('account.login_activity'))
            ->assertOk();
    }

    public function test_security_page_combines_mfa_password_and_login_activity_sections(): void
    {
        $user = User::factory()->create(['role' => 'participant']);

        $this->actingAs($user)
            ->get(route('account.security'))
            ->assertOk()
            ->assertSee('Sign-in protection')
            ->assertSee('Change password')
            ->assertSee('Recent login activity')
            ->assertDontSee('Security settings</a>')
            ->assertDontSee('Login activity</a>');
    }

    public function test_a_successful_login_creates_a_private_activity_record(): void
    {
        $user = User::factory()->create([
            'email' => 'participant@example.test',
            'password' => Hash::make('correct-password'),
            'role' => 'participant',
        ]);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0')
            ->post(route('login.submit'), [
                'user' => $user->email,
                'password' => 'correct-password',
            ])
            ->assertRedirect(route('participant.dashboard'));

        $this->assertDatabaseHas('login_activities', [
            'user_id' => $user->id,
            'status' => LoginActivity::STATUS_SUCCESS,
            'device_type' => 'Desktop',
            'browser' => 'Chrome',
            'operating_system' => 'Windows',
            'mfa_used' => false,
        ]);
    }

    public function test_a_successful_login_records_an_ip_based_location_when_the_client_ip_is_forwarded(): void
    {
        Http::fake([
            'https://ipwho.is/*' => Http::response([
                'success' => true,
                'city' => 'Manila',
                'country' => 'Philippines',
                'country_code' => 'PH',
            ]),
        ]);

        $user = User::factory()->create([
            'email' => 'location@example.test',
            'password' => Hash::make('correct-password'),
            'role' => 'participant',
        ]);

        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0',
            'X-Forwarded-For' => '8.8.8.8',
        ])->withServerVariables([
            'REMOTE_ADDR' => '10.0.0.5',
        ])->post(route('login.submit'), [
            'user' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('participant.dashboard'));

        $this->assertDatabaseHas('login_activities', [
            'user_id' => $user->id,
            'location_label' => 'Manila, Philippines',
        ]);

        Http::assertSent(function ($request): bool {
            return str_starts_with($request->url(), 'https://ipwho.is/8.8.8.8');
        });
    }

    public function test_login_activity_displays_utc_timestamps_in_philippine_time(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $timestamp = Carbon::create(2026, 11, 17, 23, 11, 0, 'UTC');

        $activity = LoginActivity::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'status' => LoginActivity::STATUS_SUCCESS,
        ]);
        $activity->forceFill([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])->saveQuietly();

        $this->actingAs($user)
            ->get(route('account.login_activity'))
            ->assertOk()
            ->assertSee('Nov 18, 2026')
            ->assertSee('7:11 AM PHT');
    }

    public function test_a_user_can_mark_their_suspicious_activity_as_recognized(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $activity = LoginActivity::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'status' => LoginActivity::STATUS_FAILED_PASSWORD,
            'is_suspicious' => true,
            'suspicious_reason' => 'Repeated failed password attempts',
        ]);

        $this->actingAs($user)
            ->post(route('account.login_activity.review', $activity), [
                'decision' => 'recognized',
            ])
            ->assertRedirect(route('account.security'))
            ->assertSessionHas('status', 'Activity marked as recognized. Your security settings were not changed.');

        $this->assertDatabaseHas('login_activities', [
            'id' => $activity->id,
            'review_status' => 'recognized',
            'reviewed_by' => $user->id,
        ]);
    }

    public function test_a_user_cannot_review_another_users_activity(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $other = User::factory()->create(['role' => 'participant']);
        $activity = LoginActivity::create([
            'user_id' => $other->id,
            'user_name' => $other->name,
            'user_email' => $other->email,
            'user_role' => $other->role,
            'status' => LoginActivity::STATUS_FAILED_MFA,
            'is_suspicious' => true,
        ]);

        $this->actingAs($user)
            ->post(route('account.login_activity.review', $activity), [
                'decision' => 'recognized',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('login_activities', [
            'id' => $activity->id,
            'review_status' => 'recognized',
        ]);
    }

    public function test_secure_account_review_removes_other_database_sessions(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->create([
            'role' => 'participant',
            'password' => Hash::make('correct-password'),
        ]);
        $activity = LoginActivity::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'status' => LoginActivity::STATUS_FAILED_PASSWORD,
            'is_suspicious' => true,
        ]);

        DB::table('sessions')->insert([
            'id' => 'other-session',
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($user)
            ->post(route('account.login_activity.review', $activity), [
                'decision' => 'secure',
                'current_password' => 'correct-password',
            ])
            ->assertRedirect(route('account.security'))
            ->assertSessionHas('status', 'Your account was secured. Other active sessions were signed out. Consider changing your password and verifying MFA.');

        $this->assertDatabaseMissing('sessions', ['id' => 'other-session']);
        $this->assertDatabaseHas('login_activities', [
            'id' => $activity->id,
            'review_status' => 'secured',
            'reviewed_by' => $user->id,
        ]);
    }

    public function test_personal_login_activity_defaults_to_ten_rows_and_orders_newest_first(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $baseTime = now()->subHour();

        for ($index = 0; $index < 12; $index++) {
            $activity = LoginActivity::create([
                'user_id' => $user->id,
                'user_name' => 'Login '.$index,
                'user_email' => $user->email,
                'user_role' => $user->role,
                'status' => LoginActivity::STATUS_SUCCESS,
            ]);
            $activity->forceFill([
                'created_at' => $baseTime->copy()->subMinutes($index),
                'updated_at' => $baseTime->copy()->subMinutes($index),
            ])->saveQuietly();
        }

        $response = $this->actingAs($user)->get(route('account.login_activity'));
        $paginator = $response->viewData('activities');

        $response->assertOk()
            ->assertSee('1&ndash;10 of 12', false)
            ->assertDontSee('Rows per page:')
            ->assertSee('aria-label="Previous page"', false)
            ->assertSee('aria-label="Next page"', false)
            ->assertSee('Go to page 2', false);

        $this->assertSame(10, $paginator->perPage());
        $this->assertCount(10, $paginator->items());
        $this->assertSame('Login 0', $paginator->first()->user_name);
        $this->assertSame('Login 9', $paginator->last()->user_name);
    }

    public function test_personal_login_activity_uses_the_standard_ten_row_page_size(): void
    {
        $user = User::factory()->create(['role' => 'participant']);

        $selected = $this->actingAs($user)->get(route('account.login_activity', ['per_page' => 25]));
        $this->assertSame(10, $selected->viewData('activities')->perPage());

        $invalid = $this->actingAs($user)->get(route('account.login_activity', ['per_page' => 15]));
        $this->assertSame(10, $invalid->viewData('activities')->perPage());
    }

    public function test_authorized_login_audit_uses_page_size_and_preserves_filters_in_pagination_links(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $staff = User::factory()->create(['role' => 'celp_secretary', 'name' => 'CELP Secretary']);

        for ($index = 0; $index < 12; $index++) {
            $activity = LoginActivity::create([
                'user_id' => $staff->id,
                'user_name' => $staff->name,
                'user_email' => $staff->email,
                'user_role' => $staff->role,
                'status' => LoginActivity::STATUS_SUCCESS,
            ]);
            $activity->forceFill([
                'created_at' => now()->subMinutes($index),
                'updated_at' => now()->subMinutes($index),
            ])->saveQuietly();
        }

        $response = $this->actingAs($head)->get(route('login-audit.index', [
            'q' => 'CELP Secretary',
            'role' => 'celp_secretary',
            'status' => LoginActivity::STATUS_SUCCESS,
            'per_page' => 10,
        ]));
        $paginator = $response->viewData('activities');

        $response->assertOk()
            ->assertSee('1&ndash;10 of 12', false)
            ->assertDontSee('Rows per page:');

        $this->assertSame(10, $paginator->perPage());
        $this->assertStringContainsString('q=CELP%20Secretary', $paginator->url(2));
        $this->assertStringContainsString('role=celp_secretary', $paginator->url(2));
        $this->assertStringContainsString('status=success', $paginator->url(2));
        $this->assertStringContainsString('per_page=10', $paginator->url(2));
    }

    public function test_login_activity_shows_the_empty_state_when_no_records_exist(): void
    {
        $user = User::factory()->create(['role' => 'participant']);

        $response = $this->actingAs($user)->get(route('account.login_activity'));

        $response->assertOk()
            ->assertSee('No login activity recorded yet')
            ->assertDontSee('0 of 0')
            ->assertDontSee('Rows per page:');
    }
}
