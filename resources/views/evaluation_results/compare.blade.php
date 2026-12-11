@extends('layouts.admin')

@section('title', 'Compare Activity Evaluations')
@section('subtitle', 'Side-by-side evaluation analytics')

@php
    $formatAverage = fn ($value) => $value === null ? 'N/A' : number_format((float) $value, 2).' / 5';
    $formatRate = fn ($value) => $value === null ? 'N/A' : number_format((float) $value, 1).'%';
    $statusMeta = [
        'not_started' => ['#f1f5f9', '#475569'],
        'encoding' => ['#fffbeb', '#92400e'],
        'correction' => ['#fff7ed', '#9a3412'],
        'completed' => ['#ecfdf5', '#065f46'],
        'submitted' => ['#ecfdf5', '#065f46'],
    ];
@endphp

@section('content')

<style>
    .cmp-page { display:grid; width:100%; max-width:100%; min-width:0; gap:18px; }
    .cmp-page > * { min-width:0; max-width:100%; }
    .cmp-crumbs { display:flex; align-items:center; gap:7px; color:#64786e; font-size:.84rem; }
    .cmp-crumbs a { color:#0b6a4a; font-weight:800; text-decoration:none; }
    .cmp-crumbs a:hover { text-decoration:underline; }
    .cmp-hero { padding:23px; border:1px solid #ccecdf; border-radius:18px; background:#fff; box-shadow:0 8px 24px rgba(11,42,42,.06); }
    .cmp-hero h1 { margin:0; color:#123f33; font-size:clamp(1.35rem,2.6vw,1.85rem); }
    .cmp-hero p { margin:7px 0 0; color:#52665d; font-size:.9rem; }
    .cmp-notice { padding:13px 16px; border:1px solid #f3d6a1; border-radius:12px; background:#fffbeb; color:#7c4a09; font-size:.86rem; }
    .cmp-notice.is-compatible { border-color:#b9dfce; background:#f0fdf7; color:#245d48; }
    .cmp-notice ul { margin:7px 0 0 20px; padding:0; }
    .cmp-cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:14px; }
    .cmp-card { min-width:0; padding:17px; border:1px solid #e1ebe6; border-radius:15px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .cmp-card h2 { margin:0; color:#0b6a4a; font-size:1rem; overflow-wrap:anywhere; }
    .cmp-card-org { margin-top:4px; color:#64786e; font-size:.78rem; }
    .cmp-card-date { margin-top:3px; color:#64786e; font-size:.75rem; }
    .cmp-card-stats { display:grid; grid-template-columns:1fr 1fr; gap:9px; margin-top:15px; padding-top:12px; border-top:1px solid #edf3ef; }
    .cmp-stat-label { color:#64786e; font-size:.7rem; }
    .cmp-stat-value { margin-top:3px; color:#173e34; font-size:1.1rem; font-weight:850; font-variant-numeric:tabular-nums; }
    .cmp-rate-warning { display:block; margin-top:3px; color:#b42318; font-size:.68rem; font-weight:700; line-height:1.3; }
    .cmp-rate-warning-icon { color:#b42318; font-size:.8rem; font-weight:900; cursor:help; }
    .cmp-status { display:inline-flex; margin-top:12px; padding:4px 9px; border-radius:999px; font-size:.72rem; font-weight:850; }
    .cmp-panel { padding:19px; border:1px solid #e1ebe6; border-radius:15px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .cmp-panel h2 { margin:0; color:#173e34; font-size:1.02rem; }
    .cmp-intro { margin:4px 0 16px; color:#64786e; font-size:.83rem; }
    .cmp-table-wrap { min-width:0; max-width:100%; overflow-x:auto; overflow-y:hidden; overscroll-behavior-x:contain; }
    .cmp-table { display:table !important; width:100%; min-width:700px; max-width:none !important; border-collapse:collapse; }
    .cmp-table th { padding:11px 13px; color:#52665d; border-bottom:1px solid #dfeae5; font-size:.72rem; font-weight:850; letter-spacing:.04em; text-align:left; text-transform:uppercase; white-space:nowrap; }
    .cmp-table td { padding:12px 13px; color:#243d33; border-bottom:1px solid #f0f4f2; font-size:.86rem; vertical-align:top; }
    .cmp-table tr:last-child td { border-bottom:0; }
    .cmp-number { color:#123f33; font-weight:850; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .cmp-bar-list { display:grid; gap:14px; }
    .cmp-bar-row { display:grid; grid-template-columns:minmax(150px,1fr) minmax(100px,2fr) 140px; align-items:center; gap:10px; }
    .cmp-bar-label { color:#334e43; font-size:.82rem; line-height:1.3; }
    .cmp-bar-track { height:10px; overflow:hidden; border-radius:999px; background:#e8f1ed; }
    .cmp-bar-fill { height:100%; border-radius:inherit; background:linear-gradient(90deg,#0b6a4a,#35c98e); }
    .cmp-bar-value { display:flex; justify-content:flex-end; color:#123f33; font-size:.8rem; font-weight:850; text-align:right; }
    .cmp-empty { padding:26px 8px; color:#64786e; text-align:center; font-size:.86rem; }
    .cmp-back { display:inline-flex; align-items:center; gap:7px; color:#0b6a4a; font-size:.86rem; font-weight:800; text-decoration:none; }
    .cmp-back:hover { text-decoration:underline; }
    @media (max-width:700px) { .cmp-hero,.cmp-panel { padding:15px; } .cmp-bar-row { grid-template-columns:1fr 1.2fr 125px; gap:7px; } }
</style>

<div class="cmp-page">
    <div class="cmp-crumbs">
        <a class="cmp-back" href="{{ route('evaluation_results.index', $backQuery) }}"><x-ui-icon name="arrow-left" :size="16" /> Back to Evaluation Results</a>
        <span aria-hidden="true">›</span>
        <span>Comparison</span>
    </div>

    <section class="cmp-hero">
        <h1>Compare Activity Evaluations</h1>
        <p>{{ $comparison['activities']->count() }} activities selected. Overall ratings, response coverage, and compatible criterion results are calculated from valid stored responses.</p>
    </section>

    @if($comparison['criteriaCompatible'])
        <div class="cmp-notice is-compatible"><strong>Criterion instruments are compatible.</strong> Criterion-level comparison is available using the shared 1–5 evaluation scale.</div>
    @else
        <div class="cmp-notice"><strong>Criterion instruments differ.</strong> Overall ratings and response rates remain comparable, but criterion-level comparison is hidden to avoid misleading results.</div>
    @endif
    @if($comparison['customQuestionsCompatible'] === false || $comparison['notices'])
        <div class="cmp-notice">
            <strong>Comparison notes</strong>
            <ul>
                @foreach($comparison['notices'] as $notice)<li>{{ $notice }}</li>@endforeach
            </ul>
        </div>
    @endif

    <section class="cmp-cards" aria-label="Compared activities">
        @foreach($comparison['activities'] as $activity)
            @php [$statusBackground, $statusColor] = $statusMeta[$activity['status']] ?? ['#f1f5f9', '#475569']; @endphp
            <article class="cmp-card">
                <h2>{{ $activity['title'] }}</h2>
                <div class="cmp-card-org">{{ $activity['organization'] }}</div>
                <div class="cmp-card-date">{{ $activity['date']?->format('M j, Y') ?: 'Date unavailable' }}</div>
                <div class="cmp-card-stats">
                    <div><div class="cmp-stat-label">Average rating</div><div class="cmp-stat-value"><x-rating-stars compact :value="$activity['average']" label="Activity average rating" /></div></div>
                    <div><div class="cmp-stat-label">Responses</div><div class="cmp-stat-value">{{ $activity['responses'] }}</div></div>
                    <div>
                        <div class="cmp-stat-label">Response rate</div>
                        <div class="cmp-stat-value">
                            {{ $formatRate($activity['response_rate']) }}
                            @if($activity['response_rate_exceeded'])
                                <span class="cmp-rate-warning">{{ $activity['beneficiary_responses'] }} beneficiary responses for {{ $activity['eligible'] }} eligible; review counts.</span>
                            @endif
                        </div>
                    </div>
                    <div><div class="cmp-stat-label">Eligible</div><div class="cmp-stat-value">{{ $activity['eligible'] ?? 'N/A' }}</div></div>
                </div>
                <span class="cmp-status" style="background:{{ $statusBackground }}; color:{{ $statusColor }}">{{ $activity['status_label'] }}</span>
            </article>
        @endforeach
    </section>

    <section class="cmp-panel">
        <h2>Overall performance comparison</h2>
        <p class="cmp-intro">Participant satisfaction is represented by each activity's average valid rating.</p>
        <div class="cmp-bar-list">
            @foreach($comparison['activities'] as $activity)
                <div class="cmp-bar-row">
                    <div class="cmp-bar-label">{{ \Illuminate\Support\Str::limit($activity['title'], 48) }}</div>
                    <div class="cmp-bar-track"><div class="cmp-bar-fill" style="width:{{ $activity['average'] === null ? 0 : min(100, ($activity['average'] / 5) * 100) }}%"></div></div>
                    <div class="cmp-bar-value"><x-rating-stars compact :value="$activity['average']" label="Activity average rating" /></div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="cmp-panel">
        <h2>Activity comparison table</h2>
        <p class="cmp-intro">All selected activities remain visible even when a metric is unavailable.</p>
        <div class="cmp-table-wrap">
            <table class="cmp-table">
                <thead><tr><th>Activity</th><th>Organization</th><th>Date</th><th>Responses</th><th>Response rate</th><th>Average rating</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($comparison['activities'] as $activity)
                        <tr>
                            <td><strong>{{ $activity['title'] }}</strong></td>
                            <td>{{ $activity['organization'] }}</td>
                            <td>{{ $activity['date']?->format('M j, Y') ?: 'N/A' }}</td>
                            <td class="cmp-number">{{ $activity['responses'] }}</td>
                            <td class="cmp-number">
                                {{ $formatRate($activity['response_rate']) }}
                                @if($activity['response_rate_exceeded'])
                                    <span class="cmp-rate-warning-icon" role="img" aria-label="Beneficiary responses exceed eligible count" title="{{ $activity['beneficiary_responses'] }} beneficiary responses for {{ $activity['eligible'] }} eligible respondents; review the counts.">!</span>
                                @endif
                            </td>
                            <td class="cmp-number"><x-rating-stars compact :value="$activity['average']" label="Activity average rating" /></td>
                            <td>{{ $activity['status_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($comparison['criteriaCompatible'])
        <section class="cmp-panel">
            <h2>Rating by compatible evaluation criterion</h2>
            <p class="cmp-intro">Only criteria present in the same stored instrument are compared.</p>
            @if($comparison['criteria']->isEmpty())
                <div class="cmp-empty">No criterion ratings are available for the selected activities.</div>
            @else
                <div class="cmp-table-wrap">
                    <table class="cmp-table">
                        <thead><tr><th>Criterion</th><th>Respondent type</th>@foreach($comparison['activities'] as $activity)<th>{{ \Illuminate\Support\Str::limit($activity['title'], 28) }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach($comparison['criteria'] as $criterion)
                                <tr>
                                    <td><strong>{{ $criterion['label'] }}</strong></td>
                                    <td>{{ $criterion['respondent_type'] === 'implementer' ? 'Volunteer / implementer' : 'Beneficiary' }}</td>
                                    @foreach($criterion['values'] as $value)<td class="cmp-number">{{ $formatAverage($value) }}</td>@endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</div>

@endsection
