<?php

namespace App\Services;

use App\Models\CalendarEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PersonalCalendarService
{
    public const TIMEZONE = 'Asia/Manila';

    public const MAX_IMPORT_ROWS = 500;

    public const IMPORT_HEADERS = ['Title', 'Category', 'Start date', 'Start time', 'End date', 'End time', 'All day', 'Location', 'Notes'];

    /** Convert local dates into UTC; all-day intervals end at the following midnight. */
    public function attributes(array $input): array
    {
        foreach (['title', 'category', 'start_date', 'end_date', 'start_time', 'end_time', 'location', 'notes'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = trim($input[$field]);
            }
        }
        $input['category'] = $input['category'] ?? 'personal';
        $input['end_date'] = ($input['end_date'] ?? '') !== '' ? $input['end_date'] : ($input['start_date'] ?? null);
        $allDay = $input['all_day'] ?? false;
        if (is_string($allDay)) {
            $allDay = match (strtolower(trim($allDay))) {
                'yes', 'true', '1' => true,
                'no', 'false', '0', '' => false,
                default => $allDay,
            };
        }
        $input['all_day'] = $allDay;
        $validated = Validator::make($input, [
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(array_keys(CalendarEntry::CATEGORIES))],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:2100-12-31'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before_or_equal:2100-12-31'],
            'all_day' => ['required', 'boolean'],
            'start_time' => [Rule::requiredIf(! filter_var($allDay, FILTER_VALIDATE_BOOLEAN)), 'nullable', 'date_format:H:i'],
            'end_time' => [Rule::requiredIf(! filter_var($allDay, FILTER_VALIDATE_BOOLEAN)), 'nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_complete' => ['sometimes', 'boolean'],
        ], [
            'start_date.date_format' => 'Use YYYY-MM-DD for the start date.',
            'end_date.date_format' => 'Use YYYY-MM-DD for the end date.',
            'start_time.date_format' => 'Use 24-hour HH:MM for the start time.',
            'end_time.date_format' => 'Use 24-hour HH:MM for the end time.',
        ])->validate();

        $allDay = (bool) $validated['all_day'];
        if ($validated['category'] === 'reminder' && $allDay) {
            throw ValidationException::withMessages(['all_day' => 'Timed reminders need a start time and cannot be all-day.']);
        }

        $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $validated['start_date'].' '.($allDay ? '00:00' : $validated['start_time']), self::TIMEZONE);
        $end = CarbonImmutable::createFromFormat('!Y-m-d H:i', $validated['end_date'].' '.($allDay ? '00:00' : $validated['end_time']), self::TIMEZONE);
        if ($allDay) {
            $end = $end->addDay();
        }
        if ($end->lte($start)) {
            throw ValidationException::withMessages(['end_time' => 'The end must be after the start of this schedule.']);
        }

        $attributes = [
            'title' => $validated['title'],
            'category' => $validated['category'],
            'starts_at' => $start->utc()->format('Y-m-d H:i:s'),
            'ends_at' => $end->utc()->format('Y-m-d H:i:s'),
            'all_day' => $allDay,
            'location' => ($validated['location'] ?? '') ?: null,
            'notes' => ($validated['notes'] ?? '') ?: null,
        ];
        $attributes['fingerprint'] = hash('sha256', json_encode([
            Str::lower(preg_replace('/\s+/u', ' ', $attributes['title'])), $attributes['category'],
            $attributes['starts_at'], $attributes['ends_at'], $allDay,
        ], JSON_THROW_ON_ERROR));

        return $attributes;
    }

    public function entry(CalendarEntry $entry): array
    {
        $start = $entry->starts_at->setTimezone(self::TIMEZONE);
        $end = $entry->ends_at->setTimezone(self::TIMEZONE);

        return [
            'id' => $entry->id, 'title' => $entry->title, 'category' => $entry->category,
            'category_label' => CalendarEntry::CATEGORIES[$entry->category],
            'start_date' => $start->format('Y-m-d'),
            'end_date' => ($entry->all_day ? $end->subDay() : $end)->format('Y-m-d'),
            'start_time' => $entry->all_day ? '' : $start->format('H:i'),
            'end_time' => $entry->all_day ? '' : $end->format('H:i'),
            'starts_at' => $entry->starts_at->toIso8601String(), 'ends_at' => $entry->ends_at->toIso8601String(),
            'all_day' => $entry->all_day, 'location' => $entry->location, 'notes' => $entry->notes,
            'is_complete' => $entry->completed_at !== null, 'version' => $entry->version,
        ];
    }
}
