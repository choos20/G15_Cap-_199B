<?php

namespace App\Http\Controllers;

use App\Models\CalendarEntry;
use App\Models\CalendarImport;
use App\Services\PersonalCalendarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CalendarImportController extends Controller
{
    public function __construct(private readonly PersonalCalendarService $calendar) {}

    public function index()
    {
        return view('calendar.import');
    }

    public function template()
    {
        return response()->streamDownload(function (): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, PersonalCalendarService::IMPORT_HEADERS);
            fputcsv($stream, ['Planning meeting', 'meeting', now(PersonalCalendarService::TIMEZONE)->format('Y-m-d'), '09:00', '', '10:00', 'no', 'Meeting room', 'Replace this example with your own schedule.']);
            fclose($stream);
        }, 'projectlink-schedule-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function preview(Request $request)
    {
        $validated = $request->validate([
            'source_name' => ['required', 'string', 'max:255'],
            'rows' => ['required', 'array', 'min:1', 'max:'.PersonalCalendarService::MAX_IMPORT_ROWS],
            'rows.*' => ['required', 'array:title,category,start_date,start_time,end_date,end_time,all_day,location,notes,row_number'],
            'rows.*.row_number' => ['sometimes', 'integer', 'min:2', 'max:501'],
        ]);
        $rows = [];
        $fingerprints = [];
        foreach ($validated['rows'] as $index => $input) {
            $row = ['row' => $input['row_number'] ?? $index + 2, 'title' => is_string($input['title'] ?? null) ? Str::limit($input['title'], 120) : 'Untitled row'];
            try {
                $attributes = $this->calendar->attributes($input);
                $duplicate = isset($fingerprints[$attributes['fingerprint']]);
                $fingerprints[$attributes['fingerprint']] = true;
                $row += ['status' => $duplicate ? 'duplicate' : 'ready', 'messages' => $duplicate ? ['Repeated in this file.'] : [], 'attributes' => $attributes];
            } catch (ValidationException $error) {
                $row += ['status' => 'invalid', 'messages' => collect($error->errors())->flatten()->all()];
            }
            $rows[] = $row;
        }
        $existing = CalendarEntry::where('user_id', $request->user()->id)->whereIn('fingerprint', array_keys($fingerprints))
            ->pluck('fingerprint')->flip();
        foreach ($rows as &$row) {
            if ($row['status'] === 'ready' && $existing->has($row['attributes']['fingerprint'])) {
                $row['status'] = 'duplicate';
                $row['messages'] = ['Already in your calendar.'];
            }
        }
        unset($row);

        CalendarImport::where('user_id', $request->user()->id)->where('expires_at', '<', now())->delete();
        $import = CalendarImport::create([
            'id' => (string) Str::uuid(), 'user_id' => $request->user()->id,
            'source_name' => $validated['source_name'], 'rows' => $rows, 'expires_at' => now()->addMinutes(30),
        ]);

        return response()->json([
            'id' => $import->id, 'expires_at' => $import->expires_at->toIso8601String(),
            'rows' => collect($rows)->map(function ($row) {
                $entry = isset($row['attributes']) ? new CalendarEntry($row['attributes']) : null;

                return [
                    'row' => $row['row'], 'title' => $row['title'], 'status' => $row['status'], 'messages' => $row['messages'],
                    'schedule' => $entry ? $this->calendar->entry($entry) : null,
                ];
            }),
            'counts' => collect($rows)->countBy('status'),
        ]);
    }

    public function confirm(Request $request, string $import)
    {
        $result = DB::transaction(function () use ($request, $import): array {
            $preview = CalendarImport::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($import);
            abort_if($preview->consumed_at !== null, 409, 'This import was already confirmed. Your schedules are in the calendar.');
            abort_if($preview->expires_at->isPast(), 410, 'This preview expired. Choose your file again to refresh it.');
            $ready = collect($preview->rows)->where('status', 'ready');
            abort_if($ready->isEmpty(), 422, 'There are no valid new schedules to import.');
            $created = 0;
            foreach ($ready as $row) {
                $created += DB::table('calendar_entries')->insertOrIgnore([
                    ...$row['attributes'], 'user_id' => $request->user()->id, 'version' => 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $preview->update(['consumed_at' => now()]);

            return ['created' => $created, 'skipped' => count($preview->rows) - $created];
        });

        return response()->json($result);
    }
}
