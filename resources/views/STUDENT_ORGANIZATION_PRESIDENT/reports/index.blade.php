@extends('layouts.admin')

@section('title', 'Performance Reports')
@section('subtitle', 'Reports for activities initiated and managed by your organization')

@section('content')
    @php
        $icons = [
            'activity-completion' => 'check-circle',
            'participant-involvement' => 'users',
            'attendance' => 'calendar-check',
            'evaluation-results' => 'star',
        ];
    @endphp
    <style>
        .or-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; }
        .or-card { display:flex; align-items:flex-start; gap:14px; min-width:0; min-height:130px; padding:20px; border:1px solid #e2ebe6; border-radius:14px; background:#fff; color:inherit; text-decoration:none; transition:transform .16s ease,box-shadow .16s ease,border-color .16s ease; }
        .or-card:hover { transform:translateY(-1px); border-color:#b9d8c8; box-shadow:0 8px 20px rgba(11,42,42,.08); }
        .or-icon { display:grid; place-items:center; width:42px; height:42px; flex:0 0 42px; border-radius:12px; background:#eaf6ef; color:#176b4d; }
        .or-card > span:last-child { min-width:0; }
        .or-card h2 { margin:2px 0 7px; color:#173e34; font-size:1rem; }
        .or-card p { margin:0; color:#667971; font-size:.85rem; line-height:1.55; }
        @media(max-width:1100px) { .or-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media(max-width:650px) { .or-grid { grid-template-columns:1fr; } }
        @media(prefers-reduced-motion:reduce) { .or-card { transition:none; } .or-card:hover { transform:none; } }
    </style>
    <div class="or-grid">
        @foreach($reports as $key => $report)
            <a class="or-card" href="{{ route('student_org.reports.show', ['report' => $key]) }}">
                <span class="or-icon"><x-ui-icon :name="$icons[$key]" :size="22" /></span>
                <span>
                    <h2>{{ $report['title'] }}</h2>
                    <p>{{ $report['description'] }}</p>
                </span>
            </a>
        @endforeach
    </div>
@endsection
