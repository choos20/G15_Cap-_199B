<?php

namespace Tests\Unit;

use App\Mail\PasswordResetOtp;
use Tests\TestCase;

class PasswordResetOtpMailTest extends TestCase
{
    public function test_password_reset_email_uses_projectlink_branding_and_bolds_the_receiver_name(): void
    {
        $html = (new PasswordResetOtp('020306', 'Ritchie Bob Bentillo Napiñas'))->render();

        $this->assertStringContainsString('Reset your password', $html);
        $this->assertStringContainsString('<strong style="color:#102b23; font-weight:800;">Ritchie Bob Bentillo Napiñas</strong>', $html);
        $this->assertStringContainsString('Expires in <strong>5 minutes</strong>', $html);
        $this->assertStringContainsString('CELP Office', $html);
        $this->assertStringContainsString('images/Logo_nobg.png', $html);
        $this->assertStringNotContainsString('The Laravel Team', $html);
    }
}
