<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Records | ProjectLink</title>
    @include('partials.typography')
    <link rel="stylesheet" href="@versionedAsset('css/attendance-records.css')">
</head>
<body class="ar-print">
    @php
        $showColumn = static fn (string $id): bool => in_array($id, $selectedColumns ?? [], true);
        $visibleColumnCount = count(array_filter(['participant', 'program_department', 'activity_session', 'check_in', 'check_out', 'status_source'], $showColumn));
        $csvUrl = url()->current().'?'.http_build_query(array_merge(request()->query(), ['format' => 'csv']));
        $printUrl = url()->current().'?'.http_build_query(array_merge(request()->query(), ['format' => 'print']));
    @endphp
    <div class="ar-print-actions"><button class="ar-button ar-button--primary" type="button" data-print-options-trigger data-print-options-action="print" data-print-options-csv-url="{{ $csvUrl }}" data-print-options-print-url="{{ $printUrl }}">Print / Save as PDF</button><a class="ar-button" href="{{ url()->current() }}?{{ http_build_query(\Illuminate\Support\Arr::except(request()->query(), ['format'])) }}">Back to attendance records</a></div>
    <x-print-options-dialog report-key="attendance-records.entries" :role="auth()->user()->role" />
    <h1>Attendance records</h1>
    @if($context)<h2>{{ $context['kind'] === 'activity' ? $context['item']->title : $context['item']->name }}</h2>@endif
    <p>Academic year: {{ $filters['ay'] ?: 'All years' }}{{ !empty($filters['term']) ? ' · '.\App\Support\AcademicPeriod::termLabel($filters['term']) : '' }} · {{ $summary['entries'] }} entries · {{ $summary['attendees'] }} unique attendees</p>
    <p>Prepared by {{ auth()->user()->name }} · Role: {{ role_label(auth()->user()->role) }} · {{ now()->format('M j, Y g:i A') }}</p>
    <p class="ar-print-filters">
        @foreach(['q' => 'Search', 'department' => 'Department', 'program' => 'Program', 'from' => 'Session from', 'to' => 'Session to', 'status' => 'Status', 'participant_type' => 'Participant type', 'source' => 'Source'] as $key => $label)
            @if(filled($filters[$key] ?? null))
                @php
                    $filterLabel = match ($key) {
                        'status' => \App\Services\AttendanceRecordsService::STATUSES[$filters[$key]],
                        'source' => \App\Services\AttendanceRecordsService::SOURCES[$filters[$key]],
                        'participant_type' => match ($filters[$key]) {
                            'external_participant' => 'External participant',
                            '_unspecified' => 'Not specified',
                            default => \App\Models\User::PARTICIPANT_TYPES[$filters[$key]],
                        },
                        default => $filters[$key] === '_unspecified' ? 'Not specified' : $filters[$key],
                    };
                @endphp
                {{ $label }}: {{ $filterLabel }} ·
            @endif
        @endforeach
    </p>
    <table class="ar-print-table">
        <caption>All attendance entries matching the selected filters</caption>
        <thead><tr><th scope="col" data-print-column="participant" @if(!$showColumn('participant')) class="pl-print-column-hidden" @endif>Participant / ID</th><th scope="col" data-print-column="program_department" @if(!$showColumn('program_department')) class="pl-print-column-hidden" @endif>Type / program / department</th><th scope="col" data-print-column="activity_session" @if(!$showColumn('activity_session')) class="pl-print-column-hidden" @endif>Activity / session date</th><th scope="col" data-print-column="check_in" @if(!$showColumn('check_in')) class="pl-print-column-hidden" @endif>Check-in</th><th scope="col" data-print-column="check_out" @if(!$showColumn('check_out')) class="pl-print-column-hidden" @endif>Check-out</th><th scope="col" data-print-column="status_source" @if(!$showColumn('status_source')) class="pl-print-column-hidden" @endif>Status / source</th></tr></thead>
        <tbody>
            @forelse($entries as $entry)
                <tr><td data-print-column="participant" @if(!$showColumn('participant')) class="pl-print-column-hidden" @endif>{{ $entry->name }}<br>{{ $entry->id_number ?: 'ID not specified' }}</td><td data-print-column="program_department" @if(!$showColumn('program_department')) class="pl-print-column-hidden" @endif>{{ $entry->type_label }}<br>{{ $entry->program_label }}<br>{{ $entry->department_label }}</td><td data-print-column="activity_session" @if(!$showColumn('activity_session')) class="pl-print-column-hidden" @endif>{{ $entry->activity }}<br>{{ $entry->initiator }}<br>{{ $entry->date_label }}</td><td data-print-column="check_in" @if(!$showColumn('check_in')) class="pl-print-column-hidden" @endif>{{ $entry->check_in_label }}</td><td data-print-column="check_out" @if(!$showColumn('check_out')) class="pl-print-column-hidden" @endif>{{ $entry->check_out_label }}</td><td data-print-column="status_source" @if(!$showColumn('status_source')) class="pl-print-column-hidden" @endif>{{ $entry->status_label }}<br>{{ $entry->source_label }}</td></tr>
            @empty
                <tr><td colspan="{{ max(1, $visibleColumnCount) }}">No attendance matches the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p>CSV records show recorded paper marks. Exact check-in and check-out times appear only when captured.</p>
</body>
</html>
