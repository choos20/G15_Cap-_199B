<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MobileNumberChangeOtp extends Mailable
{
    use Queueable, SerializesModels;

    public string $otp;

    public string $name;

    public string $maskedMobile;

    public int $expiresInMinutes;

    public function __construct(string $otp, string $name, string $maskedMobile, int $expiresInMinutes = 5)
    {
        $this->otp = $otp;
        $this->name = $name;
        $this->maskedMobile = $maskedMobile;
        $this->expiresInMinutes = $expiresInMinutes;
    }

    public function build()
    {
        return $this->subject('ProjectLink Contact Number Verification OTP')
            ->view('emails.mobile_number_change_otp');
    }
}
