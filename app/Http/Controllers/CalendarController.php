<?php

namespace App\Http\Controllers;

use App\Models\CalendarEntry;
use App\Services\PersonalCalendarService;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CalendarController extends Controller
{
    public function __construct(private readonly PersonalCalendarService $calendar) {}

    public function index()
    {
        $theme = DB::table('calendar_theme_preferences')->where('user_id', request()->user()->id)->first();
        return view('calendar.index', ['today' => CarbonImmutable::now(PersonalCalendarService::TIMEZONE)->format('Y-m-d'), 'themePreference' => $theme]);
    }

    public function entries(Request $request)
    {
        $dates = $request->validate([
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:1899-12-01'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:2101-02-01'],
        ]);
        $start = CarbonImmutable::parse($dates['from'], PersonalCalendarService::TIMEZONE)->startOfDay();
        $end = CarbonImmutable::parse($dates['to'], PersonalCalendarService::TIMEZONE)->addDay()->startOfDay();
        abort_if($start->diffInDays($end) > 93, 422, 'Choose a date range of 93 days or fewer.');
        $entries = CalendarEntry::where('user_id', $request->user()->id)
            ->where('starts_at', '<', $end->utc())->where('ends_at', '>', $start->utc())
            ->orderBy('starts_at')->orderBy('id')->limit(2001)->get();

        return response()->json([
            'entries' => $entries->take(2000)->map(fn ($entry) => $this->calendar->entry($entry))->values(),
            'truncated' => $entries->count() > 2000,
        ]);
    }

    public function summary(Request $request)
    {
        $now = CarbonImmutable::now(PersonalCalendarService::TIMEZONE);
        $query = CalendarEntry::where('user_id', $request->user()->id)->whereNull('completed_at');
        $todayCount = (clone $query)->where('starts_at', '<', $now->addDay()->startOfDay()->utc())
            ->where('ends_at', '>', $now->startOfDay()->utc())->count();
        $entries = $query->where('ends_at', '>', $now->utc())->where('starts_at', '<', $now->addDays(90)->utc())
            ->orderBy('starts_at')->orderBy('id')->limit(6)->get();

        return response()->json([
            'today' => $now->format('Y-m-d'), 'today_count' => $todayCount,
            'entries' => $entries->map(fn ($entry) => $this->calendar->entry($entry))->values(),
        ]);
    }

    public function store(Request $request)
    {
        $attributes = $this->calendar->attributes($request->all());
        $entry = CalendarEntry::firstOrCreate([
            'user_id' => $request->user()->id, 'fingerprint' => $attributes['fingerprint'],
        ], [...$attributes, 'completed_at' => $request->boolean('is_complete') ? now() : null]);
        if (! $entry->wasRecentlyCreated) {
            throw ValidationException::withMessages(['title' => 'This schedule is already in your calendar.']);
        }

        return response()->json(['entry' => $this->calendar->entry($entry)], 201);
    }

    public function update(Request $request, int $entry)
    {
        $this->owned($request, $entry);
        $version = $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];
        $attributes = $this->calendar->attributes($request->all());
        try {
            $updated = DB::transaction(function () use ($request, $entry, $version, $attributes) {
                $record = $this->owned($request, $entry, true);
                abort_unless($record->version === (int) $version, 409, 'This schedule changed on another device. Refresh your calendar and try again.');
                $reminderChanged = $record->category !== $attributes['category']
                    || $record->starts_at->utc()->format('Y-m-d H:i:s') !== $attributes['starts_at'];
                $record->fill($attributes);
                if ($reminderChanged) {
                    $record->reminder_sent_at = null;
                }
                if ($request->has('is_complete')) {
                    $record->completed_at = $request->boolean('is_complete') ? ($record->completed_at ?? now()) : null;
                }
                $record->version++;
                $record->save();

                return $record;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['title' => 'This schedule is already in your calendar.']);
        }

        return response()->json(['entry' => $this->calendar->entry($updated)]);
    }

    public function destroy(Request $request, int $entry)
    {
        $this->owned($request, $entry);
        $version = $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];
        DB::transaction(function () use ($request, $entry, $version): void {
            $record = $this->owned($request, $entry, true);
            abort_unless($record->version === (int) $version, 409, 'This schedule changed on another device. Refresh your calendar and try again.');
            $record->delete();
        });

        return response()->noContent();
    }

    private function owned(Request $request, int $id, bool $lock = false): CalendarEntry
    {
        return CalendarEntry::where('user_id', $request->user()->id)->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
    }
}
