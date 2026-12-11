@extends('layouts.admin')

@section('title', 'Activity Evaluation Results and Analytics')
@section('subtitle', 'Interactive monitoring of completed activity evaluations')

@php
    $statusMeta = [
        'not_started' => ['Not started', '#fee2e2', '#b91c1c'],
        'encoding' => ['Encoding in progress', '#fffbeb', '#92400e'],
        'correction' => ['For revision', '#fff7ed', '#9a3412'],
        'submitted' => ['Submitted — awaiting review', '#eff6ff', '#1d4ed8'],
        'completed' => ['Completed', '#ecfdf5', '#065f46'],
    ];
    $formatAverage = fn ($value) => $value === null ? 'N/A' : number_format((float) $value, 2).' / 5';
    $formatRate = fn ($value) => $value === null ? 'N/A' : number_format((float) $value, 1).'%';
    $formatCount = fn ($value) => $value === null ? 'N/A' : number_format((int) $value);
    $countUpMeta = function ($value) {
        $text = trim((string) $value);
        if ($text === '' || strtoupper($text) === 'N/A' || !preg_match('/^([0-9][0-9,]*(?:\.[0-9]+)?)(.*)$/', $text, $matches)) {
            return null;
        }

        $numeric = str_replace(',', '', $matches[1]);
        $decimalPart = str_contains($matches[1], '.') ? explode('.', $matches[1], 2)[1] : '';

        return [
            'value' => (float) $numeric,
            'decimals' => strlen($decimalPart),
            'suffix' => $matches[2],
        ];
    };
    $maxDistribution = max(1, max($dashboard['ratingDistribution']));
    $beneficiaryCriteria = $dashboard['criterionAverages']->where('respondent_type', 'beneficiary')->values();
    $implementerCriteria = $dashboard['criterionAverages']->where('respondent_type', 'implementer')->values();
    $initialCriterionAverage = $beneficiaryCriteria->isEmpty() ? '-' : number_format((float) $beneficiaryCriteria->avg('average'), 2);
    $criterionGroups = [
        ['key' => 'beneficiary', 'label' => 'Beneficiary', 'items' => $beneficiaryCriteria],
        ['key' => 'implementer', 'label' => 'Volunteer / implementer', 'items' => $implementerCriteria],
    ];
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
        ['label' => 'Awaiting review', 'query' => ['status' => 'submitted'], 'active' => $filters['status'] === 'submitted'],
        ['label' => 'Completed', 'query' => ['status' => 'completed'], 'active' => $filters['status'] === 'completed'],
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
    $responseRateExceededActivities = (int) ($dashboard['responseRateExceededActivities'] ?? 0);
    $responseRateNote = $responseRateExceededActivities > 0
        ? $responseRateExceededActivities.' '.($responseRateExceededActivities === 1 ? 'activity has' : 'activities have').' more beneficiary responses than eligible respondents; review the counts.'
        : ($dashboard['eligibleRespondents'] ? 'Based on '.$dashboard['eligibleRespondents'].' stored eligible respondents' : 'N/A until an eligible count is recorded');
@endphp

@section('content')
@if(session('status'))<div role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

