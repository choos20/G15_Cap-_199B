<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MobileNumberChangedNotice extends Mailable
{
    use Queueable, SerializesModels;

    public string $name;

    public string $maskedMobile;

    public bool $isVerified;

    public string $changedAt;

    public function __construct(string $name, string $maskedMobile, bool $isVerified = false, ?string $changedAt = null)
    {
        $this->name = $name;
        $this->maskedMobile = $maskedMobile;
        $this->isVerified = $isVerified;
        $this->changedAt = $changedAt ?? now()->format('F j, Y g:i A');
    }

    public function build()
    {
        return $this->subject('ProjectLink Contact Number Updated')
            ->view('emails.mobile_number_changed_notice');
    }
}
