<?php

namespace App\Http\Controllers;

use App\Services\AttendanceRecordsService;
use App\Support\AcademicPeriod;
use App\Support\ReportColumnRegistry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceRecordsController extends Controller
{
    public function __construct(private readonly AttendanceRecordsService $attendance) {}

    public function index(Request $request)
    {
        $filters = $this->filters($request);

        return $this->render($request, $filters, $filters['view']);
    }

    public function activity(Request $request, int $project)
    {
        $filters = $this->filters($request);
        $activity = $this->attendance->activities([])->where('projects.id', $project)->first();
        abort_unless($activity, 404);
        $filters['project'] = $project;
        unset($filters['initiator']);

        return $this->render($request, $filters, 'entries', ['kind' => 'activity', 'item' => $activity]);
    }

    public function participant(Request $request, string $participant)
    {
        $filters = $this->filters($request);
        abort_unless(preg_match('/^(account|external)-([1-9][0-9]*)$/', $participant, $identity), 404);
        $filters['participant_kind'] = $identity[1];
        $filters['participant_id'] = $identity[2];
        $person = $this->attendance->entries(['participant_kind' => $identity[1], 'participant_id' => $identity[2]])->first();
        abort_unless($person, 404);

        return $this->render($request, $filters, 'entries', ['kind' => 'participant', 'item' => $this->attendance->present($person)]);
    }

    private function filters(Request $request): array
    {
        abort_unless($this->attendance->supports($request->user()), 403);
        $filters = $request->validate([
            'view' => ['nullable', Rule::in(['activities', 'participants'])],
            'q' => ['nullable', 'string', 'max:150'],
            'ay' => ['nullable', 'required_with:term', 'regex:/^(19|20|21)\d{2}-(19|20|21)\d{2}$/'],
            'term' => ['nullable', Rule::in(array_keys(AcademicPeriod::TERMS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
            'project' => ['nullable', 'integer', 'min:1'],
            'initiator' => ['nullable', 'integer', 'min:1'],
            'program' => ['nullable', 'string', 'max:160'],
            'department' => ['nullable', 'string', 'max:255'],
            'participant_type' => ['nullable', Rule::in(['student', 'employee', 'alumni', 'external_participant', '_unspecified'])],
            'status' => ['nullable', Rule::in(array_keys(AttendanceRecordsService::STATUSES))],
            'source' => ['nullable', Rule::in(array_keys(AttendanceRecordsService::SOURCES))],
            'format' => ['nullable', Rule::in(['csv', 'print'])],
            'columns' => ['nullable', 'string', 'max:2000'],
        ], [
            'ay.required_with' => 'Choose an academic year when filtering by semester or term.',
            'ay.regex' => 'Choose an academic year such as 2026-2027.',
            'to.after_or_equal' => 'The last session date must be on or after the first session date.',
        ]);
        $filters['view'] = $filters['view'] ?? 'activities';
        $filters['ay'] = $request->has('ay') ? ($filters['ay'] ?? '') : AcademicPeriod::current();
        if ($filters['ay'] !== '' && (int) substr($filters['ay'], 5) !== (int) substr($filters['ay'], 0, 4) + 1) {
            throw ValidationException::withMessages(['ay' => 'Choose consecutive years for the academic year, such as 2026-2027.']);
        }

        return $this->attendance->normalizeFilters($filters);
    }

    private function render(Request $request, array $filters, string $view, ?array $context = null)
    {
        if (($filters['format'] ?? '') === 'csv') {
            return $this->csv($filters);
        }
        $summary = $this->attendance->summary($filters);
        if (($filters['format'] ?? '') === 'print') {
            return view('attendance_records.print', [
                'entries' => $this->attendance->entries($filters)->orderBy('session_date')->orderBy('name')->cursor()->map(fn ($entry) => $this->attendance->present($entry)),
                'summary' => $summary, 'filters' => $filters, 'context' => $context,
                'selectedColumns' => ReportColumnRegistry::selectedIds('attendance-records.entries', $filters['columns'] ?? null),
            ]);
        }
        $rows = match ($view) {
            'activities' => $this->attendance->activities($filters)->orderByDesc('last_session')->orderBy('projects.id')->paginate(15),
            'participants' => $this->attendance->participants($filters)->orderBy('name')->orderBy('participant_kind')->orderBy('participant_id')->paginate(15),
            default => $this->attendance->entries($filters)->orderByDesc('session_date')->orderBy('name')->orderBy('participant_kind')->orderBy('participant_id')->paginate(20),
        };
        $rows->withQueryString();
        if ($view !== 'activities') {
            $rows->through(fn ($entry) => $this->attendance->present($entry));
        }

        return view('attendance_records.index', [
            'view' => $view, 'filters' => $filters, 'rows' => $rows, 'summary' => $summary,
            'options' => $this->attendance->options(), 'context' => $context,
            'breakdowns' => $context ? [] : [
                'department' => $this->attendance->breakdown($filters, 'department'),
                'program' => $this->attendance->breakdown($filters, 'program'),
            ],
        ]);
    }

    private function csv(array $filters)
    {
        $headings = ['Activity', 'Initiator', 'Session date', 'Name', 'ID number', 'Participant type', 'Program', 'College / department', 'Check-in', 'Check-out', 'Attendance status', 'Source', 'Recorded at'];
        $rows = collect($this->attendance->entries($filters)->orderBy('session_date')->orderBy('name')->orderBy('participant_kind')->orderBy('participant_id')->cursor())
            ->map(function ($entry): array {
                $entry = $this->attendance->present($entry);

                return [
                    $entry->activity, $entry->initiator, $entry->date_label, $entry->name, $entry->id_number,
                    $entry->type_label, $entry->program_label, $entry->department_label,
                    $entry->check_in_label, $entry->check_out_label, $entry->status_label, $entry->source_label, $entry->recorded_label,
                ];
            });
        [$headings, $rows] = ReportColumnRegistry::filterCsv('attendance-records.entries', $filters['columns'] ?? null, $headings, $rows);

        return response()->streamDownload(function () use ($headings, $rows): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, $headings);
            foreach ($rows as $cells) {
                fputcsv($stream, array_map(static function ($cell): string {
                    $value = (string) $cell;

                    return preg_match('/^\s*[=+\-@]/', $value) ? "'".$value : $value;
                }, $cells));
            }
            fclose($stream);
        }, 'attendance-records.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
