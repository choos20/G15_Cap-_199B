@extends('layouts.admin')

@section('title', 'Activity Evaluation Results and Analytics')
@section('subtitle', 'Interactive monitoring of completed activity evaluations')

@php
    $statusMeta = [
        'not_started' => ['Not started', '#f1f5f9', '#475569'],
        'encoding' => ['Encoding in progress', '#fffbeb', '#92400e'],
        'correction' => ['Reopened for correction', '#fff7ed', '#9a3412'],
        'submitted' => ['Submitted', '#ecfdf5', '#065f46'],
    ];
    $formatAverage = fn ($value) => $value === null ? 'N/A' : number_format((float) $value, 2).' / 5';
    $formatRate = fn ($value) => $value === null ? 'N/A' : number_format((float) $value, 1).'%';
    $formatCount = fn ($value) => $value === null ? 'N/A' : number_format((int) $value);
    $maxDistribution = max(1, max($dashboard['ratingDistribution']));
    $maxMonthly = max(1, (int) $dashboard['monthlyTrend']->max('responses'));
    $maxOrganization = max(1, (float) $dashboard['organizationAverages']->max('average'));
    $selectedComparisonIds = collect((array) request()->query('activities', []))->map(fn ($id) => (int) $id)->all();
    $hasFilters = collect($filters)->except(['ay', 'term', 'start', 'end', 'sort', 'direction'])->contains(fn ($value) => $value !== null && $value !== '');
    $quickBaseQuery = request()->except([
        'page',
        'status',
        'average_rating_min',
        'average_rating_max',
        'response_rate_min',
        'response_rate_max',
        'rating_min',
        'rating_max',
    ]);
    $quickFilters = [
        [
            'label' => 'All activities',
            'query' => [],
            'active' => ! $filters['status'] && $filters['average_rating_min'] === null && $filters['average_rating_max'] === null && $filters['response_rate_min'] === null && $filters['response_rate_max'] === null,
        ],
        ['label' => 'Needs evaluation', 'query' => ['status' => 'not_started'], 'active' => $filters['status'] === 'not_started'],
        ['label' => 'Encoding in progress', 'query' => ['status' => 'encoding'], 'active' => $filters['status'] === 'encoding'],
        ['label' => 'Correction needed', 'query' => ['status' => 'correction'], 'active' => $filters['status'] === 'correction'],
        ['label' => 'Completed', 'query' => ['status' => 'submitted'], 'active' => $filters['status'] === 'submitted'],
        ['label' => 'Low rating (≤ 3)', 'query' => ['average_rating_max' => 3], 'active' => $filters['average_rating_max'] === 3.0 && $filters['average_rating_min'] === null],
    ];
    if ($filters['respondent_type'] !== 'implementer') {
        $quickFilters[] = [
            'label' => 'Low response (≤ 50%)',
            'query' => ['response_rate_max' => 50],
            'active' => $filters['response_rate_max'] === 50.0 && $filters['response_rate_min'] === null,
        ];
    }
    $sortUrl = function (string $sort) use ($filters): string {
        $query = request()->except('page');
        $query['sort'] = $sort;
        $query['direction'] = $filters['sort'] === $sort && $filters['direction'] === 'asc' ? 'desc' : 'asc';

        return route('evaluation_results.index', $query);
    };
    $sortMarker = fn (string $sort) => $filters['sort'] === $sort ? ($filters['direction'] === 'asc' ? '↑' : '↓') : '↕';
    $ratingMetrics = [
        'Overall average rating' => $dashboard['overallAverage'],
        'Beneficiary average rating' => $dashboard['beneficiaryAverage'],
        'Implementer average rating' => $dashboard['implementerAverage'],
    ];
@endphp

@section('content')

