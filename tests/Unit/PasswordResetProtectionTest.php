<?php

namespace Tests\Unit;

use App\Services\PasswordResetProtection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PasswordResetProtectionTest extends TestCase
{
    public function test_failed_otp_cycles_escalate_progressively(): void
    {
        $protection = app(PasswordResetProtection::class);
        $request = Request::create('/password/forgot', 'GET', [], [], [], ['REMOTE_ADDR' => '192.0.2.10']);
        $key = $protection->key('student@example.com', $request);

        $this->assertSame(0, $protection->recordFailure($key));
        $this->assertSame(0, $protection->recordFailure($key));
        $this->assertSame(300, $protection->recordFailure($key));

        foreach ([900, 3600, 86400] as $expected) {
            Cache::forget($key.':locked-until');
            $this->assertSame(0, $protection->recordFailure($key));
            $this->assertSame(0, $protection->recordFailure($key));
            $this->assertSame($expected, $protection->recordFailure($key));
        }

        $protection->clear($key);
    }

    public function test_otp_issue_has_a_sixty_second_resend_cooldown(): void
    {
        $protection = app(PasswordResetProtection::class);
        $request = Request::create('/password/forgot', 'GET', [], [], [], ['REMOTE_ADDR' => '192.0.2.11']);
        $key = $protection->key('student@example.com', $request);

        $protection->markIssued($key);

        $this->assertGreaterThan(0, $protection->resendRemaining($key));
        $this->assertSame(0, $protection->lockoutRemaining($key));

        $protection->clear($key);
        $this->assertSame(0, $protection->resendRemaining($key));
    }
}
