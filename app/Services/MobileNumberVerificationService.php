<?php

namespace App\Services;

use App\Models\MobileNumberVerification;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

final class MobileNumberVerificationService
{
    public const OTP_LENGTH = 6;

    public const OTP_TTL_SECONDS = 300;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN_SECONDS = 30;

    private const REQUEST_LIMIT = 5;

    private const REQUEST_WINDOW_SECONDS = 3600;

    public function normalize(string $input): ?string
    {
        $value = preg_replace('/[\s().-]+/', '', trim($input));
        if (! is_string($value)) {
            return null;
        }

        return match (true) {
            preg_match('/^9\d{9}$/', $value) === 1 => '+63'.$value,
            preg_match('/^09\d{9}$/', $value) === 1 => '+63'.substr($value, 1),
            preg_match('/^\+639\d{9}$/', $value) === 1 => $value,
            default => null,
        };
    }

    public function formatDisplay(?string $number): string
    {
        $normalized = $number ? $this->normalize($number) : null;
        if (! $normalized) {
            return 'Not added';
        }

        return '+63 '.substr($normalized, 3, 3).' '.substr($normalized, 6, 3).' '.substr($normalized, 9, 4);
    }

    public function formatMasked(string $number): string
    {
        $normalized = $this->normalize($number) ?? $number;

        return '+63 '.substr($normalized, 3, 3).' ••• '.substr($normalized, -4);
    }

