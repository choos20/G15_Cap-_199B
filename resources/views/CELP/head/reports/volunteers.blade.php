@extends('layouts.admin')

@section('title', $pageTitle ?? 'Activity participation record')
@section('subtitle', $pageSubtitle ?? 'Approved volunteers and assigned activity participants')

@section('content')
    @php
        $individual = (bool) $volunteerId && $allGroups->count() === 1;
        $participantTypes = [
            'student' => 'Student',
            'employee' => 'Employee',
            'alumni' => 'Alumni',
            'external_participant' => 'External participant',
            '_unspecified' => 'Not specified',
        ];
        $participationTypes = [
            'approved_volunteer' => 'Approved volunteer',
            'assigned_participant' => 'Assigned participant',
            'external_participant' => 'External participant',
        ];
    @endphp

    @include('CELP.head.reports.partials.shell', [
        'reportTitle' => $individual
            ? 'Activity Participation Record — ' . $allGroups->keys()->first()
            : (($pageTitle ?? null) === 'Volunteer Records' ? 'Volunteer Records' : 'Activity Participation Record (Consolidated)'),
    ])

    <style>
        .rp-volunteer-table { table-layout:fixed; min-width:760px; }
        .rp-volunteer-table th, .rp-volunteer-table td { overflow-wrap:anywhere; }
        @media print {
            .rp-volunteer-table { min-width:0; }
            .rp-volunteer-table th { white-space:normal; }
        }
    </style>

    <form method="GET" class="rp-bar rp-bar--volunteers" data-print-options-filter-form>
        <div class="rp-field">
            <label for="volunteer">Participant</label>
            <select name="volunteer" id="volunteer">
                <option value="">Consolidated — all participants</option>
                @foreach($volunteers as $v)
                    <option value="{{ $v->id }}" @selected((string) $volunteerId === (string) $v->id)>
                        {{ $v->name }}{{ $v->id_number ? ' (' . $v->id_number . ')' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="rp-field">
            <label for="q">Search</label>
            <input type="search" name="q" id="q" value="{{ $f['q'] }}" placeholder="Name, ID, activity">
        </div>
        <div class="rp-field">
            <label for="ay">Academic year</label>
            <select name="ay" id="ay">
                @foreach($years as $y)
                    <option value="{{ $y }}" @selected($f['ay'] === $y)>{{ $y }}</option>
                @endforeach
            </select>
        </div>
        <div class="rp-field">
            <label for="term">Term</label>
            <select name="term" id="term">
                <option value="">Whole year</option>
                @foreach(\App\Support\AcademicPeriod::TERMS as $k => $label)
                    <option value="{{ $k }}" @selected($f['term'] === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="rp-field">
            <label for="initiator">Organization</label>
            <select name="initiator" id="initiator">
                <option value="">All organizations</option>
                @foreach($initiators as $org)
                    <option value="{{ $org->id }}" @selected((string) $f['initiator'] === (string) $org->id)>{{ $org->organization_name ?? $org->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="rp-field">
            <label for="department">College / department</label>
            <select name="department" id="department">
                <option value="">All departments</option>
                @foreach($departments as $department)
                    <option value="{{ $department }}" @selected($f['department'] === $department)>{{ $department }}</option>
                @endforeach
            </select>
        </div>
        <div class="rp-field">
            <label for="program">Program</label>
            <select name="program" id="program">
                <option value="">All programs</option>
                @foreach($programs as $program)
                    <option value="{{ $program }}" @selected($f['program'] === $program)>{{ $program }}</option>
                @endforeach
            </select>
        </div>
        <div class="rp-field">
            <label for="participant_type">Participant type</label>
            <select name="participant_type" id="participant_type">
                <option value="">All participant types</option>
                @foreach($participantTypes as $key => $label)
                    <option value="{{ $key }}" @selected($f['participant_type'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="rp-field">
            <label for="participation_type">Participation type</label>
            <select name="participation_type" id="participation_type">
                <option value="">All participation types</option>
                @foreach($participationTypes as $key => $label)
                    <option value="{{ $key }}" @selected($f['participation_type'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="rp-field">
            <label for="from">From date</label>
            <input type="date" name="from" id="from" value="{{ $f['from'] }}">
        </div>
        <div class="rp-field">
            <label for="to">To date</label>
            <input type="date" name="to" id="to" value="{{ $f['to'] }}">
        </div>
        @include('CELP.head.reports.partials.sort-field')
        <div class="rp-actions">
            <button type="submit" class="rp-btn rp-btn-primary">Apply</button>
            <a class="rp-btn" href="{{ route($reportRoute ?? 'reports.volunteers') }}">Reset</a>
            <x-report-export-menu :csv-url="route($reportRoute ?? 'reports.volunteers', array_merge(request()->query(), ['format' => 'csv']))" />
        </div>
    </form>
    <x-print-options-dialog report-key="celp-head.volunteers" :role="auth()->user()->role" />

    <div class="card" style="padding:0; overflow:auto">
        @if($rows->isEmpty())
            <div class="rp-empty">
                No activity participation records in this period.
                <div style="font-size:0.86rem; margin-top:8px">Approved volunteer applications and assigned participants appear here.</div>
            </div>
        @else
            <div style="padding:16px 18px; border-bottom:1px solid #f1f5f9" class="rp-noprint">
                <strong style="color:#0f172a">{{ $totalGroupCount }} {{ \Illuminate\Support\Str::plural('participant', $totalGroupCount) }}</strong>
                <span class="rp-muted" style="font-size:0.85rem">
                    &middot; {{ $rows->count() }} {{ \Illuminate\Support\Str::plural('participation', $rows->count()) }} recorded
                </span>
            </div>

            @foreach($groups as $name => $items)
                @php $first = $items->first(); @endphp
                <div class="rp-group">
                    <div class="rp-group-head">
                        <span data-print-column="participant">{{ $name }}</span>
                        <span class="rp-muted" style="font-weight:400">
                            &middot; ID {{ $first['id_number'] ?? '—' }}
                            &middot; {{ $first['department'] ?: 'Department not set' }}
                            &middot; {{ $first['program'] ?: 'Program not set' }}
                            &middot; {{ $participantTypes[$first['participant_type'] ?? '_unspecified'] ?? 'Not specified' }}
                            &middot; {{ $items->count() }} {{ \Illuminate\Support\Str::plural('activity', $items->count()) }}
                        </span>
                    </div>
                    <table class="rp-table rp-volunteer-table">
                        <colgroup>
                            <col style="width:4%">
                            <col style="width:17%">
                            <col style="width:14%">
                            <col style="width:43%">
                            <col style="width:22%">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Activity</th><th>Date</th><th>Initiator</th><th>Participation type</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $i => $r)
                                <tr>
                                    <td class="rp-num rp-muted">{{ $i + 1 }}</td>
                                    <td style="font-weight:600">{{ $r['activity'] }}</td>
                                    <td class="rp-num">
                                        {{ $r['date'] ? \Illuminate\Support\Carbon::parse($r['date'])->format('M j, Y') : '—' }}
                                    </td>
                                    <td>{{ $r['initiator'] }}</td>
                                    <td>{{ $r['participation_type'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
            @if($totalGroupCount > 0)
                <div style="padding:0 18px 18px">{{ $groups->links('partials.pagination') }}</div>
            @endif
        @endif
    </div>

    @if($individual)
        {{-- Certification wording belongs on an individual record, not the consolidated list. --}}
        <div class="rp-sign">
            <p style="font-size:0.84rem; color:#000; line-height:1.7; margin:26px 0 0">
                This certifies that <strong>{{ $allGroups->keys()->first() }}</strong> was recorded as participating in the
                {{ $rows->count() }} {{ \Illuminate\Support\Str::plural('activity', $rows->count()) }} listed above
                during A.Y. {{ $f['ay'] }}{{ $f['term'] ? ' · ' . \App\Support\AcademicPeriod::termLabel($f['term']) : '' }},
                as recorded in ProjectLink.
            </p>
        </div>
    @endif

    @include('CELP.head.reports.partials.signature', ['blocks' => [
        ['name' => $certifier->name, 'role' => 'Certified by · ' . role_label($certifier->role)],
        ['role' => 'Received by'],
    ]])

    @unless($rows->isEmpty())
        <p class="rp-muted rp-noprint" style="font-size:0.82rem; margin-top:12px">
            Pick a single participant above to produce their individual certified record. Approved volunteers and people enrolled by the activity initiator are included.
        </p>
    @endunless
@endsection
