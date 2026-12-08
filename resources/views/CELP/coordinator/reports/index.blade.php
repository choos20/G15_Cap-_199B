@extends('layouts.admin')

@section('title', $pageTitle)
@section('subtitle', 'Track project progress, participant involvement, attendance, and evaluation results')

@section('content')
    @php
        $icons = [
            'activity-progress' => 'chart',
            'participant-involvement' => 'users',
            'attendance' => 'calendar-check',
            'evaluation-results' => 'star',
        ];
    @endphp
    <style>
        .cr-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; }
        .cr-card { display:flex; align-items:flex-start; gap:14px; min-width:0; min-height:130px; padding:20px; border:1px solid #e2ebe6; border-radius:14px; background:#fff; color:inherit; text-decoration:none; transition:transform .16s ease,box-shadow .16s ease,border-color .16s ease; }
        .cr-card:hover { transform:translateY(-1px); border-color:#b9d8c8; box-shadow:0 8px 20px rgba(11,42,42,.08); }
        .cr-icon { display:grid; place-items:center; width:42px; height:42px; flex:0 0 42px; border-radius:12px; background:#eaf6ef; color:#176b4d; }
        .cr-card > span:last-child { min-width:0; }
        .cr-card h2 { margin:2px 0 7px; color:#173e34; font-size:1rem; }
        .cr-card p { margin:0; color:#667971; font-size:.85rem; line-height:1.55; }
        @media(max-width:1100px) { .cr-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media(max-width:650px) { .cr-grid { grid-template-columns:1fr; } }
        @media(prefers-reduced-motion:reduce) { .cr-card { transition:none; } .cr-card:hover { transform:none; } }
    </style>

    <div class="cr-grid">
        @foreach($reports as $key => $report)
            <a class="cr-card" href="{{ route($reportRoutes['show'], ['report' => $key]) }}">
                <span class="cr-icon"><x-ui-icon :name="$icons[$key]" :size="22" /></span>
                <span>
                    <h2>{{ $report['title'] }}</h2>
                    <p>{{ $report['description'] }}</p>
                </span>
            </a>
        @endforeach
    </div>

@endsection
