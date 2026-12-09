@extends('layouts.admin')

@section('title', 'System Audit Trail')
@section('subtitle', 'Who changed what, and when')

@section('content')
    @php
        $actionTones = [
            'account.created' => ['#eff6ff', '#1d4ed8', 'Account created'],
            'account.reactivated' => ['#ecfdf5', '#047857', 'Account reactivated'],
            'account.deactivated' => ['#fef2f2', '#b91c1c', 'Account deactivated'],
            'workflow.assignment_changed' => ['#ecfdf5', '#047857', 'Workflow assignment changed'],
            'project.advanced' => ['#ecfdf5', '#047857', 'Project advanced'],
            'project.returned' => ['#fef2f2', '#b91c1c', 'Project returned'],
        ];
    @endphp

    <style>
        .al-nav-shell { display:flex; justify-content:flex-end; margin-bottom:16px; }
        .al-nav { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:8px; }
        .al-nav a { display:inline-flex; align-items:center; gap:7px; min-height:38px; padding:8px 13px; border:1px solid #dce5e0; border-radius:9px; background:#fff; color:#315247; font-size:.82rem; font-weight:750; text-decoration:none; }
        .al-nav a:hover { border-color:#9ed7bf; background:#f0fdf7; color:#0b6a4a; }
        .al-nav a.is-current { border-color:#0b6a4a; background:#0b6a4a; color:#fff; }
        .al-toolbar { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:16px; }
        .al-search { display:flex; flex:1 1 360px; align-items:center; gap:8px; min-width:220px; padding:8px 14px; border:1px solid #e2e8f0; border-radius:999px; background:#fff; }
        .al-search input { border:none; outline:none; font:inherit; font-size:.92rem; width:100%; background:transparent; color:#0f172a; }
        .al-filter { position:relative; flex:0 0 auto; }
        .al-filter summary { display:inline-flex; align-items:center; gap:7px; min-height:40px; padding:8px 13px; border:1px solid #0b6a4a; border-radius:9px; background:#fff; color:#0b6a4a; font-size:.84rem; font-weight:800; cursor:pointer; list-style:none; }
        .al-filter summary::-webkit-details-marker { display:none; }
        .al-filter summary:hover, .al-filter[open] summary { background:#ecfdf5; }
        .al-filter-menu { position:absolute; top:calc(100% + 8px); right:0; z-index:30; width:min(310px,calc(100vw - 30px)); padding:14px; border:1px solid #dce5e0; border-radius:14px; background:#fff; box-shadow:0 16px 34px rgba(15,23,42,.14); }
        .al-filter-menu fieldset { display:grid; gap:6px; margin:0; padding:0; border:0; }
        .al-filter-menu legend { margin-bottom:5px; color:#52665d; font-size:.7rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; }
        .al-filter-option { display:flex; align-items:center; gap:9px; padding:8px 9px; border-radius:9px; color:#334155; font-size:.84rem; cursor:pointer; }
        .al-filter-option:hover, .al-filter-option:focus-within { background:#f4faf7; }
        .al-filter-option input { accent-color:#0b6a4a; }
        .al-filter-option-copy { display:flex; flex:1; align-items:center; justify-content:space-between; gap:12px; }
        .al-filter-option input:checked + .al-filter-option-copy { color:#0b6a4a; font-weight:800; }
        .al-filter-count { color:#64746c; font-variant-numeric:tabular-nums; }
        .al-filter-option input:checked + .al-filter-option-copy .al-filter-count { color:#0b6a4a; }
        .al-filter-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:12px; padding-top:12px; border-top:1px solid #e8efeb; }
        .al-filter-reset, .al-filter-apply { display:inline-flex; align-items:center; justify-content:center; min-height:36px; padding:7px 12px; border-radius:8px; font:inherit; font-size:.8rem; font-weight:800; text-decoration:none; cursor:pointer; }
        .al-filter-reset { border:1px solid #cbd5e1; background:#fff; color:#475569; }
        .al-filter-reset:hover { background:#f8fafc; }
        .al-filter-apply { border:1px solid #0b6a4a; background:#0b6a4a; color:#fff; }
        .al-filter-apply:hover { background:#075239; }
        .al-count { margin-left:auto; padding:8px 14px; border-radius:999px; background:#f1f5f9; color:#334155; font-size:.88rem; font-weight:800; white-space:nowrap; }

        .al-table-panel { overflow:hidden; padding:0; }
        .al-table-wrap { overflow-x:auto; }
        .al-table { width:100%; min-width:760px; border-collapse:collapse; text-align:left; }
        .al-table th { padding:12px 16px; border-bottom:1px solid #e5ebe8; background:#f8faf9; color:#52665d; font-size:.7rem; letter-spacing:.05em; text-transform:uppercase; }
        .al-table td { padding:14px 16px; border-bottom:1px solid #eef2f0; color:#334155; vertical-align:top; font-size:.84rem; }
        .al-table tbody tr:last-child td { border-bottom:0; }
        .al-table tbody tr:hover { background:#fbfdfc; }
        .al-when { width:150px; color:#52665d; line-height:1.45; }
        .al-when strong { display:block; color:#0f172a; font-weight:700; }
        .al-when small { display:block; margin-top:3px; color:#718079; font-size:.74rem; }
        .al-action { display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:999px; font-size:.74rem; font-weight:800; white-space:nowrap; }
        .al-action-key { display:block; margin-top:6px; color:#718079; font-size:.72rem; overflow-wrap:anywhere; }
        .al-summary { margin-top:6px; color:#0f172a; line-height:1.45; }
        .al-actor strong { display:block; color:#0f172a; font-weight:700; }
        .al-actor small { display:block; margin-top:3px; color:#52665d; font-size:.76rem; }
        .al-details { display:flex; flex-wrap:wrap; gap:6px; margin:0; }
        .al-detail { display:inline-flex; align-items:baseline; gap:4px; padding:5px 8px; border:1px solid #e2e8f0; border-radius:8px; background:#f8fafc; color:#475569; font-size:.74rem; line-height:1.35; }
        .al-detail dt { color:#334155; font-weight:800; }
        .al-detail dd { margin:0; overflow-wrap:anywhere; }
        .al-no-details { color:#94a3b8; }
        .al-empty { display:grid; justify-items:center; gap:10px; padding:48px; color:#52665d; text-align:center; }
        .al-empty svg { color:#0b6a4a; }
        @media (max-width:720px) {
            .al-nav-shell { justify-content:flex-start; overflow-x:auto; }
            .al-nav { flex-wrap:nowrap; justify-content:flex-start; min-width:max-content; }
            .al-toolbar { align-items:stretch; }
            .al-search { flex-basis:100%; width:100%; }
            .al-filter { margin-left:0; }
            .al-count { margin-left:auto; }
        }
    </style>

    <div class="al-nav-shell">
        <nav class="al-nav" aria-label="Audit views">
            <a href="{{ route('security.audit_center') }}">Audit Center</a>
            <a href="{{ route('login-audit.index') }}">Login &amp; Security Activity</a>
            <a class="is-current" href="{{ route('audit.index') }}" aria-current="page">System Audit Trail</a>
            <a href="{{ route('account.security') }}">My security</a>
        </nav>
    </div>

    <form method="GET" action="{{ route('audit.index') }}" class="al-toolbar">
        <div class="al-search">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="#5b7067" stroke-width="2"/><path d="M20 20l-3.5-3.5" stroke="#5b7067" stroke-width="2" stroke-linecap="round"/></svg>
            <input type="search" name="q" value="{{ $term }}" placeholder="Search action, person, or subject..." aria-label="Search audit log">
        </div>

        <details class="al-filter">
            <summary>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16l-6.3 7.2v5.3l-3.4 1.5v-6.8L4 5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                Filter
            </summary>
            <div class="al-filter-menu">
                <fieldset>
                    <legend>Category</legend>
                    <label class="al-filter-option">
                        <input type="radio" name="scope" value="" @checked($scope === null)>
                        <span class="al-filter-option-copy"><span>All</span><span class="al-filter-count">{{ $totalEntries }}</span></span>
                    </label>
                    @foreach(['account' => 'Accounts', 'project' => 'Projects', 'workflow' => 'Workflow assignments', 'other' => 'Other'] as $scopeKey => $scopeLabel)
                        <label class="al-filter-option">
                            <input type="radio" name="scope" value="{{ $scopeKey }}" @checked($scope === $scopeKey)>
                            <span class="al-filter-option-copy"><span>{{ $scopeLabel }}</span><span class="al-filter-count">{{ $scopeCounts[$scopeKey] }}</span></span>
                        </label>
                    @endforeach
                </fieldset>
                <div class="al-filter-actions">
                    <a class="al-filter-reset" href="{{ route('audit.index') }}">Reset</a>
                    <button class="al-filter-apply" type="submit">Apply</button>
                </div>
            </div>
        </details>

        <span class="al-count">
            {{ $entries->total() }} {{ \Illuminate\Support\Str::plural('entry', $entries->total()) }}
        </span>
    </form>

    <div class="card al-table-panel">
        @if($entries->isEmpty())
            <div class="al-empty">
                <x-ui-icon name="clipboard" :size="30" />
                @if($term !== '' || $scope)
                    No entries match this search or filter.
                @else
                    Nothing has been recorded yet. Account and review actions will appear here as they happen.
                @endif
            </div>
        @else
            <div class="al-table-wrap">
                <table class="al-table">
                    <thead>
                        <tr><th scope="col">Date &amp; time</th><th scope="col">Action</th><th scope="col">Performed by</th><th scope="col">Details</th></tr>
                    </thead>
                    <tbody>
                        @foreach($entries as $entry)
                            @php
                                [$aBg, $aFg, $aLabel] = $actionTones[$entry->action] ?? ['#f1f5f9', '#334155', \Illuminate\Support\Str::headline($entry->action)];
                            @endphp
                            <tr>
                                <td class="al-when">
                                    <strong>{{ $entry->created_at->format('M j, Y') }}</strong>
                                    <span>{{ $entry->created_at->format('g:i A') }}</span>
                                    <small>{{ $entry->created_at->diffForHumans() }}</small>
                                </td>
                                <td>
                                    <span class="al-action" style="background:{{ $aBg }}; color:{{ $aFg }}">{{ $aLabel }}</span>
                                    <span class="al-action-key">{{ $entry->action }}</span>
                                    <div class="al-summary">{{ $entry->summary }}</div>
                                </td>
                                <td class="al-actor">
                                    <strong>{{ $entry->actor_name }}</strong>
                                    @if($entry->actor_role)<small>{{ role_label($entry->actor_role) }}</small>@endif
                                </td>
                                <td>
                                    @if(!empty($entry->context))
                                        <dl class="al-details">
                                            @foreach($entry->context as $key => $value)
                                                <div class="al-detail"><dt>{{ ucfirst(str_replace('_', ' ', $key)) }}</dt><dd>{{ is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $value }}</dd></div>
                                            @endforeach
                                        </dl>
                                    @else
                                        <span class="al-no-details">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if($entries->hasPages())
        <div style="margin-top:18px">
            {{ $entries->links('partials.pagination') }}
        </div>
    @endif
@endsection
