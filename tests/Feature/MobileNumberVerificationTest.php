<?php

namespace Tests\Feature;

use App\Models\MobileNumberVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileNumberVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_normalizes_a_number_and_stores_only_a_hash(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->postJson(route('account.mobile-number.request'), ['mobile_number' => '09 171 234 567'])
            ->assertOk()
            ->assertJsonPath('mobile_number', '+639171234567')
            ->assertJsonPath('masked_number', '+63 917 ••• 4567');

        $verification = MobileNumberVerification::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame('+639171234567', $verification->mobile_number);
        $this->assertNotSame('123456', $verification->code_hash);
        $this->assertStringStartsWith('$2y$', $verification->code_hash);
        $this->assertFalse(Schema::hasColumn('mobile_number_verifications', 'code'));
        $this->assertNull($user->fresh()->mobile_number);
    }

    public function test_configured_philsms_gateway_receives_the_otp_request(): void
    {
        config()->set('services.philsms.enabled', true);
        config()->set('services.philsms.token', 'test-token');
        config()->set('services.philsms.sender_id', 'ProjectLink');
        config()->set('services.philsms.url', 'https://app.philsms.com/api/v3/sms/send');
        Http::fake([
            'https://app.philsms.com/api/v3/sms/send' => Http::response([
                'status' => 'success',
                'data' => ['uid' => 'test-message'],
            ], 200),
        ]);
        $user = $this->createUser();

        $this->actingAs($user)
            ->postJson(route('account.mobile-number.request'), ['mobile_number' => '9171234567'])
            ->assertOk();

        Http::assertSent(function ($request): bool {
            $payload = $request->data();

            return $request->url() === 'https://app.philsms.com/api/v3/sms/send'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $payload['recipient'] === '+639171234567'
                && $payload['sender_id'] === 'ProjectLink'
                && $payload['type'] === 'plain'
                && str_contains($payload['message'], 'ProjectLink verification code:');
        });
    }

    public function test_successful_verification_updates_the_number_and_marks_it_verified(): void
    {
        $user = $this->createUser();
        MobileNumberVerification::create([
            'user_id' => $user->id,
            'mobile_number' => '+639171234567',
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'resend_available_at' => now()->addSeconds(30),
        ]);

        $this->actingAs($user)
            ->postJson(route('account.mobile-number.verify'), ['otp' => '123456'])
            ->assertOk()
            ->assertJsonPath('message', 'Mobile number updated and verified.')
            ->assertJsonPath('display_number', '+63 917 123 4567');

        $saved = $user->fresh();
        $this->assertSame('+639171234567', $saved->mobile_number);
        $this->assertNotNull($saved->mobile_number_verified_at);
        $this->assertDatabaseMissing('mobile_number_verifications', ['user_id' => $user->id]);
    }

    public function test_five_wrong_codes_remove_the_pending_verification_without_updating_the_user(): void
    {
        $user = $this->createUser();
        MobileNumberVerification::create([
            'user_id' => $user->id,
            'mobile_number' => '+639171234567',
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'resend_available_at' => now()->addSeconds(30),
        ]);

        foreach (range(1, 4) as $attempt) {
            $this->actingAs($user)
                ->postJson(route('account.mobile-number.verify'), ['otp' => '000000'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('otp');
        }

        $this->actingAs($user)
            ->postJson(route('account.mobile-number.verify'), ['otp' => '000000'])
            ->assertStatus(429);

        $this->assertDatabaseMissing('mobile_number_verifications', ['user_id' => $user->id]);
        $this->assertNull($user->fresh()->mobile_number);
    }

    public function test_a_number_already_owned_by_another_account_is_rejected(): void
    {
        $owner = $this->createUser(['mobile_number' => '+639171234567']);
        $user = $this->createUser();

        $this->actingAs($user)
            ->postJson(route('account.mobile-number.request'), ['mobile_number' => '9171234567'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mobile_number');

        $this->assertDatabaseMissing('mobile_number_verifications', ['user_id' => $user->id]);
        $this->assertSame('+639171234567', $owner->fresh()->mobile_number);
    }

    public function test_expired_code_does_not_update_the_number(): void
    {
        $user = $this->createUser();
        MobileNumberVerification::create([
            'user_id' => $user->id,
            'mobile_number' => '+639171234567',
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->subSecond(),
            'resend_available_at' => now()->subSecond(),
        ]);

        $this->actingAs($user)
            ->postJson(route('account.mobile-number.verify'), ['otp' => '123456'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('otp');

        $this->assertNull($user->fresh()->mobile_number);
        $this->assertDatabaseMissing('mobile_number_verifications', ['user_id' => $user->id]);
    }

    public function test_resend_cooldown_rejects_a_second_code_request(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->postJson(route('account.mobile-number.request'), ['mobile_number' => '9171234567'])
            ->assertOk();

        $response = $this->actingAs($user)
            ->postJson(route('account.mobile-number.request'), ['mobile_number' => '9171234567'])
            ->assertStatus(429);

        $this->assertGreaterThanOrEqual(1, $response->json('retry_after'));
        $this->assertLessThanOrEqual(30, $response->json('retry_after'));
    }

    private function createUser(array $attributes = []): User
    {
        return User::factory()->create([
            'username' => 'mobile-'.Str::lower(Str::random(12)),
            ...$attributes,
        ]);
    }
}