<style>
    .er-page { display:grid; width:100%; max-width:100%; min-width:0; gap:18px; }
    .er-page > * { min-width:0; max-width:100%; }
    .er-hero { display:flex; align-items:flex-start; justify-content:space-between; gap:20px; padding:24px; border:1px solid #ccecdf; border-radius:18px; background:linear-gradient(120deg,#f0fdf7 0%,#fff 68%); box-shadow:0 8px 24px rgba(11,42,42,.06); }
    .er-hero-copy { display:flex; gap:15px; align-items:flex-start; min-width:0; }
    .er-hero-icon { display:grid; place-items:center; width:48px; height:48px; flex:0 0 48px; border-radius:14px; background:#0b6a4a; color:#fff; box-shadow:0 8px 18px rgba(11,106,74,.2); }
    .er-hero h1 { margin:0; color:#123f33; font-size:clamp(1.25rem,2.5vw,1.7rem); line-height:1.2; }
    .er-hero p { margin:7px 0 0; color:#52665d; font-size:.95rem; max-width:760px; }
    .er-context { flex:0 0 auto; padding:9px 12px; border-radius:10px; background:#fff; border:1px solid #dcebe4; color:#356252; font-size:.78rem; font-weight:700; }
    .er-filter-card { overflow:hidden; border:1px solid #dce7e2; border-radius:15px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .er-filter-card summary { display:flex; align-items:center; justify-content:space-between; gap:15px; padding:15px 18px; color:#173e34; font-weight:800; cursor:pointer; list-style:none; }
    .er-filter-card summary::-webkit-details-marker { display:none; }
    .er-filter-card summary::after { content:'+'; font-size:1.25rem; color:#0b6a4a; }
    .er-filter-card[open] summary::after { content:'−'; }
    .er-filter-card[open] summary { border-bottom:1px solid #edf3ef; }
    .er-filter-summary { display:flex; align-items:center; gap:9px; min-width:0; }
    .er-filter-summary small { color:#52665d; font-weight:600; }
    .er-filter-form { display:grid; gap:13px; padding:17px 18px 18px; }
    .er-filter-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; }
    .er-field { display:grid; gap:5px; min-width:0; }
    .er-field label { margin:0; color:#475569; font-size:.8125rem; font-weight:600; letter-spacing:.03em; text-transform:uppercase; }
    .er-field input,.er-field select { width:100%; min-height:42px; padding:9px 11px; border:1px solid #dbe5e1; border-radius:9px; color:#0f172a; background:#fff; font:inherit; font-size:.9rem; }
    .er-field input:focus,.er-field select:focus { border-color:#12b886; box-shadow:0 0 0 3px rgba(18,184,134,.12); outline:0; }
    .er-filter-actions { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:9px; }
    .er-quick-filters { display:flex; align-items:center; flex-wrap:wrap; gap:8px; }
    .er-quick-label { color:#52665d; font-size:.8125rem; font-weight:600; letter-spacing:.03em; text-transform:uppercase; }
    .er-quick-chip { display:inline-flex; align-items:center; min-height:34px; padding:6px 11px; border:1px solid #d7e4dd; border-radius:999px; background:#fff; color:#315247; font-size:.875rem; font-weight:600; line-height:1.4; text-decoration:none; transition:background 160ms ease,border-color 160ms ease,color 160ms ease,transform 160ms ease; }
    .er-quick-chip:hover { border-color:#9ed7bf; background:#f0fdf7; color:#0b6a4a; transform:translateY(-1px); }
    .er-quick-chip.is-active { border-color:#0b6a4a; background:#0b6a4a; color:#fff; }
    .er-btn { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:40px; padding:8px 14px; border:1px solid #d7e4dd; border-radius:9px; background:#fff; color:#315247; font:inherit; font-size:.86rem; font-weight:800; text-decoration:none; cursor:pointer; }
    .er-btn:hover { border-color:#9ed7bf; background:#f0fdf7; }
    .er-btn-primary { border-color:#0b6a4a; background:#0b6a4a; color:#fff; }
    .er-btn-primary:hover { border-color:#09583e; background:#09583e; }
    .er-cards { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:13px; }
    .er-card { min-width:0; padding:16px; border:1px solid #e1ebe6; border-radius:14px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .er-card-label { min-height:37px; color:#52665d; font-size:.76rem; font-weight:800; line-height:1.35; }
    .er-card-value { margin-top:6px; color:#103d31; font-size:1.45rem; font-weight:850; line-height:1.1; font-variant-numeric:tabular-nums; }
    .er-card-note { margin-top:7px; color:#64786e; font-size:.73rem; line-height:1.35; }
    .er-grid-2 { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; min-width:0; max-width:100%; }
    .er-panel { min-width:0; padding:18px; border:1px solid #e1ebe6; border-radius:15px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .er-panel h2 { margin:0; color:#173e34; font-size:1rem; }
    .er-panel-intro { margin:4px 0 16px; color:#64786e; font-size:.83rem; }
    .er-bars { display:grid; gap:12px; }
    .er-bar-row { display:grid; grid-template-columns:minmax(125px,1fr) minmax(90px,2fr) 140px; align-items:center; gap:10px; }
    .er-bar-label { color:#334e43; font-size:.82rem; line-height:1.3; }
    .er-bar-label small { color:#64786e; font-size:.7rem; }
    .er-bar-track { height:9px; overflow:hidden; border-radius:999px; background:#e8f1ed; }
    .er-bar-fill { height:100%; border-radius:inherit; background:linear-gradient(90deg,#0b6a4a,#35c98e); }
    .er-bar-value { display:flex; justify-content:flex-end; color:#123f33; font-size:.8rem; font-weight:800; text-align:right; font-variant-numeric:tabular-nums; }
    .er-bar-rating { min-width:0; }
    .er-empty { padding:20px 8px; color:#64786e; font-size:.86rem; text-align:center; }
    .er-trend { display:flex; align-items:flex-end; gap:8px; min-height:170px; padding:4px 0 0; overflow-x:auto; }
    .er-trend-item { display:grid; flex:1 0 54px; align-content:end; justify-items:center; gap:6px; min-height:150px; }
    .er-trend-bar { width:28px; min-height:4px; border-radius:7px 7px 2px 2px; background:#13b886; }
    .er-trend-value { color:#173e34; font-size:.74rem; font-weight:800; }
    .er-trend-label { color:#64786e; font-size:.68rem; white-space:nowrap; transform:rotate(-30deg); transform-origin:top center; margin-top:5px; }
    .er-status-list { display:grid; gap:10px; }
    .er-status-row { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:9px 0; border-bottom:1px solid #eef3f0; }
    .er-status-row:last-child { border-bottom:0; }
    .er-status-count { color:#123f33; font-weight:850; font-variant-numeric:tabular-nums; }
    .er-status-pill { display:inline-flex; padding:4px 9px; border-radius:999px; font-size:.74rem; font-weight:800; }
    .er-table-wrap { min-width:0; max-width:100%; overflow-x:auto; overflow-y:hidden; overscroll-behavior-x:contain; border:1px solid #e1ebe6; border-radius:15px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .er-table-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:18px; border-bottom:1px solid #edf3ef; }
    .er-table-head h2 { margin:0; color:#173e34; font-size:1rem; }
    .er-table-head p { margin:4px 0 0; color:#64786e; font-size:.82rem; }
    .er-table { display:table !important; width:100%; min-width:980px; max-width:none !important; border-collapse:collapse; }
    .er-table th { padding:11px 13px; color:#52665d; border-bottom:1px solid #dfeae5; font-size:.72rem; font-weight:850; letter-spacing:.04em; text-align:left; text-transform:uppercase; white-space:nowrap; }
    .er-sort-link { display:inline-flex; align-items:center; gap:5px; color:inherit; text-decoration:none; }
    .er-sort-link:hover { color:#0b6a4a; }
    .er-sort-marker { color:#0b6a4a; font-size:.85rem; }
    .er-table td { padding:13px; color:#243d33; border-bottom:1px solid #f0f4f2; font-size:.86rem; vertical-align:top; }
    .er-table tr:last-child td { border-bottom:0; }
    .er-table tr:hover td { background:#fbfefc; }
    .er-activity-title { color:#0b6a4a; font-weight:800; }
    .er-muted { margin-top:3px; color:#64786e; font-size:.76rem; }
    .er-number { color:#123f33; font-weight:800; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .er-link { color:#0b6a4a; font-weight:800; text-decoration:none; white-space:nowrap; }
    .er-link:hover { text-decoration:underline; }
    .er-export { position:relative; flex:0 0 auto; }
    .er-export summary { display:inline-flex; align-items:center; gap:7px; min-height:39px; padding:8px 13px; border:1px solid #d7e4dd; border-radius:9px; background:#fff; color:#315247; font-size:.84rem; font-weight:850; cursor:pointer; list-style:none; }
    .er-export summary::-webkit-details-marker { display:none; }
    .er-export summary::after { content:'⌄'; font-size:1rem; }
    .er-export[open] summary::after { content:'⌃'; }
    .er-export-menu { position:absolute; right:0; z-index:20; display:grid; min-width:190px; margin-top:7px; padding:6px; border:1px solid #dcebe4; border-radius:11px; background:#fff; box-shadow:0 14px 30px rgba(15,23,42,.14); }
    .er-export-menu a { padding:9px 10px; border-radius:7px; color:#315247; font-size:.82rem; font-weight:700; text-decoration:none; white-space:nowrap; }
    .er-export-menu a:hover { background:#f0fdf7; color:#0b6a4a; }
    .er-pagination { padding:0 18px 18px; }
    .er-compare-card { display:grid; gap:14px; padding:18px; border:1px solid #ccecdf; border-radius:15px; background:linear-gradient(120deg,#f0fdf7 0%,#fff 70%); box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .er-compare-card h2 { margin:0; color:#173e34; font-size:1rem; }
    .er-compare-card p { margin:4px 0 0; color:#52665d; font-size:.84rem; }
    .er-compare-form { display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap; }
    .er-compare-field { display:grid; flex:1 1 420px; gap:5px; min-width:0; }
    .er-compare-field label { margin:0; color:#475569; font-size:.76rem; font-weight:800; letter-spacing:.03em; text-transform:uppercase; }
    .er-compare-field select { width:100%; min-height:44px; padding:9px 11px; border:1px solid #dbe5e1; border-radius:9px; color:#0f172a; background:#fff; font:inherit; font-size:.9rem; }
    .er-compare-help { color:#64786e; font-size:.76rem; }
    @media (max-width:1200px) { .er-cards { grid-template-columns:repeat(3,minmax(0,1fr)); } .er-filter-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    @media (max-width:800px) { .er-hero { flex-direction:column; } .er-grid-2 { grid-template-columns:1fr; } .er-filter-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:560px) { .er-cards { grid-template-columns:repeat(2,minmax(0,1fr)); } .er-filter-grid { grid-template-columns:1fr; } .er-hero { padding:18px; } .er-panel,.er-table-head { padding:15px; } .er-card { padding:13px; } .er-card-value { font-size:1.22rem; } .er-bar-row { grid-template-columns:1fr 1.2fr 125px; gap:7px; } }
</style>

<div class="er-page">
    <section class="er-hero">
        <div class="er-hero-copy">
            <div class="er-hero-icon"><x-ui-icon name="chart" :size="25" /></div>
            <div>
                <h1>Activity Evaluation Results and Analytics</h1>
                <p>Review evaluation progress, response coverage, and rating patterns using the existing ProjectLink evaluation records.</p>
            </div>
        </div>
        <div class="er-context">Separate from formal Reports</div>
    </section>

    <nav class="er-quick-filters" aria-label="Quick evaluation filters">
        <span class="er-quick-label">Quick filters</span>
        @foreach($quickFilters as $quickFilter)
            @php
                $quickQuery = array_merge($quickBaseQuery, $quickFilter['query']);
            @endphp
            <a class="er-quick-chip{{ $quickFilter['active'] ? ' is-active' : '' }}" href="{{ route('evaluation_results.index', $quickQuery) }}">
                {{ $quickFilter['label'] }}
            </a>
        @endforeach
    </nav>

    <details class="er-filter-card" @if($hasFilters || $filters['ay'] !== 'all' || $filters['term']) open @endif>
        <summary>
            <span class="er-filter-summary">Filter evaluation results <small>Academic period, activity, status, respondent group, average rating, and response rate</small></span>
        </summary>
        <form method="GET" action="{{ route('evaluation_results.index') }}" class="er-filter-form" data-print-options-filter-form>
            <div class="er-filter-grid">
                <div class="er-field">
                    <label for="er-q">Search</label>
                    <input id="er-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Activity or organization">
                </div>
                <div class="er-field">
                    <label for="er-ay">Academic year</label>
                    <select id="er-ay" name="ay">
                        <option value="all" @selected($filters['ay'] === 'all')>All academic years</option>
                        @foreach($options['academicYears'] as $academicYear)
                            <option value="{{ $academicYear }}" @selected($filters['ay'] === $academicYear)>A.Y. {{ $academicYear }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-term">Semester</label>
                    <select id="er-term" name="term" @disabled($filters['ay'] === 'all')>
                        <option value="">All semesters</option>
                        @foreach(\App\Support\AcademicPeriod::TERMS as $termKey => $termLabel)
                            <option value="{{ $termKey }}" @selected($filters['term'] === $termKey)>{{ $termLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-college">College / department</label>
                    <select id="er-college" name="college">
                        <option value="">All colleges / departments</option>
                        @foreach($options['colleges'] as $college)
                            <option value="{{ $college }}" @selected($filters['college'] === $college)>{{ $college }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-initiator">Project initiator</label>
                    <select id="er-initiator" name="initiator">
                        <option value="">All initiators</option>
                        @foreach($options['initiators'] as $initiator)
                            <option value="{{ $initiator->id }}" @selected((string) $filters['initiator'] === (string) $initiator->id)>{{ $initiator->organization_name ?: $initiator->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-category">Activity category</label>
                    <select id="er-category" name="category">
                        <option value="">All categories</option>
                        @foreach($options['categories'] as $category)
                            <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-status">Evaluation status</label>
                    <select id="er-status" name="status">
                        <option value="">All statuses</option>
                        @foreach($options['statuses'] as $statusKey => $statusLabel)
                            <option value="{{ $statusKey }}" @selected($filters['status'] === $statusKey)>{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-respondent">Respondent type</label>
                    <select id="er-respondent" name="respondent_type">
                        <option value="">All respondent types</option>
                        <option value="beneficiary" @selected($filters['respondent_type'] === 'beneficiary')>Beneficiary</option>
                        <option value="implementer" @selected($filters['respondent_type'] === 'implementer')>Volunteer / implementer</option>
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-from">Activity date from</label>
                    <input id="er-from" type="date" name="from" value="{{ $filters['from'] }}">
                </div>
                <div class="er-field">
                    <label for="er-to">Activity date to</label>
                    <input id="er-to" type="date" name="to" value="{{ $filters['to'] }}">
                </div>
                <div class="er-field">
                    <label for="er-rating-min">Minimum average rating</label>
                    <select id="er-rating-min" name="average_rating_min">
                        <option value="">Any minimum</option>
                        @foreach($options['averageRatingThresholds'] as $rating)
                            <option value="{{ $rating }}" @selected((string) $filters['average_rating_min'] === (string) $rating)>{{ number_format($rating, 1) }} / 5</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-rating-max">Maximum average rating</label>
                    <select id="er-rating-max" name="average_rating_max">
                        <option value="">Any maximum</option>
                        @foreach($options['averageRatingThresholds'] as $rating)
                            <option value="{{ $rating }}" @selected((string) $filters['average_rating_max'] === (string) $rating)>{{ number_format($rating, 1) }} / 5</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-response-rate-min">Minimum beneficiary response rate</label>
                    <select id="er-response-rate-min" name="response_rate_min" data-response-rate-filter @disabled($filters['respondent_type'] === 'implementer')>
                        <option value="">Any minimum</option>
                        @foreach($options['responseRateThresholds'] as $rate)
                            <option value="{{ $rate }}" @selected((string) $filters['response_rate_min'] === (string) $rate)>{{ $rate }}%</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-response-rate-max">Maximum beneficiary response rate</label>
                    <select id="er-response-rate-max" name="response_rate_max" data-response-rate-filter @disabled($filters['respondent_type'] === 'implementer')>
                        <option value="">Any maximum</option>
                        @foreach($options['responseRateThresholds'] as $rate)
                            <option value="{{ $rate }}" @selected((string) $filters['response_rate_max'] === (string) $rate)>{{ $rate }}%</option>
                        @endforeach
                    </select>
                    <small style="color:#64786e;font-size:.72rem">Not available for implementer-only scope.</small>
                </div>
                <div class="er-field">
                    <label for="er-sort">Sort results by</label>
                    <select id="er-sort" name="sort">
                        @foreach($options['sorts'] as $sortKey => $sortLabel)
                            <option value="{{ $sortKey }}" @selected($filters['sort'] === $sortKey)>{{ $sortLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="er-field">
                    <label for="er-direction">Sort direction</label>
                    <select id="er-direction" name="direction">
                        <option value="desc" @selected($filters['direction'] === 'desc')>Descending / newest first</option>
                        <option value="asc" @selected($filters['direction'] === 'asc')>Ascending / oldest first</option>
                    </select>
                </div>
            </div>
            <div class="er-filter-actions">
                <a class="er-btn" href="{{ route('evaluation_results.index') }}">Reset filters</a>
                <button class="er-btn er-btn-primary" type="submit">Apply filters</button>
            </div>
        </form>
    </details>

    <section class="er-cards" aria-label="Evaluation summary">
        @foreach([
            ['Activities in scope', $dashboard['totalActivities'], 'Completed approved activities matching the filters'],
            ['Evaluated activities', $dashboard['evaluatedActivities'], 'Activities with responses or a submitted batch'],
            ['Beneficiary responses', $formatCount($dashboard['beneficiaryResponseCount']), 'Valid beneficiary forms in scope'],
            [$dashboard['responseRateLabel'], $formatRate($dashboard['responseRate']), $dashboard['eligibleRespondents'] ? 'Based on '.$dashboard['eligibleRespondents'].' stored eligible respondents' : 'N/A until an eligible count is recorded'],
            ['Implementer responses', $formatCount($dashboard['implementerResponseCount']), 'Volunteer / implementer forms in scope'],
            ['Overall average rating', $formatAverage($dashboard['overallAverage']), 'Based on the selected respondent scope'],
            ['Beneficiary average rating', $formatAverage($dashboard['beneficiaryAverage']), 'Valid beneficiary 1–5 ratings'],
            ['Implementer average rating', $formatAverage($dashboard['implementerAverage']), 'Valid volunteer / implementer 1–5 ratings'],
            ['Completed evaluations', $dashboard['completedEvaluations'], 'Submitted evaluation batches'],
            ['Pending / incomplete', $dashboard['pendingEvaluations'], 'Not started, encoding, or reopened'],
        ] as [$label, $value, $note])
            <article class="er-card">
                <div class="er-card-label">{{ $label }}</div>
                <div class="er-card-value">
                    @if(array_key_exists($label, $ratingMetrics))
                        <x-rating-stars :value="$ratingMetrics[$label]" :label="$label" />
                    @else
                        {{ $value }}
                    @endif
                </div>
                <div class="er-card-note">{{ $note }}</div>
            </article>
        @endforeach
    </section>

    <div class="er-grid-2">
        <section class="er-panel">
            <h2>Average rating by evaluation criterion</h2>
            <p class="er-panel-intro">Only submitted 1–5 scores are averaged; unanswered items are not treated as zero.</p>
            @if($dashboard['criterionAverages']->isEmpty())
                <div class="er-empty">No criterion ratings match the selected filters.</div>
            @else
                <div class="er-bars">
                    @foreach($dashboard['criterionAverages'] as $criterion)
                        <div class="er-bar-row">
                            <div class="er-bar-label">{{ $criterion['label'] }}<br><small>{{ $criterion['respondent_type'] === 'implementer' ? 'Volunteer / implementer' : 'Beneficiary' }}</small></div>
                            <div class="er-bar-track"><div class="er-bar-fill" style="width:{{ min(100, ($criterion['average'] / 5) * 100) }}%"></div></div>
                            <div class="er-bar-value er-bar-rating"><x-rating-stars compact :value="$criterion['average']" :label="$criterion['label'].' average rating'" /></div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="er-panel">
            <h2>Rating distribution</h2>
            <p class="er-panel-intro">Distribution of recorded criterion scores across the filtered results.</p>
            <div class="er-bars">
                @foreach($dashboard['ratingDistribution'] as $rating => $count)
                    <div class="er-bar-row">
                        <div class="er-bar-label">{{ $rating }} / 5 · {{ \App\Models\EvaluationCriterion::SCALE[$rating] }}</div>
                        <div class="er-bar-track"><div class="er-bar-fill" style="width:{{ ($count / $maxDistribution) * 100 }}%; background:{{ $rating >= 4 ? '#13b886' : ($rating === 3 ? '#f59e0b' : '#ef6a6a') }}"></div></div>
                            <div class="er-bar-value">{{ $count }}</div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="er-grid-2">
        <section class="er-panel">
            <h2>Evaluation response trend</h2>
            <p class="er-panel-intro">Recorded responses grouped by completed activity month.</p>
            @if($dashboard['monthlyTrend']->isEmpty())
                <div class="er-empty">No response trend is available for this selection.</div>
            @else
                <div class="er-trend" aria-label="Monthly response trend">
                    @foreach($dashboard['monthlyTrend'] as $month)
                        <div class="er-trend-item" title="{{ $month['label'] }}: {{ $month['responses'] }} responses">
                            <div class="er-trend-value">{{ $month['responses'] }}</div>
                            <div class="er-trend-bar" style="height:{{ max(4, ($month['responses'] / $maxMonthly) * 105) }}px"></div>
                            <div class="er-trend-label">{{ $month['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="er-panel">
            <h2>Evaluation status</h2>
            <p class="er-panel-intro">Status is derived from the evaluation batch and response records.</p>
            <div class="er-status-list">
                @foreach($options['statuses'] as $statusKey => $statusLabel)
                    @php [$label, $background, $color] = $statusMeta[$statusKey]; @endphp
                    <div class="er-status-row">
                        <span class="er-status-pill" style="background:{{ $background }}; color:{{ $color }}">{{ $label }}</span>
                        <span class="er-status-count">{{ $dashboard['statusCounts'][$statusKey] ?? 0 }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="er-grid-2">
        <section class="er-panel">
            <h2>Average ratings by organization or department</h2>
            <p class="er-panel-intro">Organizations are identified from the activity creator account.</p>
            @if($dashboard['organizationAverages']->isEmpty())
                <div class="er-empty">No organization-level ratings match the selected filters.</div>
            @else
                <div class="er-bars">
                    @foreach($dashboard['organizationAverages'] as $organization)
                        <div class="er-bar-row">
                            <div class="er-bar-label">{{ $organization['organization'] }}</div>
                            <div class="er-bar-track"><div class="er-bar-fill" style="width:{{ min(100, ($organization['average'] / $maxOrganization) * 100) }}%"></div></div>
                            <div class="er-bar-value er-bar-rating"><x-rating-stars compact :value="$organization['average']" label="Organization average rating" /></div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="er-panel">
            <h2>Activity performance comparison</h2>
            <p class="er-panel-intro">Highest average ratings with at least one recorded response.</p>
            @if($dashboard['topActivities']->isEmpty())
                <div class="er-empty">No comparable activity ratings match the selected filters.</div>
            @else
                <div class="er-bars">
                    @foreach($dashboard['topActivities'] as $activity)
                        <div class="er-bar-row">
                            <div class="er-bar-label">{{ \Illuminate\Support\Str::limit($activity['title'], 42) }}<br><small>{{ $activity['organization'] }}</small></div>
                            <div class="er-bar-track"><div class="er-bar-fill" style="width:{{ min(100, ($activity['average'] / 5) * 100) }}%"></div></div>
                            <div class="er-bar-value er-bar-rating"><x-rating-stars compact :value="$activity['average']" label="Activity average rating" /></div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section class="er-compare-card">
        <div>
            <h2>Compare activities</h2>
            <p>Select two to four response-bearing activities from the current filtered scope. Overall ratings and response rates are always compared; criterion-level results are shown only when the stored criteria are compatible.</p>
        </div>
        @if($comparisonCandidates->isEmpty())
            <div class="er-empty" style="padding:12px 8px">No response-bearing activities are available for comparison under the current filters.</div>
        @else
            <form method="GET" action="{{ route('evaluation_results.compare') }}" class="er-compare-form">
                @foreach(['q', 'ay', 'term', 'from', 'to', 'college', 'initiator', 'category', 'status', 'respondent_type', 'average_rating_min', 'average_rating_max', 'response_rate_min', 'response_rate_max', 'sort', 'direction'] as $filterKey)
                    @if($filters[$filterKey] !== null && $filters[$filterKey] !== '')
                        <input type="hidden" name="{{ $filterKey }}" value="{{ $filters[$filterKey] }}">
                    @endif
                @endforeach
                <div class="er-compare-field">
                    <label for="er-compare-activities">Activities to compare</label>
                    <select id="er-compare-activities" name="activities[]" multiple size="4" required aria-describedby="er-compare-help">
                        @foreach($comparisonCandidates as $candidate)
                            <option value="{{ $candidate->id }}" @selected(in_array((int) $candidate->id, $selectedComparisonIds, true))>
                                {{ $candidate->title }} — {{ $candidate->creator?->organization_name ?: $candidate->creator?->name ?: 'Unknown' }}{{ $candidate->event_date ? ' · '.$candidate->event_date->format('M j, Y') : '' }}
                            </option>
                        @endforeach
                    </select>
                    <span id="er-compare-help" class="er-compare-help">Hold Ctrl/Cmd to select multiple activities. Maximum 4.</span>
                </div>
                <button class="er-btn er-btn-primary" type="submit">Compare selected</button>
            </form>
        @endif
    </section>

    <section class="er-table-wrap">
        <div class="er-table-head">
            <div>
                <h2>Activity evaluation results</h2>
                <p>{{ $activities->total() }} activities match the current filters. Results are paginated at 10 records per page.</p>
            </div>
            <details class="er-export">
                <summary>Export</summary>
                <div class="er-export-menu">
                    <a href="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'csv'])) }}" data-print-options-trigger data-print-options-action="csv" data-print-options-csv-url="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'csv'])) }}" data-print-options-print-url="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'print'])) }}">Download CSV</a>
                    <a href="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'docx'])) }}">Download Word (.docx)</a>
                    <a href="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'pdf'])) }}">Download PDF</a>
                    <a href="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}">Download Excel (.xlsx)</a>
                    <a href="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'print'])) }}" data-print-options-trigger data-print-options-action="print" data-print-options-csv-url="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'csv'])) }}" data-print-options-print-url="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'print'])) }}">Print results</a>
                </div>
            </details>
        </div>
        @if($activities->isEmpty())
            <div class="er-empty" style="padding:52px 20px">
                <strong>No activity evaluation results found.</strong><br>
                Try resetting the filters or record an evaluation batch for a completed approved activity.
            </div>
        @else
            <div style="overflow:auto">
                <table class="er-table">
                    <thead>
                        <tr>
                            <th><a class="er-sort-link" href="{{ $sortUrl('title') }}">Activity title <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('title') }}</span></a></th>
                            <th><a class="er-sort-link" href="{{ $sortUrl('organization') }}">Organizing office / organization <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('organization') }}</span></a></th>
                            <th><a class="er-sort-link" href="{{ $sortUrl('date') }}">Activity date <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('date') }}</span></a></th>
                            <th>Eligible respondents</th>
                            <th><a class="er-sort-link" href="{{ $sortUrl('responses') }}">Responses <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('responses') }}</span></a></th>
                            <th><a class="er-sort-link" href="{{ $sortUrl('response_rate') }}">Response rate<br><small>{{ $dashboard['responseRateLabel'] }}</small> <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('response_rate') }}</span></a></th>
                            <th><a class="er-sort-link" href="{{ $sortUrl('average') }}">Average rating <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('average') }}</span></a></th>
                            <th><a class="er-sort-link" href="{{ $sortUrl('status') }}">Status <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('status') }}</span></a></th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activities as $activity)
                            @php
                                $evaluation = $activity->evaluation;
                                $rowType = $filters['respondent_type'];
                                $eligible = $rowType === 'implementer' ? null : $evaluation?->expected_beneficiaries;
                                $responses = $rowType === 'implementer'
                                    ? ($evaluation?->implementer_responses_count ?? 0)
                                    : ($rowType === 'beneficiary' ? ($evaluation?->beneficiary_responses_count ?? 0) : ($evaluation?->responses_count ?? 0));
                                [$statusLabel, $statusBackground, $statusColor] = $statusMeta[$activity->evaluation_status];
                            @endphp
                            <tr>
                                <td><div class="er-activity-title">{{ $activity->title }}</div><div class="er-muted">{{ $activity->category ?: 'Uncategorized' }}</div></td>
                                <td><div>{{ $activity->creator?->organization_name ?: $activity->creator?->name ?: 'Unknown' }}</div><div class="er-muted">{{ $activity->creator?->org_college ?: $activity->creator?->affiliation ?: role_label($activity->creator?->role) }}</div></td>
                                <td class="er-number">{{ $activity->event_date?->format('M j, Y') ?: 'N/A' }}</td>
                                <td class="er-number">{{ $eligible ?? 'N/A' }}</td>
                                <td class="er-number">{{ $responses }}</td>
                                <td class="er-number">{{ $formatRate($activity->response_rate) }}</td>
                                <td class="er-number">{{ $formatAverage($activity->overall_average) }}</td>
                                <td><span class="er-status-pill" style="background:{{ $statusBackground }}; color:{{ $statusColor }}">{{ $statusLabel }}</span></td>
                                <td>
                                    @if($evaluation)
                                        <a class="er-link" href="{{ route('evaluation_results.show', array_merge(['announcement' => $activity], request()->query())) }}">View results</a>
                                    @else
                                        <span class="er-muted" style="white-space:nowrap">No batch yet</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="er-pagination">{{ $activities->links('partials.pagination') }}</div>
        @endif
    </section>
    <x-print-options-dialog report-key="evaluation-results.overview" :role="auth()->user()->role" />
</div>

<script>
    (() => {
        const respondentFilter = document.getElementById('er-respondent');
        const responseRateFilters = Array.from(document.querySelectorAll('[data-response-rate-filter]'));
        if (!respondentFilter || responseRateFilters.length === 0) return;

        const syncResponseRateFilters = () => {
            const disabled = respondentFilter.value === 'implementer';
            responseRateFilters.forEach((field) => {
                field.disabled = disabled;
                if (disabled) field.value = '';
            });
        };

        respondentFilter.addEventListener('change', syncResponseRateFilters);
        syncResponseRateFilters();
    })();
</script>

@endsection
