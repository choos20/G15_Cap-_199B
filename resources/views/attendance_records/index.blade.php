@extends('layouts.admin')
@section('title', 'Attendance Records')
@section('subtitle', 'View attendance across activities, participants, programs, and departments')

@section('content')
    @vite('resources/js/count-up.js')
    <link rel="stylesheet" href="@versionedAsset('css/attendance-records.css')">
    @php
        $linkFilters = \Illuminate\Support\Arr::except($filters, ['format', 'participant_kind', 'participant_id', 'view']);
        $backFilters = \Illuminate\Support\Arr::except($linkFilters, $context && $context['kind'] === 'activity' ? ['project'] : []);
        $backFilters['view'] = $context && $context['kind'] === 'participant' ? 'participants' : 'activities';
    @endphp
    <div class="ar-page">
        @if($context)
            <x-back-button :href="route('attendance.index', $backFilters)">Back to attendance records</x-back-button>
        @endif
        <header class="ar-header">
            <div>
                <span class="ar-eyebrow"><x-ui-icon name="calendar-check" :size="16" /> Attendance monitoring</span>
                <h1>{{ $context ? ($context['kind'] === 'activity' ? $context['item']->title : $context['item']->name) : 'Attendance records' }}</h1>
                <p>
                    @if($context && $context['kind'] === 'activity')
                        {{ $context['item']->initiator }} · View participant records across this activity’s sessions.
                    @elseif($context)
                        {{ $context['item']->type_label }} · {{ $context['item']->program_label }} · {{ $context['item']->department_label }}
                    @else
                        Find who attended, which activities they joined, and the programs and departments represented.
                    @endif
                </p>
            </div>
            <div class="ar-actions">
                <a class="ar-button" href="{{ url()->current() }}?{{ http_build_query(array_merge($linkFilters, ['view' => $filters['view'], 'format' => 'csv'])) }}" data-print-options-trigger data-print-options-action="csv" data-print-options-csv-url="{{ url()->current() }}?{{ http_build_query(array_merge($linkFilters, ['view' => $filters['view'], 'format' => 'csv'])) }}"><x-ui-icon name="download" :size="17" /> Download entries (CSV)</a>
                <a class="ar-button ar-button--primary" href="{{ url()->current() }}?{{ http_build_query(array_merge($linkFilters, ['view' => $filters['view'], 'format' => 'print'])) }}" data-print-options-trigger data-print-options-action="print" data-print-options-csv-url="{{ url()->current() }}?{{ http_build_query(array_merge($linkFilters, ['view' => $filters['view'], 'format' => 'csv'])) }}" data-print-options-print-url="{{ url()->current() }}?{{ http_build_query(array_merge($linkFilters, ['view' => $filters['view'], 'format' => 'print'])) }}"><x-ui-icon name="file" :size="17" /> Print entries</a>
            </div>
        </header>
        <x-print-options-dialog report-key="attendance-records.entries" :role="auth()->user()->role" />

        <div class="ar-stats" aria-label="Attendance totals for the selected filters">
            <div class="ar-stat"><span>Activities</span><strong data-count-up="{{ $summary['activities'] }}" aria-label="{{ number_format($summary['activities']) }}">{{ number_format($summary['activities']) }}</strong><small>Within the selected filters</small><x-ui-icon name="calendar" :size="23" /></div>
            <div class="ar-stat ar-stat--green"><span>Unique attendees</span><strong data-count-up="{{ $summary['attendees'] }}" aria-label="{{ number_format($summary['attendees']) }}">{{ number_format($summary['attendees']) }}</strong><small>People with confirmed attendance</small><x-ui-icon name="users" :size="23" /></div>
            <div class="ar-stat"><span>Attendance entries</span><strong data-count-up="{{ $summary['entries'] }}" aria-label="{{ number_format($summary['entries']) }}">{{ number_format($summary['entries']) }}</strong><small>{{ number_format($summary['completed']) }} completed entries</small><x-ui-icon name="clipboard" :size="23" /></div>
            <div class="ar-stat ar-stat--amber"><span>Partial entries</span><strong data-count-up="{{ $summary['partial'] }}" aria-label="{{ number_format($summary['partial']) }}">{{ number_format($summary['partial']) }}</strong><small>Check-in or check-out is incomplete</small><x-ui-icon name="clock" :size="23" /></div>
        </div>

        <section class="ar-card" aria-labelledby="attendance-list-title">
            <div class="ar-section-heading">
                <div><h2 id="attendance-list-title">{{ $context ? 'Attendance entries' : 'Explore attendance' }}</h2><p>{{ $context && $context['kind'] === 'participant' ? 'Attendance history across activities. Adjust the academic year to see earlier records.' : 'Browse recorded attendance from QR scans and organizer CSV uploads.' }}</p></div>
                <span class="ar-view-label"><x-ui-icon name="eye" :size="16" /> View access</span>
            </div>
            @unless($context)
                <nav class="ar-tabs" aria-label="Attendance views">
                    <a href="{{ route('attendance.index', array_merge($linkFilters, ['view' => 'activities'])) }}" @if($view === 'activities') aria-current="page" @endif><x-ui-icon name="calendar" :size="18" /> By activity</a>
                    <a href="{{ route('attendance.index', array_merge($linkFilters, ['view' => 'participants'])) }}" @if($view === 'participants') aria-current="page" @endif><x-ui-icon name="users" :size="18" /> By participant</a>
                </nav>
            @endunless
            @if($errors->any())
                <div class="ar-alert" role="alert">
                    <strong>Please check the attendance filters.</strong>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @include('attendance_records.partials.filters')
            <div class="ar-result-count" role="status">
                <strong>{{ number_format($rows->total()) }}</strong> matching {{ $view === 'activities' ? 'activities' : ($view === 'participants' ? 'participants' : 'attendance entries') }}
                <span>Academic year: {{ $filters['ay'] ?: 'All years' }}{{ !empty($filters['term']) ? ' · '.\App\Support\AcademicPeriod::termLabel($filters['term']) : '' }}</span>
            </div>

            @if($rows->isEmpty())
                <div class="ar-empty"><x-ui-icon name="search" :size="34" /><h3>No attendance matches these filters</h3><p>Try another name, academic year, program, or department.</p><a class="ar-button" href="{{ url()->current() }}">Reset filters</a></div>
            @else
                @include('attendance_records.partials.'.$view)
                @if($rows->hasPages())
                    <nav class="ar-pagination" aria-label="Attendance result pages">
                        <span>Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ number_format($rows->total()) }}</span>
                        <div>
                            @if($rows->onFirstPage())<span class="ar-button" aria-disabled="true">Previous</span>@else<a class="ar-button" rel="prev" href="{{ $rows->previousPageUrl() }}">Previous</a>@endif
                            <span>Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
                            @if($rows->hasMorePages())<a class="ar-button" rel="next" href="{{ $rows->nextPageUrl() }}">Next</a>@else<span class="ar-button" aria-disabled="true">Next</span>@endif
                        </div>
                    </nav>
                @endif
            @endif
        </section>

        @if($breakdowns)
            <div class="ar-breakdowns">
                @foreach(['department' => 'College / department', 'program' => 'Program'] as $field => $label)
                    <section class="ar-card ar-breakdown" aria-labelledby="attendance-{{ $field }}-title">
                        <h2 id="attendance-{{ $field }}-title">Attendees by {{ strtolower($label) }}</h2>
                        <p>Up to six groups · unique attendees within each group</p>
                        @forelse($breakdowns[$field] as $group)
                            <a href="{{ route('attendance.index', array_merge($linkFilters, [$field => $group->{$field} ?: '_unspecified', 'view' => $view])) }}"><span>{{ $group->{$field} ?: 'Not specified' }}</span><strong>{{ number_format($group->total) }}</strong></a>
                        @empty
                            <div class="ar-breakdown-empty">No confirmed attendance for these filters.</div>
                        @endforelse
                    </section>
                @endforeach
            </div>
        @endif
        <p class="ar-note"><x-ui-icon name="circle-help" :size="17" /> Absent appears only when explicitly recorded. Missing program or department details are shown as “Not specified”. External participants are counted by their activity roster entry.</p>
    </div>
@endsection
