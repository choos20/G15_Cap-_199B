<?php

namespace App\Notifications;

use App\Models\NarrativeReport;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NarrativeReportStatusChanged extends Notification
{
    use Queueable;

    public function __construct(
        public NarrativeReport $report,
        public string $title,
        public string $body,
        public string $url,
        public ?User $actor = null,
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->body)
            ->action('Open narrative reports', $this->url)
            ->line('This is an automated message from ProjectLink.');
    }

    public function toArray($notifiable): array
    {
        $path = parse_url($this->url, PHP_URL_PATH);
        $query = parse_url($this->url, PHP_URL_QUERY);
        $storedUrl = is_string($path) && str_starts_with($path, '/') && ! str_starts_with($path, '//') ? $path : '/';
        if ($storedUrl !== '/' && is_string($query) && $query !== '') {
            $storedUrl .= '?'.$query;
        }

        return array_filter([
            'narrative_report_id' => $this->report->id,
            'announcement_id' => $this->report->announcement_id,
            'actor_id' => $this->actor?->id,
            'actor_role' => $this->actor?->role,
            'category' => 'narrative_report_updates',
            'title' => $this->title,
            'body' => $this->body,
            'url' => $storedUrl,
        ], static fn ($value) => $value !== null);
    }
}
