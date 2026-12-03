<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Records | ProjectLink</title>
    @include('partials.typography')
    <link rel="stylesheet" href="{{ asset('css/attendance-records.css') }}?v={{ substr(md5_file(public_path('css/attendance-records.css')), 0, 12) }}">
</head>
<body class="ar-print">
    <div class="ar-print-actions"><button class="ar-button ar-button--primary" type="button" onclick="window.print()">Print / Save as PDF</button><a class="ar-button" href="{{ url()->current() }}?{{ http_build_query(\Illuminate\Support\Arr::except(request()->query(), ['format'])) }}">Back to attendance records</a></div>
    <h1>Attendance records</h1>
    @if($context)<h2>{{ $context['kind'] === 'activity' ? $context['item']->title : $context['item']->name }}</h2>@endif
    <p>Academic year: {{ $filters['ay'] ?: 'All years' }}{{ !empty($filters['term']) ? ' · '.\App\Support\AcademicPeriod::termLabel($filters['term']) : '' }} · {{ $summary['entries'] }} entries · {{ $summary['attendees'] }} unique attendees</p>
    <p>Prepared by {{ auth()->user()->name }} · {{ now()->format('M j, Y g:i A') }}</p>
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
        <thead><tr><th scope="col">Participant / ID</th><th scope="col">Type / program / department</th><th scope="col">Activity / session date</th><th scope="col">Check-in</th><th scope="col">Check-out</th><th scope="col">Status / source</th></tr></thead>
        <tbody>
            @forelse($entries as $entry)
                <tr><td>{{ $entry->name }}<br>{{ $entry->id_number ?: 'ID not specified' }}</td><td>{{ $entry->type_label }}<br>{{ $entry->program_label }}<br>{{ $entry->department_label }}</td><td>{{ $entry->activity }}<br>{{ $entry->initiator }}<br>{{ $entry->date_label }}</td><td>{{ $entry->check_in_label }}</td><td>{{ $entry->check_out_label }}</td><td>{{ $entry->status_label }}<br>{{ $entry->source_label }}</td></tr>
            @empty
                <tr><td colspan="6">No attendance matches the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p>CSV records show recorded paper marks. Exact check-in and check-out times appear only when captured.</p>
</body>
</html>
