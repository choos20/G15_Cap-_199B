@extends('layouts.admin')

@section('title', 'All Projects')
@section('subtitle', 'Every project, at every stage')

@section('content')
    @php
        // Tone per pipeline stage: green = cleared, amber = in flight, red = returned.
        $statusTones = [
            'submitted' => ['#eff6ff', '#1d4ed8'],
            'endorsed_by_secretary' => ['#eff6ff', '#1d4ed8'],
            'endorsed_by_coordinator' => ['#fffbeb', '#92400e'],
            'approved' => ['#ecfdf5', '#047857'],
            'csa_cleared' => ['#dcfce7', '#166534'],
            'returned_by_secretary' => ['#fef2f2', '#b91c1c'],
            'returned_by_coordinator' => ['#fef2f2', '#b91c1c'],
            'returned_by_celp_head' => ['#fef2f2', '#b91c1c'],
            'returned_by_csa_director' => ['#fef2f2', '#b91c1c'],
        ];
        $totalAll = $statusCounts->sum();
        $chartContext = array_filter(request()->only(['from', 'to', 'initiators']));
    @endphp

    <style>
        .ap-toolbar { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
        .ap-search { display:flex; align-items:center; gap:8px; flex:1 1 360px; background:#fff; border:1px solid #dce5e0; border-radius:11px; padding:10px 14px; min-width:240px; box-shadow:0 4px 12px rgba(11,42,42,.035); }
        .ap-search input { border:none; outline:none; font:inherit; font-size:0.9rem; width:100%; background:transparent; color:#0f172a; }
        .ap-filter { position:relative; flex:0 0 auto; }
        .ap-filter summary { display:inline-flex; align-items:center; gap:7px; min-height:43px; padding:9px 14px; border:1px solid #0b7656; border-radius:10px; background:#0b7656; color:#fff; font-size:.84rem; font-weight:800; cursor:pointer; list-style:none; }
        .ap-filter summary::-webkit-details-marker { display:none; }
        .ap-filter summary:hover { background:#086247; }
        .ap-filter[open] summary { border-radius:10px 10px 0 0; }
        .ap-filter-count { display:inline-grid; place-items:center; min-width:19px; height:19px; padding:0 5px; border-radius:999px; background:rgba(255,255,255,.2); font-size:.7rem; }
        .ap-filter-panel { position:absolute; right:0; z-index:20; width:min(360px,calc(100vw - 32px)); padding:15px; border:1px solid #dce5e0; border-radius:12px 0 12px 12px; background:#fff; box-shadow:0 16px 34px rgba(15,23,42,.16); }
        .ap-filter-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding-bottom:10px; border-bottom:1px solid #edf2ef; }
        .ap-filter-heading strong { color:#173e34; font-size:.86rem; }
        .ap-filter-heading span { color:#718078; font-size:.72rem; line-height:1.35; text-align:right; }
        .ap-filter-options { display:grid; gap:3px; max-height:285px; overflow:auto; padding:10px 0; }
        .ap-filter-option { display:flex; align-items:center; gap:9px; padding:8px 7px; border-radius:8px; color:#334e43; font-size:.8rem; cursor:pointer; }
        .ap-filter-option:hover { background:#f4faf6; }
        .ap-filter-option input { width:16px; height:16px; accent-color:#0b7656; }
        .ap-filter-option span:nth-child(2) { flex:1; }
        .ap-filter-option small { color:#718078; font-variant-numeric:tabular-nums; }
        .ap-filter-actions { display:flex; align-items:center; justify-content:space-between; gap:9px; padding-top:10px; border-top:1px solid #edf2ef; }
        .ap-filter-clear { color:#08734e; font-size:.76rem; font-weight:750; text-decoration:none; }
        .ap-filter-clear:hover { text-decoration:underline; }
        .ap-filter-apply { min-height:36px; padding:8px 13px; border:0; border-radius:8px; background:#0b7656; color:#fff; font:inherit; font-size:.78rem; font-weight:800; cursor:pointer; }
        .ap-filter-apply:hover { background:#086247; }
        .ap-results-head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:12px; padding:0 2px; }
        .ap-result-count { display:inline-flex; align-items:center; gap:7px; padding:7px 12px; border-radius:999px; background:#dcfce7; color:#166534; font-size:.82rem; font-weight:800; }
        .ap-result-note { color:#718078; font-size:.78rem; }
        .ap-table-card { overflow:auto; border:1px solid #e2ebe6; border-radius:14px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.045); }
        .ap-table { width:100%; min-width:840px; border-collapse:collapse; }
        .ap-table th { padding:12px 16px; border-bottom:1px solid #e5ebe8; background:#f8fbf9; color:#52665d; font-size:.7rem; font-weight:850; letter-spacing:.045em; text-align:left; text-transform:uppercase; white-space:nowrap; }
        .ap-table td { padding:13px 16px; border-bottom:1px solid #f0f4f2; color:#334e43; font-size:.83rem; vertical-align:middle; }
        .ap-table tbody tr:last-child td { border-bottom:0; }
        .ap-table tbody tr:hover td { background:#fbfefc; }
        .ap-row-number { color:#81918a; font-variant-numeric:tabular-nums; }
        .ap-title { display:block; color:#0f172a; font-size:.88rem; font-weight:800; }
        .ap-reference { display:block; margin-top:3px; color:#08734e; font-size:.72rem; font-weight:700; }
        .ap-meta { display:flex; align-items:center; gap:8px; color:#52665d; font-size:.79rem; }
        .ap-status { display:inline-flex; align-items:center; gap:6px; padding:5px 9px; border-radius:999px; font-size:.71rem; font-weight:800; white-space:nowrap; }
        .ap-status::before { width:6px; height:6px; border-radius:50%; background:currentColor; content:''; opacity:.75; }
        .ap-date { color:#334e43; font-variant-numeric:tabular-nums; white-space:nowrap; }
        .ap-date small { display:block; margin-top:3px; color:#81918a; font-size:.7rem; }
        .ap-view { display:inline-flex; align-items:center; justify-content:center; gap:6px; min-height:34px; padding:7px 11px; border:1px solid #b9dccb; border-radius:8px; background:#fff; color:#08734e; font-size:.76rem; font-weight:800; text-decoration:none; white-space:nowrap; }
        .ap-view:hover { border-color:#08734e; background:#f0fdf4; }
        .ap-empty { padding:24px; text-align:center; color:#52665d; }
        .ap-note { margin-top:8px; padding:10px 14px; border-radius:10px; background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; font-size:0.84rem; }
        .ap-scroll-hint { display:none; }
        @media(max-width:700px) { .ap-search { flex-basis:100%; min-width:0; }.ap-filter { margin-left:auto; }.ap-results-head { align-items:flex-start; flex-direction:column; }.ap-scroll-hint { display:block; margin:0 0 8px; color:#374151; font-size:.9375rem; }.ap-table-card { border-radius:12px; }.content .ap-table { display:table; min-width:760px; max-width:none; overflow:visible; } }
    </style>

    <form method="GET" action="{{ route('projects.all') }}">
        <div class="ap-toolbar">
            <label class="ap-search" for="project-search">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="#5b7067" stroke-width="2"/><path d="M20 20l-3.5-3.5" stroke="#5b7067" stroke-width="2" stroke-linecap="round"/></svg>
                <input id="project-search" type="search" name="q" value="{{ $term }}" placeholder="Search by project title or organization..." aria-label="Search projects">
            </label>
            @foreach(array_filter(request()->only(['from', 'to', 'initiators', 'status_group'])) as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <details class="ap-filter" @if($activeStatuses) open @endif>
                <summary>
                    <x-ui-icon name="filter" :size="16" /> Filters
                    @if($activeStatuses)<span class="ap-filter-count">{{ count($activeStatuses) }}</span>@endif
                    <x-ui-icon name="chevron-down" :size="14" />
                </summary>
                <div class="ap-filter-panel">
                    <div class="ap-filter-heading"><strong>Project status</strong><span>Select one or more statuses</span></div>
                    <div class="ap-filter-options">
                        @foreach(\App\Models\Project::STATUS_LABELS as $statusKey => $label)
                            @php $statusCount = (int) ($statusCounts[$statusKey] ?? 0); @endphp
                            @if($statusCount > 0 || in_array($statusKey, $activeStatuses, true))
                                <label class="ap-filter-option">
                                    <input type="checkbox" name="statuses[]" value="{{ $statusKey }}" @checked(in_array($statusKey, $activeStatuses, true))>
                                    <span>{{ $label }}</span><small>{{ $statusCount }}</small>
                                </label>
                            @endif
                        @endforeach
                    </div>
                    <div class="ap-filter-actions">
                        <a class="ap-filter-clear" href="{{ route('projects.all', $chartContext) }}">Clear filters</a>
                        <button class="ap-filter-apply" type="submit">Apply filters</button>
                    </div>
                </div>
            </details>
        </div>
    </form>

    @if($chartContext || request('status_group'))
        <div role="status" style="margin-bottom:16px;padding:10px 14px;border:1px solid #d7eade;border-radius:10px;background:#f1faf5;color:#24563c;font-size:.85rem">
            Chart filter: {{ request('status_group') ? ucfirst(request('status_group')).' projects' : 'Projects' }}
            @if(request('from')) · From {{ request('from') }} @endif
            @if(request('to')) · Through {{ request('to') }} @endif
            @if(request('initiators')) · Organization initiators @endif
            <a href="{{ route('projects.all') }}" style="margin-left:10px;color:#08734e">Clear chart filters</a>
        </div>
    @endif

    <div class="ap-results-head">
        <span class="ap-result-count"><x-ui-icon name="file" :size="16" /> {{ $projects->total() }} {{ \Illuminate\Support\Str::plural('project', $projects->total()) }}</span>
        <span class="ap-result-note">{{ $activeStatuses ? count($activeStatuses).' status filters applied' : 'All project statuses' }}</span>
    </div>

    @if($projects->isNotEmpty())
        <p class="ap-scroll-hint" id="ap-scroll-hint">Scroll sideways to see all columns and actions.</p>
    @endif
    <div class="ap-table-card" @if($projects->isNotEmpty()) role="region" aria-label="Projects table" aria-describedby="ap-scroll-hint" tabindex="0" @endif>
        @if($projects->isEmpty())
            <div class="ap-empty">
                <div style="font-size:2rem; margin-bottom:10px">🔍</div>
                @if($term !== '' || $activeStatuses)
                    No projects match this search or filter.
                @else
                    No projects have been submitted yet.
                @endif
            </div>
        @else
            <table class="ap-table">
                <thead>
                    <tr><th scope="col">#</th><th scope="col">Project title</th><th scope="col">Organization</th><th scope="col">Status</th><th scope="col">Submitted on</th><th scope="col">Actions</th></tr>
                </thead>
                <tbody>
                    @foreach($projects as $p)
                        @php [$tBg, $tFg] = $statusTones[$p->status] ?? ['#f1f5f9', '#334155']; @endphp
                        <tr>
                            <td class="ap-row-number">{{ $projects->firstItem() + $loop->index }}</td>
                            <td><span class="ap-title">{{ $p->title }}</span><span class="ap-reference">{{ $p->reference() }}</span></td>
                            <td><span class="ap-meta"><x-organization-avatar :organization="$p->creator" :size="28" />{{ $p->creator->organization_name ?? $p->creator->name ?? 'Unknown organization' }}</span></td>
                            <td><span class="ap-status" style="background:{{ $tBg }}; color:{{ $tFg }}">{{ \App\Models\Project::statusLabel($p->status) }}</span></td>
                            <td class="ap-date">{{ $p->created_at->format('M d, Y') }}<small>{{ $p->created_at->diffForHumans() }}</small></td>
                            <td><a href="{{ route('projects.show_review', $p) }}" class="ap-view"><x-ui-icon name="eye" :size="15" /> View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if($projects->hasPages())
        <div style="margin-top:18px">
            {{ $projects->links('partials.pagination') }}
        </div>
    @endif
@endsection