<style>
    .er-page { display:grid; width:100%; max-width:100%; min-width:0; gap:18px; }
    .er-page > * { min-width:0; max-width:100%; }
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
    .er-card-note.is-warning { color:#b42318; font-weight:700; }
    .er-grid-2,.er-summary-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; min-width:0; max-width:100%; }
    .er-summary-grid { align-items:stretch; }
    .er-panel { min-width:0; padding:18px; border:1px solid #e1ebe6; border-radius:15px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .er-panel h2 { margin:0; color:#173e34; font-size:1rem; }
    .er-panel-intro { margin:4px 0 16px; color:#64786e; font-size:.83rem; }
    .er-criterion-panel { border-radius:12px; box-shadow:none; }
    .er-criterion-header { display:flex; align-items:flex-start; justify-content:space-between; gap:18px; margin-bottom:16px; }
    .er-criterion-heading { min-width:0; }
    .er-criterion-heading h2 { margin:0; }
    .er-criterion-heading .er-panel-intro { margin:5px 0 0; }
    .er-criterion-average { flex:0 0 auto; display:grid; gap:3px; color:#52665d; font-size:.72rem; font-weight:700; text-align:right; }
    .er-criterion-average strong { color:#123f33; font-size:1.05rem; font-variant-numeric:tabular-nums; }
    .er-criterion-tabs { display:inline-flex; gap:3px; max-width:100%; margin:0 0 10px; padding:3px; border:1px solid #e1ebe6; border-radius:999px; background:#f5f8f6; }
    .er-criterion-tab { display:inline-flex; align-items:center; gap:6px; min-height:34px; padding:6px 11px; border:1px solid transparent; border-radius:999px; background:transparent; color:#52665d; font:inherit; font-size:.78rem; font-weight:700; white-space:nowrap; cursor:pointer; }
    .er-criterion-tab[aria-selected="true"] { border-color:#dce7e2; background:#fff; color:#123f33; box-shadow:0 1px 2px rgba(15,23,42,.05); }
    .er-criterion-tab:focus-visible { outline:2px solid #0b6a4a; outline-offset:2px; }
    .er-criterion-count { color:#64786e; font-size:.7rem; font-variant-numeric:tabular-nums; }
    .er-criterion-groups { display:grid; }
    .er-criterion-group-title { margin:13px 0 0; padding:0 0 7px; color:#52665d; font-size:.7rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; }
    .er-criterion-row { display:grid; grid-template-columns:minmax(145px,1fr) minmax(90px,2fr) minmax(125px,.65fr); align-items:center; gap:12px; min-height:53px; padding:9px 0; border-bottom:1px solid #edf2ef; }
    .er-criterion-row[hidden],.er-criterion-group[hidden],.er-criterion-group-title[hidden] { display:none; }
    .er-criterion-row:last-child { border-bottom:0; }
    .er-criterion-name { min-width:0; color:#334e43; font-size:.83rem; font-weight:650; line-height:1.35; }
    .er-criterion-bar-cell { display:flex; align-items:center; gap:8px; min-width:0; }
    .er-criterion-track { flex:1 1 auto; min-width:35px; height:9px; overflow:hidden; border-radius:999px; background:#e8eeeb; }
    .er-criterion-fill { height:100%; border-radius:inherit; }
    .er-criterion-fill.is-low { background:#dc4c4c; }
    .er-criterion-fill.is-mid { background:#d69a16; }
    .er-criterion-fill.is-high { background:#0b8b61; }
    .er-criterion-attention { flex:0 0 auto; padding:3px 7px; border:1px solid #f1caca; border-radius:999px; background:#fff5f5; color:#a53232; font-size:.65rem; font-weight:750; white-space:nowrap; }
    .er-criterion-score { display:flex; align-items:center; justify-content:flex-end; min-width:0; text-align:right; white-space:nowrap; }
    .er-criterion-score .rating-stars { gap:.25rem; }
    .er-criterion-score .rating-stars__visual { font-size:.78rem; }
    .er-criterion-score .rating-stars__value { font-size:.73rem; }
    .er-criterion-score .rating-stars__value small { font-size:.64rem; }
    .er-criterion-score .rating-stars__fill.er-criterion-star-animated { animation:er-criterion-star-reveal .72s cubic-bezier(.2,.75,.25,1) both; }
    @keyframes er-criterion-star-reveal { from { clip-path:inset(0 100% 0 0); opacity:.45; } to { clip-path:inset(0 0 0 0); opacity:1; } }
    @media (prefers-reduced-motion:reduce) { .er-criterion-score .rating-stars__fill.er-criterion-star-animated { animation:none; } }
    .er-criterion-legend { display:flex; flex-wrap:wrap; gap:13px; margin-top:13px; color:#64786e; font-size:.7rem; }
    .er-criterion-legend span { display:inline-flex; align-items:center; gap:5px; }
    .er-criterion-legend i { width:9px; height:9px; border-radius:50%; }
    .er-organization-panel { display:flex; flex-direction:column; min-height:100%; }
    .er-organization-panel .er-panel-intro { margin-bottom:12px; }
    .er-organization-list { max-height:220px; overflow-y:auto; padding-right:4px; }
    .er-organization-item { padding:10px 0; border-bottom:1px solid #edf2ef; }
    .er-organization-item:first-child { padding-top:3px; }
    .er-organization-item:last-child { border-bottom:0; }
    .er-organization-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:8px; }
    .er-organization-name { min-width:0; color:#334e43; font-size:.88rem; font-weight:650; line-height:1.35; overflow-wrap:anywhere; }
    .er-organization-score { flex:0 0 auto; color:#123f33; font-size:.84rem; font-weight:800; text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .er-organization-rating-row { display:flex; align-items:center; gap:12px; }
    .er-organization-track { flex:1 1 auto; min-width:40px; height:10px; overflow:hidden; border-radius:999px; background:#e8eeeb; }
    .er-organization-fill { height:100%; border-radius:inherit; }
    .er-organization-fill.is-low { background:#dc4c4c; }
    .er-organization-fill.is-mid { background:#d69a16; }
    .er-organization-fill.is-high { background:#0b8b61; }
    .er-organization-stars { flex:0 0 auto; }
    .er-organization-stars .rating-stars__value { display:none; }
    .er-organization-stars .rating-stars__visual { font-size:.86rem; }
    .er-organization-footer { margin-top:auto; padding-top:12px; color:#64786e; font-size:.76rem; }
    .er-bars { display:grid; gap:12px; }
    .er-bar-row { display:grid; grid-template-columns:minmax(125px,1fr) minmax(90px,2fr) 140px; align-items:center; gap:10px; }
    .er-bar-label { color:#334e43; font-size:.82rem; line-height:1.3; }
    .er-bar-label small { color:#64786e; font-size:.7rem; }
    .er-bar-track { height:9px; overflow:hidden; border-radius:999px; background:#e8f1ed; }
    .er-bar-fill { height:100%; border-radius:inherit; background:linear-gradient(90deg,#0b6a4a,#35c98e); }
    .er-bar-value { display:flex; justify-content:flex-end; color:#123f33; font-size:.8rem; font-weight:800; text-align:right; font-variant-numeric:tabular-nums; }
    .er-bar-rating { min-width:0; }
    .er-empty { padding:20px 8px; color:#64786e; font-size:.86rem; text-align:center; }
    .er-status-list { display:grid; gap:10px; }
    .er-status-row { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:9px 0; border-bottom:1px solid #eef3f0; }
    .er-status-row:last-child { border-bottom:0; }
    .er-status-count { color:#123f33; font-weight:850; font-variant-numeric:tabular-nums; }
    .er-status-pill { display:inline-flex; padding:4px 9px; border-radius:999px; font-size:.74rem; font-weight:800; }
    .er-table-wrap { min-width:0; max-width:100%; overflow-x:auto; overflow-y:hidden; overscroll-behavior-x:contain; border:1px solid #e1ebe6; border-radius:15px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .er-table-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:18px; border-bottom:1px solid #edf3ef; }
    .er-table-head h2 { margin:0; color:#173e34; font-size:1rem; }
    .er-table-head p { margin:4px 0 0; color:#64786e; font-size:.82rem; }
    .er-table-scroll { width:100%; min-width:0; max-height:min(70vh,680px); overflow-x:auto; overflow-y:auto; overscroll-behavior:contain; }
    .er-table { display:table !important; width:100%; min-width:1560px; max-width:none !important; table-layout:auto; border-collapse:collapse; }
    .er-table .er-col-review { width:210px; }
    .er-table .er-col-title { width:240px; }
    .er-table .er-col-organization { width:260px; }
    .er-table .er-col-date { width:150px; }
    .er-table .er-col-eligible { width:110px; }
    .er-table .er-col-responses { width:130px; }
    .er-table .er-col-response-rate { width:170px; }
    .er-table .er-col-average { width:130px; }
    .er-table .er-col-status { width:1%; }
    .er-table .er-col-action { width:150px; }
    .er-table th { position:sticky; top:0; z-index:2; padding:11px 16px; color:#52665d; border-bottom:1px solid #dfeae5; background:#fff; font-size:.72rem; font-weight:850; letter-spacing:.04em; line-height:1.35; text-align:left; text-transform:uppercase; white-space:nowrap; vertical-align:middle; }
    .er-sort-link { display:inline-flex; align-items:center; flex-wrap:nowrap; gap:5px; max-width:100%; color:inherit; text-decoration:none; white-space:nowrap; }
    .er-sort-link:hover { color:#0b6a4a; }
    .er-table .er-column-help { display:block; margin-top:5px; color:#64786e; font-size:12px; font-weight:400; letter-spacing:normal; line-height:1.4; text-transform:none; white-space:normal; }
    .er-sort-marker { color:#0b6a4a; font-size:.85rem; }
    .er-table td { padding:12px 16px; color:#243d33; border-bottom:1px solid #f0f4f2; font-size:.86rem; vertical-align:middle; }
    .er-table td:nth-child(1) { overflow:hidden; }
    .er-table td:nth-child(2) { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .er-activity-title,.er-activity-subtitle { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .er-organization-name { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .er-table th:nth-child(8), .er-table td:nth-child(8) { width:1%; white-space:nowrap; }
    .er-table th:nth-child(8) .er-column-help { white-space:nowrap; }
    .er-table .er-status-pill { box-sizing:border-box; white-space:nowrap; line-height:1.45; text-align:left; padding:7px 11px; }
    .er-table .evaluation-review-actions { display:grid; grid-template-columns:minmax(0,1fr); gap:8px; width:100%; }
    .er-table .evaluation-review-actions form, .er-table .evaluation-review-actions button { width:100%; }
    .er-table .er-link { display:inline-flex; justify-content:center; align-items:center; min-height:38px; padding:7px 10px; border:1px solid #d9e7df; border-radius:9px; font-size:14px; font-weight:600; text-decoration:none; }
    .er-table .er-link:hover { background:#eff8f2; border-color:#a6cdb9; }
    .er-table td:last-child { white-space:nowrap; }
    .er-table tr:last-child td { border-bottom:0; }
    .er-table tr:hover td { background:#fbfefc; }
    .er-activity-title { color:#0b6a4a; font-weight:800; }
    .er-muted { margin-top:3px; color:#64786e; font-size:.76rem; }
    .er-activity-subtitle { margin-top:3px; color:#64786e; font-size:.76rem; }
    .er-number { color:#123f33; font-weight:800; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .er-rate-warning { display:inline-flex; align-items:center; justify-content:center; width:16px; height:16px; margin-left:4px; border:1px solid #fecaca; border-radius:50%; background:#fff1f2; color:#b91c1c; font-size:.7rem; font-weight:900; vertical-align:middle; cursor:help; }
    .er-link { color:#0b6a4a; font-weight:800; text-decoration:none; white-space:nowrap; }
    .er-link:hover { text-decoration:underline; }
    .er-export { position:relative; flex:0 0 auto; margin-left:auto; }
    .er-export-button { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:40px; padding:8px 14px; border:1px solid #d7e4dd; border-radius:999px; background:#fff; color:#315247; font:inherit; font-size:.84rem; font-weight:850; cursor:pointer; }
    .er-export-button:hover,.er-export-button[aria-expanded="true"] { border-color:#9ed7bf; background:#f7fcf9; }
    .er-export-button:focus-visible,.er-export-item:focus-visible { outline:2px solid #0b6a4a; outline-offset:2px; }
    .er-export-button svg { flex:0 0 auto; }
    .er-export-chevron { transition:transform 160ms ease; }
    .er-export-button[aria-expanded="true"] .er-export-chevron { transform:rotate(180deg); }
    .er-export-button[aria-busy="true"] { cursor:wait; }
    .er-export-menu { position:fixed; z-index:1200; display:grid; box-sizing:border-box; width:250px; max-width:calc(100vw - 24px); max-height:calc(100vh - 24px); overflow-y:auto; gap:2px; margin:0; padding:9px; border:1px solid #dce5e0; border-radius:12px; background:#fff; box-shadow:0 14px 30px rgba(15,23,42,.16); }
    .er-export-menu[hidden] { display:none; }
    .er-export-group-label { padding:5px 9px 7px; color:#718078; font-size:.68rem; font-weight:800; letter-spacing:.07em; text-transform:uppercase; }
    .er-export-item { display:flex; align-items:center; gap:10px; min-width:0; padding:9px 10px; border-radius:8px; color:#315247; text-decoration:none; }
    .er-export-item:hover,.er-export-item:focus-visible { background:#f2f8f5; color:#0b6a4a; }
    .er-export-icon { display:inline-flex; flex:0 0 30px; align-items:center; justify-content:center; width:30px; height:30px; border-radius:9px; font-size:.57rem; font-weight:900; letter-spacing:.02em; }
    .er-export-icon--csv { background:#f0f3f2; color:#586b62; }
    .er-export-icon--word { background:#e8f2ff; color:#175b9e; }
    .er-export-icon--pdf { background:#fff0f0; color:#a83a3a; }
    .er-export-icon--excel { background:#e5f7ef; color:#087251; }
    .er-export-icon--print { background:#f0f3f2; color:#586b62; }
    .er-export-icon--print svg { width:17px; height:17px; }
    .er-export-item-copy { display:grid; min-width:0; gap:2px; }
    .er-export-item-label { color:#173e34; font-size:.82rem; font-weight:750; line-height:1.2; }
    .er-export-item-hint { color:#718078; font-size:.71rem; line-height:1.25; }
    .er-export-divider { height:1px; margin:5px 4px; background:#e7eeea; }
    .er-pagination { padding:0 18px 18px; }
    @media (max-width:1200px) { .er-cards { grid-template-columns:repeat(3,minmax(0,1fr)); } .er-filter-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    @media (max-width:800px) { .er-grid-2,.er-summary-grid { grid-template-columns:1fr; } .er-filter-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:560px) { .er-cards { grid-template-columns:repeat(2,minmax(0,1fr)); } .er-filter-grid { grid-template-columns:1fr; } .er-panel,.er-table-head { padding:15px; } .er-table-head { flex-wrap:wrap; } .er-card { padding:13px; } .er-card-value { font-size:1.22rem; } .er-bar-row { grid-template-columns:1fr 1.2fr 125px; gap:7px; } }
    @media (max-width:640px) { .er-criterion-header { flex-direction:column; gap:8px; } .er-criterion-average { display:flex; align-items:baseline; gap:7px; text-align:left; } .er-criterion-tabs { display:flex; width:100%; } .er-criterion-tab { flex:1 1 auto; justify-content:center; padding-inline:7px; } .er-criterion-row { grid-template-columns:minmax(0,1fr) auto; gap:7px 10px; } .er-criterion-name { grid-column:1 / -1; } .er-criterion-bar-cell { grid-column:1; } .er-criterion-score { grid-column:2; grid-row:2; } }
</style>

<div class="er-page">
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
            [$dashboard['responseRateLabel'], $formatRate($dashboard['responseRate']), $responseRateNote],
            ['Implementer responses', $formatCount($dashboard['implementerResponseCount']), 'Volunteer / implementer forms in scope'],
            ['Overall average rating', $formatAverage($dashboard['overallAverage']), 'Based on the selected respondent scope'],
            ['Beneficiary average rating', $formatAverage($dashboard['beneficiaryAverage']), 'Valid beneficiary 1–5 ratings'],
            ['Implementer average rating', $formatAverage($dashboard['implementerAverage']), 'Valid volunteer / implementer 1–5 ratings'],
            ['Completed evaluations', $dashboard['completedEvaluations'], 'Evaluation batches reviewed and accepted by CELP'],
            ['Pending / incomplete', $dashboard['pendingEvaluations'], 'Not started, encoding, or reopened'],
        ] as [$label, $value, $note])
            @php
                $countUp = array_key_exists($label, $ratingMetrics) ? null : $countUpMeta($value);
            @endphp
            <article class="er-card">
                <div class="er-card-label">{{ $label }}</div>
                <div class="er-card-value">
                    @if(array_key_exists($label, $ratingMetrics))
                        <x-rating-stars :value="$ratingMetrics[$label]" :label="$label" :count-up="true" />
                    @elseif($countUp)
                        <span data-count-up="{{ $countUp['value'] }}" data-count-up-decimals="{{ $countUp['decimals'] }}" @if($countUp['suffix'] !== '') data-count-up-suffix="{{ $countUp['suffix'] }}" @endif>{{ $value }}</span>
                    @else
                        {{ $value }}
                    @endif
                </div>
                <div class="er-card-note {{ $label === $dashboard['responseRateLabel'] && $responseRateExceededActivities > 0 ? 'is-warning' : '' }}">{{ $note }}</div>
            </article>
        @endforeach
    </section>

    <div class="er-grid-2">
        <section class="er-panel er-criterion-panel" aria-labelledby="er-criterion-title">
            <div class="er-criterion-header">
                <div class="er-criterion-heading">
                    <h2 id="er-criterion-title">Average rating by criterion</h2>
                    <p class="er-panel-intro">Only submitted 1&#8211;5 scores are averaged. Blank items aren't counted as zero.</p>
                </div>
                <div class="er-criterion-average" aria-live="polite">
                    <span>Group average</span>
                    <strong><span data-criterion-average>{{ $initialCriterionAverage }}</span> / 5</strong>
                </div>
            </div>

            <div class="er-criterion-tabs" role="tablist" aria-label="Filter criteria by respondent role" data-criterion-tablist>
                <button class="er-criterion-tab" id="er-criterion-tab-beneficiary" type="button" role="tab" aria-selected="true" aria-controls="er-criterion-list" tabindex="0" data-criterion-role-filter="beneficiary">
                    Beneficiary <span class="er-criterion-count">{{ $beneficiaryCriteria->count() }}</span>
                </button>
                <button class="er-criterion-tab" id="er-criterion-tab-implementer" type="button" role="tab" aria-selected="false" aria-controls="er-criterion-list" tabindex="-1" data-criterion-role-filter="implementer">
                    Volunteer / implementer <span class="er-criterion-count">{{ $implementerCriteria->count() }}</span>
                </button>
                <button class="er-criterion-tab" id="er-criterion-tab-all" type="button" role="tab" aria-selected="false" aria-controls="er-criterion-list" tabindex="-1" data-criterion-role-filter="all">
                    All <span class="er-criterion-count">{{ $dashboard['criterionAverages']->count() }}</span>
                </button>
            </div>

            <div id="er-criterion-list" role="tabpanel" aria-labelledby="er-criterion-tab-beneficiary" tabindex="0" data-criterion-list>
            @if($dashboard['criterionAverages']->isEmpty())
                <div class="er-empty">No criterion ratings match the selected filters.</div>
            @else
                <div class="er-criterion-groups">
                    @foreach($criterionGroups as $group)
                        <div class="er-criterion-group" data-criterion-group="{{ $group['key'] }}">
                            <h3 class="er-criterion-group-title" data-criterion-group-heading hidden>{{ $group['label'] }}</h3>
                            @foreach($group['items'] as $criterion)
                                @php
                                    $criterionScore = (float) $criterion['average'];
                                    $criterionTone = $criterionScore < 3 ? 'is-low' : ($criterionScore < 4 ? 'is-mid' : 'is-high');
                                @endphp
                                <div class="er-criterion-row" data-criterion-item data-role="{{ $group['key'] }}" data-score="{{ $criterionScore }}" @if($group['key'] !== 'beneficiary') hidden @endif>
                                    <div class="er-criterion-name">{{ $criterion['label'] }}</div>
                                    <div class="er-criterion-bar-cell">
                                        <div class="er-criterion-track" role="img" aria-label="{{ $criterion['label'] }}, {{ number_format($criterionScore, 2) }} out of 5">
                                            <div class="er-criterion-fill {{ $criterionTone }}" style="width:{{ min(100, max(0, ($criterionScore / 5) * 100)) }}%"></div>
                                        </div>
                                        @if($criterionScore < 3)
                                            <span class="er-criterion-attention">Needs attention</span>
                                        @endif
                                    </div>
                                    <div class="er-criterion-score"><x-rating-stars compact :value="$criterionScore" :label="$criterion['label'].' average rating'" /></div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
            </div>

            <div class="er-criterion-legend" aria-label="Rating score legend">
                <span><i style="background:#dc4c4c"></i>Below 3.0</span>
                <span><i style="background:#d69a16"></i>3.0&#8211;3.9</span>
                <span><i style="background:#0b8b61"></i>4.0 and above</span>
            </div>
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

    <div class="er-summary-grid">
        <section class="er-panel er-organization-panel">
            <h2>Average ratings by organization</h2>
            <p class="er-panel-intro">Organizations are identified from the activity creator account.</p>
            @if($dashboard['organizationAverages']->isEmpty())
                <div class="er-empty">No organization-level ratings match the selected filters.</div>
            @else
                <div class="er-organization-list">
                    @foreach($dashboard['organizationAverages'] as $organization)
                        @php
                            $organizationScore = (float) $organization['average'];
                            $organizationTone = $organizationScore < 3 ? 'is-low' : ($organizationScore < 4 ? 'is-mid' : 'is-high');
                        @endphp
                        <div class="er-organization-item">
                            <div class="er-organization-heading">
                                <span class="er-organization-name">{{ $organization['organization'] }}</span>
                                <span class="er-organization-score">{{ number_format($organizationScore, 2) }} / 5</span>
                            </div>
                            <div class="er-organization-rating-row">
                                <div class="er-organization-track" role="img" aria-label="{{ $organization['organization'] }}, {{ number_format($organizationScore, 2) }} out of 5">
                                    <div class="er-organization-fill {{ $organizationTone }}" style="width:{{ min(100, max(0, ($organizationScore / 5) * 100)) }}%"></div>
                                </div>
                                <span class="er-organization-stars"><x-rating-stars compact :value="$organizationScore" :label="'Organization average rating for '.$organization['organization']" /></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="er-organization-footer">
                {{ $dashboard['organizationAverages']->count() }} {{ $dashboard['organizationAverages']->count() === 1 ? 'organization' : 'organizations' }}
            </div>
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

    <section class="er-table-wrap">
        <div class="er-table-head">
            <div>
                <h2>Activity evaluation results</h2>
                <p>{{ $activities->total() }} activities match the current filters. Results are paginated at 10 records per page.</p>
            </div>
            <div class="er-export" data-er-export>
                <button type="button" class="er-export-button" id="er-export-button" aria-haspopup="menu" aria-expanded="false" aria-controls="er-export-menu" data-er-export-toggle>
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v11m0 0 4-4m-4 4-4-4M5 17v3h14v-3" /></svg>
                    <span data-er-export-label aria-live="polite">Export</span>
                    <svg class="er-export-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>
                <div class="er-export-menu" id="er-export-menu" role="menu" aria-label="Evaluation results export options" hidden>
                    <div class="er-export-group-label">Download</div>
                    <a class="er-export-item" href="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'csv'])) }}" role="menuitem" tabindex="-1" data-er-export-item data-print-options-trigger data-print-options-action="csv" data-print-options-csv-url="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'csv'])) }}" data-print-options-print-url="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'print'])) }}">
                        <span class="er-export-icon er-export-icon--csv" aria-hidden="true">CSV</span>
                        <span class="er-export-item-copy"><span class="er-export-item-label">CSV</span><small class="er-export-item-hint">Raw data, opens anywhere</small></span>
                    </a>
                    <a class="er-export-item" href="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'docx'])) }}" role="menuitem" tabindex="-1" data-er-export-item data-er-export-download>
                        <span class="er-export-icon er-export-icon--word" aria-hidden="true">DOCX</span>
                        <span class="er-export-item-copy"><span class="er-export-item-label">Word (.docx)</span><small class="er-export-item-hint">Editable report</small></span>
                    </a>
                    <a class="er-export-item" href="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" role="menuitem" tabindex="-1" data-er-export-item data-er-export-download>
                        <span class="er-export-icon er-export-icon--pdf" aria-hidden="true">PDF</span>
                        <span class="er-export-item-copy"><span class="er-export-item-label">PDF</span><small class="er-export-item-hint">Ready to share</small></span>
                    </a>
                    <a class="er-export-item" href="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" role="menuitem" tabindex="-1" data-er-export-item data-er-export-download>
                        <span class="er-export-icon er-export-icon--excel" aria-hidden="true">XLSX</span>
                        <span class="er-export-item-copy"><span class="er-export-item-label">Excel (.xlsx)</span><small class="er-export-item-hint">Sortable spreadsheet</small></span>
                    </a>
                    <div class="er-export-divider" role="separator"></div>
                    <a class="er-export-item" href="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'print'])) }}" role="menuitem" tabindex="-1" data-er-export-item data-print-options-trigger data-print-options-action="print" data-print-options-csv-url="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'csv'])) }}" data-print-options-print-url="{{ route('evaluation_results.export', array_merge(request()->query(), ['format' => 'print'])) }}">
                        <span class="er-export-icon er-export-icon--print" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7zM17 11h.01"/></svg></span>
                        <span class="er-export-item-copy"><span class="er-export-item-label">Print results</span></span>
                    </a>
                </div>
            </div>
        </div>
        @if($activities->isEmpty())
            <div class="er-empty" style="padding:52px 20px">
                <strong>No activity evaluation results found.</strong><br>
                Try resetting the filters or record an evaluation batch for a completed approved activity.
            </div>
        @else
            <div class="er-table-scroll">
                <table class="er-table">
                    <colgroup>
                        <col class="er-col-title"><col class="er-col-organization"><col class="er-col-date">
                        <col class="er-col-eligible"><col class="er-col-responses"><col class="er-col-response-rate">
                        <col class="er-col-average"><col class="er-col-status"><col class="er-col-action"><col class="er-col-review">
                    </colgroup>
                    <thead>
                        <tr>
                            <th scope="col"><a class="er-sort-link" aria-label="Activity title" href="{{ $sortUrl('title') }}">Activity title <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('title') }}</span></a></th>
                            <th scope="col"><a class="er-sort-link" aria-label="Organizing office or organization" href="{{ $sortUrl('organization') }}">Organization <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('organization') }}</span></a></th>
                            <th scope="col"><a class="er-sort-link" aria-label="Activity date" href="{{ $sortUrl('date') }}">Date <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('date') }}</span></a></th>
                            <th scope="col" title="Eligible beneficiaries">Eligible<span class="er-column-help">Beneficiaries</span></th>
                            <th scope="col"><a class="er-sort-link" aria-label="Responses" href="{{ $sortUrl('responses') }}">Responses <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('responses') }}</span></a><span class="er-column-help">Recorded forms</span></th>
                            <th scope="col"><a class="er-sort-link" aria-label="Beneficiary response rate" title="Beneficiary responses divided by eligible beneficiaries" href="{{ $sortUrl('response_rate') }}">Response rate <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('response_rate') }}</span></a><span class="er-column-help">Beneficiary coverage</span></th>
                            <th scope="col"><a class="er-sort-link" aria-label="Average rating" href="{{ $sortUrl('average') }}">Rating <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('average') }}</span></a><span class="er-column-help">Average score / 5</span></th>
                            <th scope="col"><a class="er-sort-link" aria-label="Status" href="{{ $sortUrl('status') }}">Status <span class="er-sort-marker" aria-hidden="true">{{ $sortMarker('status') }}</span></a><span class="er-column-help">Submission &amp; review</span></th>
                            <th scope="col">Results<span class="er-column-help">Open evaluation</span></th>
                            <th scope="col">Review actions<span class="er-column-help">Review, revision &amp; reopening</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activities as $activity)
                            @php
                                $evaluation = $activity->evaluation;
                                $rowType = $filters['respondent_type'];
                                $eligible = $rowType === 'implementer' ? null : $evaluation?->expected_beneficiaries;
                                $beneficiaryResponseCount = $evaluation?->beneficiary_responses_count ?? 0;
                                $responseRateExceeded = $rowType !== 'implementer' && $eligible !== null && (int) $eligible > 0 && $beneficiaryResponseCount > (int) $eligible;
                                $responses = $rowType === 'implementer'
                                    ? ($evaluation?->implementer_responses_count ?? 0)
                                    : ($rowType === 'beneficiary' ? ($evaluation?->beneficiary_responses_count ?? 0) : ($evaluation?->responses_count ?? 0));
                                $organizationName = $activity->creator?->organization_name ?: $activity->creator?->name ?: 'Unknown';
                                $organizationDetail = $activity->creator?->org_college ?: $activity->creator?->affiliation ?: role_label($activity->creator?->role);
                                $organizationTooltip = $organizationName.($organizationDetail ? ' — '.$organizationDetail : '');
                                [$statusLabel, $statusBackground, $statusColor] = $statusMeta[$activity->evaluation_status];
                            @endphp
                            <tr>
                                <td><div class="er-activity-title">{{ $activity->title }}</div><div class="er-activity-subtitle">{{ $activity->category ?: 'Uncategorized' }}</div></td>
                                <td title="{{ $organizationTooltip }}"><span class="er-organization-name">{{ $organizationName }}</span></td>
                                <td class="er-number">{{ $activity->event_date?->format('M j, Y') ?: 'N/A' }}</td>
                                <td class="er-number">{{ $eligible ?? 'N/A' }}</td>
                                <td class="er-number">{{ $responses }}</td>
                                <td class="er-number">
                                    {{ $formatRate($activity->response_rate) }}
                                    @if($responseRateExceeded)
                                        <span class="er-rate-warning" role="img" aria-label="Beneficiary responses exceed eligible count" title="{{ $beneficiaryResponseCount }} beneficiary responses for {{ $eligible }} eligible respondents; review the counts.">!</span>
                                        <span style="display:block;margin-top:4px;color:#854315;font-size:12px;font-weight:500;white-space:normal;line-height:1.4">{{ $beneficiaryResponseCount }} forms / {{ $eligible }} eligible &middot; review counts</span>
                                    @endif
                                </td>
                                <td class="er-number">{{ $formatAverage($activity->overall_average) }}</td>
                                <td><span class="er-status-pill" style="background:{{ $statusBackground }}; color:{{ $statusColor }}">{{ $statusLabel }}</span></td>
                                <td>
                                    @if($evaluation)
                                        <a class="er-link" href="{{ route('evaluation_results.show', array_merge(['announcement' => $activity], request()->query())) }}">View results</a>
                                    @else
                                        <span class="er-muted" style="white-space:nowrap">No batch yet</span>
                                    @endif
                                </td>
                                <td>@include('partials.evaluation_review_actions', ['reviewActivity' => $activity, 'reviewEvaluation' => $evaluation])</td>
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
        const tablist = document.querySelector('[data-criterion-tablist]');
        if (!tablist) return;

        const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
        const rows = Array.from(document.querySelectorAll('[data-criterion-item]'));
        const groups = Array.from(document.querySelectorAll('[data-criterion-group]'));
        const average = document.querySelector('[data-criterion-average]');
        const panel = document.querySelector('[data-criterion-list]');

        const replayStarAnimation = (row, index = 0) => {
            const filledStars = row.querySelector('.er-criterion-score .rating-stars__fill');
            if (!filledStars) return;

            filledStars.style.animationDelay = `${index * 55}ms`;
            filledStars.classList.remove('er-criterion-star-animated');
            void filledStars.offsetWidth;
            filledStars.classList.add('er-criterion-star-animated');
        };

        const activateTab = (tab, moveFocus = false) => {
            const role = tab.dataset.criterionRoleFilter;
            tabs.forEach((candidate) => {
                const selected = candidate === tab;
                candidate.setAttribute('aria-selected', String(selected));
                candidate.tabIndex = selected ? 0 : -1;
            });

            rows.forEach((row) => {
                row.hidden = role !== 'all' && row.dataset.role !== role;
            });
            rows.filter((row) => !row.hidden).forEach(replayStarAnimation);

            groups.forEach((group) => {
                const visibleRows = group.querySelectorAll('[data-criterion-item]:not([hidden])').length;
                group.hidden = visibleRows === 0;
                const heading = group.querySelector('[data-criterion-group-heading]');
                if (heading) heading.hidden = role !== 'all' || visibleRows === 0;
            });

            const visibleScores = rows
                .filter((row) => !row.hidden)
                .map((row) => Number(row.dataset.score))
                .filter((score) => Number.isFinite(score));
            const groupAverage = visibleScores.length
                ? (visibleScores.reduce((total, score) => total + score, 0) / visibleScores.length).toFixed(2)
                : '-';

            if (average) average.textContent = groupAverage;
            if (panel) panel.setAttribute('aria-labelledby', tab.id);
            if (moveFocus) tab.focus();
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activateTab(tab));
            tab.addEventListener('keydown', (event) => {
                let nextIndex = index;
                if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
                else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
                else if (event.key === 'Home') nextIndex = 0;
                else if (event.key === 'End') nextIndex = tabs.length - 1;
                else return;

                event.preventDefault();
                activateTab(tabs[nextIndex], true);
            });
        });

        activateTab(tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0]);
    })();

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

    (() => {
        const button = document.querySelector('[data-er-export-toggle]');
        const menu = document.querySelector('[role="menu"][aria-label="Evaluation results export options"]');
        const label = button?.querySelector('[data-er-export-label]');
        if (!button || !menu || !label) return;

        const items = Array.from(menu.querySelectorAll('[role="menuitem"]'));
        let preparing = false;
        let preparingTimer = null;

        document.body.append(menu);

        const positionMenu = () => {
            if (menu.hidden) return;

            menu.style.left = '0px';
            menu.style.top = '0px';
            const buttonRect = button.getBoundingClientRect();
            const menuRect = menu.getBoundingClientRect();
            const gutter = 12;
            const left = Math.max(gutter, Math.min(buttonRect.right - menuRect.width, window.innerWidth - menuRect.width - gutter));
            let top = buttonRect.bottom + 6;
            if (top + menuRect.height > window.innerHeight - gutter) {
                top = Math.max(gutter, buttonRect.top - menuRect.height - 6);
            }

            menu.style.left = `${left}px`;
            menu.style.top = `${top}px`;
        };

        const focusItem = (index) => {
            const selectedIndex = (index + items.length) % items.length;
            items.forEach((item, itemIndex) => { item.tabIndex = itemIndex === selectedIndex ? 0 : -1; });
            items[selectedIndex]?.focus();
        };

        const closeMenu = (restoreFocus = false) => {
            if (menu.hidden) return;
            menu.hidden = true;
            button.setAttribute('aria-expanded', 'false');
            items.forEach((item) => { item.tabIndex = -1; });
            if (restoreFocus) button.focus();
        };

        const openMenu = (focusIndex = 0) => {
            if (preparing) return;
            menu.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            positionMenu();
            focusItem(focusIndex);
        };

        const showPreparing = () => {
            if (preparing) return;
            preparing = true;
            label.textContent = 'Preparing…';
            button.setAttribute('aria-busy', 'true');
            window.clearTimeout(preparingTimer);
            preparingTimer = window.setTimeout(() => {
                preparing = false;
                label.textContent = 'Export';
                button.removeAttribute('aria-busy');
            }, 12000);
        };

        button.addEventListener('click', () => {
            if (preparing) return;
            if (menu.hidden) openMenu();
            else closeMenu(true);
        });

        button.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
            event.preventDefault();
            openMenu(event.key === 'ArrowUp' ? items.length - 1 : 0);
        });

        menu.addEventListener('keydown', (event) => {
            const currentIndex = items.indexOf(document.activeElement);
            if (event.key === 'Escape') {
                event.preventDefault();
                closeMenu(true);
            } else if (event.key === 'ArrowDown') {
                event.preventDefault();
                focusItem(currentIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                focusItem(currentIndex - 1);
            } else if (event.key === 'Home') {
                event.preventDefault();
                focusItem(0);
            } else if (event.key === 'End') {
                event.preventDefault();
                focusItem(items.length - 1);
            }
        });

        menu.addEventListener('click', (event) => {
            const item = event.target.closest?.('[data-er-export-item]');
            if (!item) return;
            closeMenu(true);
            if (item.hasAttribute('data-er-export-download')) showPreparing();
        });

        document.addEventListener('pointerdown', (event) => {
            if (!menu.hidden && !menu.contains(event.target) && !button.contains(event.target)) closeMenu();
        });

        document.addEventListener('focusin', (event) => {
            if (!menu.hidden && !menu.contains(event.target) && event.target !== button) closeMenu();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !menu.hidden) {
                event.preventDefault();
                closeMenu(true);
            }
        });

        window.addEventListener('resize', positionMenu);
        window.addEventListener('scroll', positionMenu, true);

        const printOptionsDialog = document.querySelector('[data-print-options-dialog]');
        ['[data-print-options-csv]', '[data-print-options-confirm]'].forEach((selector) => {
            printOptionsDialog?.querySelector(selector)?.addEventListener('click', () => {
                if (printOptionsDialog.querySelector('[data-print-options-column]:checked')) showPreparing();
            });
        });
    })();
</script>

@include('partials.evaluation_revision_dialog')
@endsection
