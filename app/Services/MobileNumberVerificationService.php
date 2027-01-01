<?php

namespace App\Services;

use App\Mail\MobileNumberChangedNotice;
use App\Mail\MobileNumberChangeOtp;
use App\Models\AuditLog;
use App\Models\MobileNumberVerification;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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

    public function channel(): string
    {
        return strtolower(trim((string) config('services.mobile_verification.channel', 'email'))) === 'sms'
            ? 'sms'
            : 'email';
    }

    public function formatMaskedEmail(string $email): string
    {
        $parts = explode('@', trim($email), 2);
        if (count($parts) !== 2) {
            return $email;
        }
        [$local, $domain] = $parts;
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'•••@'.$domain;
    }

    /**
     * Issue a contact-number change OTP for the authenticated user.
     * Uses email OTP by default (or PhilSMS when services.mobile_verification.channel === 'sms').
     * Stored in mobile_number_verifications so it stays completely separate from password reset OTPs.
     *
     * @return array{mobile_number:string, masked_number:string, masked_destination:string, channel:string, cooldown_seconds:int, expires_in:int}
     */
    public function request(User $user, string $input, string $currentPassword): array
    {
        if (trim($currentPassword) === '' || ! Hash::check($currentPassword, (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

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

        $channel = $this->channel();

        try {
            $this->sendCode($user, $number, $code, $channel);
        } catch (\Throwable $exception) {
            MobileNumberVerification::query()->where('user_id', $user->getKey())->delete();
            RateLimiter::clear($rateKey);
            throw $exception;
        }

        $maskedNumber = $this->formatMasked($number);

        return [
            'mobile_number' => $number,
            'masked_number' => $maskedNumber,
            'masked_destination' => $channel === 'email' ? $this->formatMaskedEmail((string) $user->email) : $maskedNumber,
            'channel' => $channel,
            'cooldown_seconds' => self::RESEND_COOLDOWN_SECONDS,
            'expires_in' => self::OTP_TTL_SECONDS,
        ];
    }

    /**
     * Verify a code and update the user's number only after Hash::check passes.
     *
     * @return array{mobile_number:string, display_number:string, verified:bool, channel:string}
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

        $channel = $this->channel();
        $isSmsVerified = $channel === 'sms';
        $previousMobile = $user->mobile_number;

        DB::transaction(function () use ($user, $verification, $isSmsVerified): void {
            $user->forceFill([
                'mobile_number' => $verification->mobile_number,
                'mobile_number_verified_at' => $isSmsVerified ? now() : null,
            ])->save();
            $verification->delete();
        });

        RateLimiter::clear($this->requestRateKey($user));

        $maskedNew = $this->formatMasked((string) $user->mobile_number);
        $maskedPrevious = $previousMobile ? $this->formatMasked($previousMobile) : null;

        AuditLog::record(
            'account.mobile_number_updated',
            'Updated contact number via '.($isSmsVerified ? 'SMS OTP' : 'email OTP').' ('.($isSmsVerified ? 'verified' : 'unverified').').',
            $user,
            [
                'channel' => $channel,
                'verified' => $isSmsVerified,
                'previous_mobile_masked' => $maskedPrevious,
                'new_mobile_masked' => $maskedNew,
            ]
        );

        if (filled($user->email)) {
            try {
                Mail::to($user->email)->send(new MobileNumberChangedNotice(
                    $user->name,
                    $maskedNew,
                    $isSmsVerified
                ));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return [
            'mobile_number' => $user->mobile_number,
            'display_number' => $this->formatDisplay($user->mobile_number),
            'verified' => $isSmsVerified,
            'channel' => $channel,
        ];
    }

    private function requestRateKey(User $user): string
    {
        return 'account:mobile-number:request:'.$user->getKey();
    }

    private function sendCode(User $user, string $number, string $code, string $channel): void
    {
        if ($channel === 'sms') {
            $this->sendSmsCode($user, $number, $code);

            return;
        }

        $this->sendEmailCode($user, $number, $code);
    }

    private function sendEmailCode(User $user, string $number, string $code): void
    {
        if (! filled($user->email)) {
            throw new \RuntimeException('Your account does not have a registered email address for verification.');
        }

        try {
            Mail::to($user->email)->send(new MobileNumberChangeOtp(
                $code,
                $user->name,
                $this->formatMasked($number),
                (int) round(self::OTP_TTL_SECONDS / 60)
            ));
        } catch (\Throwable $exception) {
            Log::error('Contact number email OTP delivery failed.', [
                'user_id' => $user->getKey(),
                'exception' => $exception->getMessage(),
            ]);
            throw new \RuntimeException('We could not send the verification email right now. Please try again.', 0, $exception);
        }
    }

    /**
     * Send through PhilSMS when configured. In local/testing without a
     * provider, log the code so the flow can be exercised safely.
     */
    private function sendSmsCode(User $user, string $number, string $code): void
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
