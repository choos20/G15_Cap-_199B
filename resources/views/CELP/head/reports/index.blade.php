@extends('layouts.admin')

@section('title', 'Reports')
@section('subtitle', 'Accomplishment reports and records')

@section('content')
    @php
        $reports = [
            [
                'route' => 'reports.project_status',
                'name' => 'Project status summary',
                'blurb' => 'The review pipeline for a period — approved, pending and returned, with counts, shares, days in queue, and a comparison against the previous academic year.',
                'meta' => 'On-screen chart · CSV · Print to PDF',
                'icon' => 'chart',
            ],
            [
                'route' => 'reports.activities',
                'name' => 'Activities by initiator',
                'blurb' => 'What each organization, college or department actually carried out — activity, date conducted, venue, volunteers and recorded attendance.',
                'meta' => 'CSV · Print to PDF',
                'icon' => 'calendar',
            ],
            [
                'route' => 'reports.attendance',
                'name' => 'Participants per activity',
                'blurb' => 'Attendance roster for one activity or across a date range. The printed version carries a signature column for on-site use.',
                'meta' => 'CSV · Printable roster with signature column',
                'icon' => 'users',
            ],
            [
                'route' => 'reports.volunteers',
                'name' => 'Activity participation record',
                'blurb' => 'Approved volunteers and assigned participants — consolidated across everyone, or one participant\'s record for clearance and scholarship requirements.',
                'meta' => 'CSV · Individual record with certification block',
                'icon' => 'clipboard',
            ],
            [
                'route' => 'reports.evaluations',
                'name' => 'Participant feedback',
                'blurb' => 'Review participant ratings and written feedback for activities, with averages by evaluation area.',
                'meta' => 'On-screen summary · CSV · Print to PDF',
                'icon' => 'star',
            ],
        ];
    @endphp

    <style>
        .rh-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; }
        .rh-card { display:flex; align-items:flex-start; gap:14px; min-width:0; padding:20px; border:1px solid #e2ebe6; border-radius:14px;
                   background:#fff; box-shadow:0 2px 8px rgba(11,42,42,.04); text-decoration:none; color:inherit;
                   transition:border-color 160ms ease,box-shadow 160ms ease,transform 160ms ease; }
        .rh-card:hover { border-color:#b9d8c8; box-shadow:0 8px 20px rgba(11,42,42,.08); transform:translateY(-1px); }
        .rh-icon { display:grid; place-items:center; width:42px; height:42px; flex:0 0 42px; border-radius:12px; background:#eaf6ef; color:#176b4d; }
        .rh-card > div:last-child { min-width:0; }
        .rh-name { font-weight:700; font-size:1.05rem; color:#0f172a; }
        .rh-blurb { color:#475569; font-size:0.9rem; line-height:1.6; margin-top:7px; }
        .rh-meta { color:#5b7067; font-size:0.8rem; margin-top:10px; font-weight:600; }
        @media(max-width:1100px) { .rh-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media(max-width:650px) { .rh-grid { grid-template-columns:1fr; } }
        @media(prefers-reduced-motion:reduce) { .rh-card { transition:none; } .rh-card:hover { transform:none; } }
    </style>

    <div class="rh-grid">
        @foreach($reports as $r)
            <a href="{{ route($r['route']) }}" class="rh-card">
                <span class="rh-icon"><x-ui-icon :name="$r['icon']" :size="22" /></span>
                <div>
                    <div class="rh-name">{{ $r['name'] }}</div>
                    <div class="rh-blurb">{{ $r['blurb'] }}</div>
                    <div class="rh-meta">{{ $r['meta'] }}</div>
                </div>
            </a>
        @endforeach
    </div>

@endsection
