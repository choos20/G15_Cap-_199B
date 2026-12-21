<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SupportTicketUpdated extends Notification
{
    use Queueable;

    public SupportTicket $ticket;
    public string $title;
    public string $body;
    public string $url;
    public ?int $actorId;
    public ?string $actorRole;

    public function __construct(
        SupportTicket $ticket,
        string $title,
        string $body,
        string $url,
        ?User $actor = null
    ) {
        $this->ticket = $ticket;
        $this->title = $title;
        $this->body = $body;
        $this->url = $url;
        $this->actorId = $actor?->getKey();
        $this->actorRole = $actor?->role;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[' . $this->ticket->ticket_number . '] ' . $this->title)
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line($this->body)
            ->line('Ticket Reference: ' . $this->ticket->ticket_number)
            ->line('Status: ' . $this->ticket->statusLabel())
            ->action('View Support Ticket', $this->url)
            ->line('This is an automated message from ProjectLink Help & Support.');
    }

    public function toArray($notifiable): array
    {
        $notificationPath = parse_url($this->url, PHP_URL_PATH);
        $notificationQuery = parse_url($this->url, PHP_URL_QUERY);
        $notificationFragment = parse_url($this->url, PHP_URL_FRAGMENT);

        $storedUrl = is_string($notificationPath) && str_starts_with($notificationPath, '/')
            && ! str_starts_with($notificationPath, '//')
            ? $notificationPath
            : '/support';

        if ($storedUrl !== '/support' && is_string($notificationQuery) && $notificationQuery !== '') {
            $storedUrl .= '?' . $notificationQuery;
        }
        if ($storedUrl !== '/support' && is_string($notificationFragment) && $notificationFragment !== '') {
            $storedUrl .= '#' . $notificationFragment;
        }

        return array_filter([
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->ticket_number,
            'actor_id' => $this->actorId,
            'actor_type' => $this->actorId ? 'user' : null,
            'actor_role' => $this->actorRole,
            'category' => 'support_tickets',
            'title' => $this->title,
            'body' => $this->body,
            'url' => $storedUrl,
        ], static fn ($value) => $value !== null);
    }
}
