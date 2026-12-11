<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PasswordResetProtection
{
    private const FAILURE_WINDOW = 86400;
    private const STRIKE_WINDOW = 604800;
    private const RESEND_COOLDOWN = 60;

    /** @var array<int, int> */
    private const LOCKOUT_STAGES = [300, 900, 3600, 86400];

    public function key(string $email, Request $request): string
    {
        $identity = Str::transliterate(Str::lower(trim($email)));

        return 'auth-protection:password-reset:'.hash('sha256', $identity.'|'.$request->ip());
    }

    public function lockoutRemaining(string $key): int
    {
        return max(0, (int) Cache::get($key.':locked-until', 0) - now()->timestamp);
    }

    public function resendRemaining(string $key): int
    {
        return max(0, (int) Cache::get($key.':resend-until', 0) - now()->timestamp);
    }

    public function markIssued(string $key): void
    {
        Cache::put($key.':resend-until', now()->timestamp + self::RESEND_COOLDOWN, self::RESEND_COOLDOWN);
    }

    /**
     * Count one incorrect code and start the next progressive lockout after
     * every three failures, including failures carried across new OTPs.
     */
    public function recordFailure(string $key): int
    {
        if ($this->lockoutRemaining($key) > 0) {
            return $this->lockoutRemaining($key);
        }

        $failures = RateLimiter::hit($key.':failures', self::FAILURE_WINDOW);
        if ($failures % 3 !== 0) {
            return 0;
        }

        // Cache::add prevents concurrent requests from escalating the same
        // failure boundary more than once.
        if (! Cache::add($key.':lockout-starting', true, 10)) {
            return max(1, $this->lockoutRemaining($key));
        }

        $strike = RateLimiter::hit($key.':strikes', self::STRIKE_WINDOW);
        $seconds = self::LOCKOUT_STAGES[min($strike - 1, count(self::LOCKOUT_STAGES) - 1)];
        Cache::put($key.':locked-until', now()->timestamp + $seconds, $seconds);
        RateLimiter::clear($key.':failures');
        Cache::forget($key.':lockout-starting');

        return $seconds;
    }

    public function clear(string $key): void
    {
        RateLimiter::clear($key.':failures');
        RateLimiter::clear($key.':strikes');
        Cache::forget($key.':locked-until');
        Cache::forget($key.':resend-until');
        Cache::forget($key.':lockout-starting');
    }

    public static function cooldownMessage(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return 'Too many incorrect codes. Request a new OTP in '.$minutes.' minute'.($minutes === 1 ? '' : 's').'.';
    }
}
