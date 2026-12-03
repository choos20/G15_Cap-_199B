<?php

namespace App\Console\Commands;

use App\Models\CalendarEntry;
use App\Notifications\CalendarReminder;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendCalendarReminders extends Command
{
    protected $signature = 'calendar:send-reminders';

    protected $description = 'Send due personal calendar reminders to the notification bell';

    public function handle(): int
    {
        $now = CarbonImmutable::now('UTC');
        $sent = 0;

        CalendarEntry::query()
            ->where('category', 'reminder')
            ->where('all_day', false)
            ->whereNull('completed_at')
            ->whereNull('reminder_sent_at')
            ->where('starts_at', '<=', $now)
            ->orderBy('id')
            ->chunkById(100, function ($entries) use ($now, &$sent): void {
                foreach ($entries as $entry) {
                    $wasSent = DB::transaction(function () use ($entry, $now): bool {
                        $record = CalendarEntry::query()->lockForUpdate()->find($entry->id);

                        if (! $record
                            || $record->category !== 'reminder'
                            || $record->all_day
                            || $record->completed_at !== null
                            || $record->reminder_sent_at !== null
                            || $record->starts_at->isAfter($now)) {
                            return false;
                        }

                        $record->user()->firstOrFail()->notify(new CalendarReminder($record));
                        $record->reminder_sent_at = $now;
                        $record->save();

                        return true;
                    });

                    if ($wasSent) {
                        $sent++;
                    }
                }
            });

        $this->info("Sent {$sent} calendar reminder(s).");

        return self::SUCCESS;
    }
}
