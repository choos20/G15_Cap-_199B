<?php

namespace App\Notifications;

use App\Models\CalendarEntry;
use App\Services\PersonalCalendarService;
use Illuminate\Notifications\Notification;

class CalendarReminder extends Notification
{
    public function __construct(private readonly CalendarEntry $entry) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $startsAt = $this->entry->starts_at->setTimezone(PersonalCalendarService::TIMEZONE);

        return [
            'type' => 'calendar_reminder',
            'category' => 'calendar_reminder',
            'title' => 'Your reminder is starting',
            'body' => $this->entry->title.' · '.$startsAt->format('g:i A').' PHT',
            'url' => '/calendar?date='.$startsAt->format('Y-m-d').'&entry='.$this->entry->id,
            'calendar_entry_id' => $this->entry->id,
        ];
    }
}
