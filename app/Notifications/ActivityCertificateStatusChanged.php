<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ActivityCertificateStatusChanged extends Notification
{
    public function __construct(
        private readonly string $title,
        private readonly string $body,
        private readonly string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'activity_certificate',
            'category' => 'certificate_updates',
            'title' => $this->title,
            'body' => $this->body,
            'url' => parse_url($this->url, PHP_URL_PATH) ?: '/',
        ];
    }
}