    /**
     * Issue a code for the authenticated user. The SMS sender is intentionally
     * isolated in sendCode() so a real provider can be plugged in later.
     *
     * @return array{mobile_number:string, masked_number:string, cooldown_seconds:int, expires_in:int}
     */
    public function request(User $user, string $input): array
    {
        $number = $this->normalize($input);
        if (! $number) {
            throw ValidationException::withMessages([
                'mobile_number' => 'Enter a valid Philippine mobile number starting with 9.',
            ]);
        }

        if (User::query()
            ->where('mobile_number', $number)
            ->whereKeyNot($user->getKey())
            ->exists()) {
            throw ValidationException::withMessages([
                'mobile_number' => 'This mobile number is already associated with another account.',
            ]);
        }

        $pending = MobileNumberVerification::query()->where('user_id', $user->getKey())->first();
        if ($pending?->resend_available_at?->isFuture()) {
            $seconds = max(1, now()->diffInSeconds($pending->resend_available_at, false));
            throw new TooManyRequestsHttpException(
                $seconds,
                "Please wait {$seconds} seconds before requesting another code."
            );
        }

        $rateKey = $this->requestRateKey($user);
        if (RateLimiter::tooManyAttempts($rateKey, self::REQUEST_LIMIT)) {
            $seconds = max(1, RateLimiter::availableIn($rateKey));
            throw new TooManyRequestsHttpException(
                $seconds,
                'Too many code requests. Please try again later.'
            );
        }

        RateLimiter::hit($rateKey, self::REQUEST_WINDOW_SECONDS);

        $code = str_pad((string) random_int(0, 999999), self::OTP_LENGTH, '0', STR_PAD_LEFT);
        $expiresAt = now()->addSeconds(self::OTP_TTL_SECONDS);
        $cooldownUntil = now()->addSeconds(self::RESEND_COOLDOWN_SECONDS);

        MobileNumberVerification::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'mobile_number' => $number,
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => $expiresAt,
                'resend_available_at' => $cooldownUntil,
            ]
        );

        try {
            $this->sendCode($user, $number, $code);
        } catch (\Throwable $exception) {
            MobileNumberVerification::query()->where('user_id', $user->getKey())->delete();
            RateLimiter::clear($rateKey);
            throw $exception;
        }

        return [
            'mobile_number' => $number,
            'masked_number' => $this->formatMasked($number),
            'cooldown_seconds' => self::RESEND_COOLDOWN_SECONDS,
            'expires_in' => self::OTP_TTL_SECONDS,
        ];
    }

    /**
     * Verify a code and update the user's number only after Hash::check passes.
     *
     * @return array{mobile_number:string, display_number:string}
     */
    public function verify(User $user, string $code): array
    {
        if (! preg_match('/^\d{6}$/', trim($code))) {
            throw ValidationException::withMessages(['otp' => 'Enter the six-digit verification code.']);
        }

        $verification = MobileNumberVerification::query()->where('user_id', $user->getKey())->first();
        if (! $verification) {
            throw ValidationException::withMessages(['otp' => 'This verification session has expired. Request a new code.']);
        }

        if ($verification->expires_at->isPast()) {
            $verification->delete();
            throw ValidationException::withMessages(['otp' => 'This code has expired. Request a new code.']);
        }

        if (! Hash::check(trim($code), $verification->code_hash)) {
            $verification->increment('attempts');
            $attempts = (int) $verification->fresh()->attempts;
            if ($attempts >= self::MAX_ATTEMPTS) {
                $verification->delete();
                throw new TooManyRequestsHttpException(0, 'Too many incorrect codes. Request a new code.');
            }

            $remaining = self::MAX_ATTEMPTS - $attempts;
            throw ValidationException::withMessages([
                'otp' => "That code is incorrect. {$remaining} attempt".($remaining === 1 ? '' : 's').' remaining.',
            ]);
        }

        if (User::query()
            ->where('mobile_number', $verification->mobile_number)
            ->whereKeyNot($user->getKey())
            ->exists()) {
            $verification->delete();
            throw ValidationException::withMessages([
                'mobile_number' => 'This mobile number is already associated with another account.',
            ]);
        }

        DB::transaction(function () use ($user, $verification): void {
            $user->forceFill([
                'mobile_number' => $verification->mobile_number,
                'mobile_number_verified_at' => now(),
            ])->save();
            $verification->delete();
        });

        RateLimiter::clear($this->requestRateKey($user));

        return [
            'mobile_number' => $user->mobile_number,
            'display_number' => $this->formatDisplay($user->mobile_number),
        ];
    }

    private function requestRateKey(User $user): string
    {
        return 'account:mobile-number:request:'.$user->getKey();
    }

    /**
     * Send through PhilSMS when configured. In local/testing without a
     * provider, log the code so the flow can be exercised safely.
     */
    private function sendCode(User $user, string $number, string $code): void
    {
        $rawToken = trim((string) config('services.philsms.token'));
        $token = trim((string) preg_replace('/^Bearer\s+/i', '', $rawToken));
        $enabled = (bool) config('services.philsms.enabled', false);

        if ((! $enabled || $token === '') && app()->environment(['local', 'testing'])) {
            Log::debug('Development mobile number OTP (SMS provider placeholder)', [
                'user_id' => $user->getKey(),
                'mobile_number' => $number,
                'code' => $code,
            ]);

            return;
        }

        if (! $enabled || $token === '') {
            Log::error('PhilSMS mobile number OTP provider is not configured.', [
                'user_id' => $user->getKey(),
            ]);
            throw new \RuntimeException('SMS verification is not configured yet. Please try again later.');
        }

        $senderId = trim((string) config('services.philsms.sender_id', 'PhilSMS'));
        if ($senderId === '') {
            $senderId = 'PhilSMS';
        }
        $url = trim((string) config('services.philsms.url', 'https://app.philsms.com/api/v3/sms/send'));
        // PhilSMS API v3 expects digits with country code and no leading "+" (e.g. 639171234567).
        $recipient = ltrim($number, '+');
        $message = 'ProjectLink verification code: '.$code.'. It expires in 5 minutes.';

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('services.philsms.timeout', 10))
                ->post($url, [
                    'recipient' => $recipient,
                    'sender_id' => $senderId,
                    'type' => 'plain',
                    'message' => $message,
                ]);
        } catch (ConnectionException $exception) {
            $context = [
                'user_id' => $user->getKey(),
                'url' => $url,
                'exception' => $exception->getMessage(),
            ];
            Log::error('PhilSMS mobile number OTP request failed to connect.', $context);
            try {
                Log::channel('stderr')->error('PhilSMS mobile number OTP request failed to connect.', $context);
            } catch (\Throwable) {
                // Keep OTP failure handling intact even if stderr isn't writable.
            }
            throw new \RuntimeException('We could not reach the SMS provider. Please try again.', 0, $exception);
        }

        if (! $response->successful() || $response->json('status') === 'error') {
            $httpStatus = $response->status();
            $rawProviderMessage = trim((string) ($response->json('message') ?? ''));
            $safeProviderMessage = $rawProviderMessage !== ''
                ? mb_substr(trim(str_replace($token, '[redacted]', $rawProviderMessage)), 0, 180)
                : '';

            $context = [
                'user_id' => $user->getKey(),
                'http_status' => $httpStatus,
                'url' => $url,
                'sender_id' => $senderId,
                'recipient_prefix' => substr($recipient, 0, 5).'***',
                'provider_status' => $response->json('status'),
                'provider_message' => $safeProviderMessage,
                'provider_body' => mb_substr(str_replace($token, '[redacted]', $response->body()), 0, 500),
            ];

            Log::error('PhilSMS rejected the mobile number OTP request.', $context);
            try {
                Log::channel('stderr')->error('PhilSMS rejected the mobile number OTP request.', $context);
            } catch (\Throwable) {
                // Keep OTP failure handling intact even if stderr isn't writable.
            }

            $userMessage = match (true) {
                in_array($httpStatus, [401, 403], true) => 'SMS verification could not authenticate with the SMS provider. Please contact an administrator.',
                $safeProviderMessage !== '' && (stripos($safeProviderMessage, 'sender') !== false || stripos($safeProviderMessage, 'originator') !== false) => 'SMS sender ID is not authorized by the SMS provider ('.$safeProviderMessage.').',
                $safeProviderMessage !== '' && (stripos($safeProviderMessage, 'balance') !== false || stripos($safeProviderMessage, 'unit') !== false || stripos($safeProviderMessage, 'credit') !== false) => 'SMS credits are unavailable right now. Please contact an administrator.',
                $safeProviderMessage !== '' => "SMS provider rejected the request (HTTP {$httpStatus}): {$safeProviderMessage}",
                default => "The SMS provider could not send the verification code (HTTP {$httpStatus}). Please try again.",
            };

            throw new \RuntimeException($userMessage);
        }
    }
}
