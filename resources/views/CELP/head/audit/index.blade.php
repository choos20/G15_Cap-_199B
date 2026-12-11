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
        $humanizeKey = static function (string $key): string {
            return [
                'ay' => 'Academic year',
                'from' => 'From date',
                'to' => 'To date',
                'term' => 'Search term',
                'respondent_type' => 'Respondent type',
                'average_rating_min' => 'Minimum average rating',
                'average_rating_max' => 'Maximum average rating',
                'response_rate_min' => 'Minimum response rate',
                'response_rate_max' => 'Maximum response rate',
            ][$key] ?? \Illuminate\Support\Str::headline(str_replace('.', ' ', $key));
        };
        $humanizeValue = static function ($value): string {
            if (is_bool($value)) {
                return $value ? 'Yes' : 'No';
            }

            if (is_array($value)) {
                return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            $value = (string) $value;

            return match (strtolower($value)) {
                'all' => 'All',
                'desc' => 'Newest first',
                'asc' => 'Oldest first',
                'filtered_results' => 'Filtered results',
                'docx' => 'DOCX',
                'xlsx' => 'XLSX',
                'csv' => 'CSV',
                default => $value,
            };
        };
        $humanizeAction = static function (string $action): string {
            return str_replace(
                ['Csa', 'Mfa', 'Celp'],
                ['CSA', 'MFA', 'CELP'],
                \Illuminate\Support\Str::headline(str_replace(['.', '_'], ' ', $action))
            );
        };
    @endphp

    <style>
        .al-filter-reset, .al-filter-apply { display:inline-flex; align-items:center; justify-content:center; min-height:36px; padding:7px 12px; border-radius:8px; font:inherit; font-size:.8rem; font-weight:800; text-decoration:none; cursor:pointer; }
        .al-filter-reset { border:1px solid #cbd5e1; background:#fff; color:#475569; }
        .al-filter-reset:hover { background:#f8fafc; }
        .al-filter-apply { border:1px solid #0b6a4a; background:#0b6a4a; color:#fff; }
        .al-filter-apply:hover { background:#075239; }
        .al-count { margin-left:auto; padding:8px 14px; border-radius:999px; background:#f1f5f9; color:#334155; font-size:.88rem; font-weight:800; white-space:nowrap; }

        .al-table-panel { min-width:0; max-width:100%; overflow:hidden; padding:0; }
        .al-table-wrap { max-width:100%; overflow-x:auto; overscroll-behavior-x:contain; }
        .al-table { width:100%; min-width:1640px; table-layout:fixed; border-collapse:collapse; text-align:left; font-family:var(--font-sans); }
        .al-table col:nth-child(1) { width:12%; }
        .al-table col:nth-child(2) { width:9%; }
        .al-table col:nth-child(3) { width:23%; }
        .al-table col:nth-child(4) { width:16%; }
        .al-table col:nth-child(5) { width:14%; }
        .al-table col:nth-child(6) { width:26%; }
        .al-table th { padding:12px 16px; border-bottom:1px solid #e5ebe8; background:#f8faf9; color:#52665d; font-size:12px; font-weight:600; letter-spacing:.05em; text-transform:uppercase; white-space:nowrap; }
        .al-table td { padding:14px 16px; border-bottom:1px solid #eef2f0; color:#334155; vertical-align:top; font-size:14px; font-weight:400; }
        /* Scoped overrides for the shared content typography's minimum sizes. */
        .content .al-table th { font-size:12px !important; }
        .content .al-table td { font-size:14px !important; }
        .al-table small, .al-table .al-action-key, .al-table .al-action, .al-table .al-category,
        .al-table .al-detail, .al-table .al-detail-item, .content .al-table dt, .content .al-table dd { font-size:12px !important; }
        .al-table .al-action, .al-table .al-category, .al-table .al-detail dt { font-weight:600; }
        .al-table tbody tr:last-child td { border-bottom:0; }
        .al-table tbody tr:hover { background:#fbfdfc; }
        .al-when { width:150px; color:#52665d; line-height:1.45; }
        .al-when strong { display:block; color:#0f172a; font-weight:700; }
        .al-when small { display:block; margin-top:3px; color:#718079; font-size:.74rem; }
        .al-action { display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:999px; font-size:.74rem; font-weight:800; white-space:nowrap; }
        .al-action-key { display:block; margin-top:6px; color:#718079; font-size:.72rem; overflow-wrap:anywhere; }
        .al-summary { margin-top:6px; color:#0f172a; line-height:1.45; }
        .al-category { display:inline-flex; padding:4px 8px; border:1px solid #dce8e1; border-radius:999px; background:#f4faf7; color:#0b6a4a; font-size:.7rem; font-weight:800; white-space:nowrap; }
        .al-target { width:180px; color:#334155; line-height:1.45; }
        .al-target-name { color:#0f172a; font-weight:400; }
        .al-actor strong { display:block; color:#0f172a; font-weight:700; }
        .al-actor small { display:block; margin-top:3px; color:#52665d; font-size:.76rem; }
        .al-details { display:flex; flex-wrap:wrap; gap:6px; margin:0; }
        .al-detail { display:inline-flex; align-items:baseline; gap:4px; padding:5px 8px; border:1px solid #e2e8f0; border-radius:8px; background:#f8fafc; color:#475569; font-size:.74rem; line-height:1.35; }
        .al-detail--group { display:block; flex-basis:100%; }
        .al-detail--group > dt { margin-bottom:5px; }
        .al-detail-items { display:flex; flex-wrap:wrap; gap:5px; }
        .al-detail-item { display:inline-flex; gap:4px; padding:3px 6px; border:1px solid #e2e8f0; border-radius:6px; background:#fff; font-size:.71rem; }
        .al-detail-item strong { color:#334155; }
        .al-detail dt { color:#334155; font-weight:800; }
        .al-detail dd { margin:0; overflow-wrap:anywhere; }
        .al-no-details { color:#94a3b8; }
        /* Fixed-height columns flow additional text sideways without discarding it.
           The outer cell viewport exposes those columns with native scrolling. */
        .al-cell-scroll { max-width:100%; overflow-x:auto; overscroll-behavior-x:contain; scrollbar-width:thin; scrollbar-color:#87b6a1 #f4faf7; }
        .al-cell-flow { height:44px; line-height:22px; column-count:1; column-fill:auto; column-gap:20px; white-space:normal; overflow-wrap:anywhere; }
        .al-cell-flow strong, .al-cell-flow small, .al-cell-flow .al-action-key, .al-cell-flow .al-summary { display:inline; margin:0; line-height:inherit; }
        .al-cell-flow small, .al-cell-flow .al-action-key { margin-left:6px; }
        .al-cell-flow .al-summary::before { content:' '; }
        .al-cell-flow .al-action, .al-cell-flow .al-category { display:inline; padding:2px 7px; white-space:normal; line-height:inherit; box-decoration-break:clone; -webkit-box-decoration-break:clone; }
        .al-cell-flow .al-details { display:block; margin:0; line-height:inherit; }
        .al-cell-flow .al-detail, .al-cell-flow .al-detail--group, .al-cell-flow .al-detail-items, .al-cell-flow .al-detail-item { display:inline; margin:0; padding:0; border:0; background:transparent; line-height:inherit; }
        .al-cell-flow .al-detail dt, .al-cell-flow .al-detail dd { display:inline; margin:0; line-height:inherit; }
        .al-cell-flow .al-detail dt::after { content:': '; }
        .al-cell-flow .al-detail::after, .al-cell-flow .al-detail-item::after { content:'; '; color:#718079; }
        .al-cell-scroll:focus-visible, .al-table-wrap:focus-visible { outline:2px solid #0b6a4a; outline-offset:-2px; }
        .al-empty { display:grid; justify-items:center; gap:10px; padding:48px; color:#52665d; text-align:center; }
        .al-empty svg { color:#0b6a4a; }
        .al-toolbar { display:grid; grid-template-columns:minmax(220px,1.5fr) repeat(4,minmax(145px,1fr)); align-items:end; gap:12px; padding:16px; border:1px solid #e5e7eb; border-radius:16px; background:#fff; box-shadow:0 6px 18px rgba(15,23,42,.04); }
        .al-field { min-width:0; }
        .al-field label { display:block; margin-bottom:6px; color:#52665d; font-size:.75rem; font-weight:600; letter-spacing:.04em; text-transform:uppercase; }
        .al-field input, .al-field select { display:block; box-sizing:border-box; width:100%; min-width:0; min-height:42px; padding:9px 10px; border:1px solid #dbe3ea; border-radius:9px; background:#fff; color:#0f172a; font:inherit; font-size:14px; }
        .al-field input:focus-visible, .al-field select:focus-visible, .al-filter-reset:focus-visible, .al-filter-apply:focus-visible { outline:2px solid #0b6a4a; outline-offset:2px; }
        .al-toolbar-actions { grid-column:1 / -1; display:flex; align-items:center; flex-wrap:wrap; gap:10px; }
        .al-toolbar-actions .al-filter-apply, .al-toolbar-actions .al-filter-reset { min-height:42px; padding:9px 16px; }
        .al-filter-error { margin:0 0 16px; padding:12px 16px; border:1px solid #fecaca; border-radius:10px; background:#fff1f2; color:#991b1b; }
        @media (max-width:1200px) { .al-toolbar { grid-template-columns:repeat(2,minmax(0,1fr)); } .al-field-search { grid-column:1 / -1; } }
        @media (max-width:600px) {
            .al-toolbar { grid-template-columns:minmax(0,1fr); }
        }
    </style>

    @include('partials.audit_navigation')

    @if($errors->any())
        <div class="al-filter-error" role="alert">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form method="GET" action="{{ route('audit.index') }}" class="al-toolbar">
        <div class="al-field al-field-search">
            <label for="audit-q">Search</label>
            <input id="audit-q" type="search" name="q" value="{{ old('q', $term) }}" maxlength="255" placeholder="Action, person, or subject...">
        </div>
        <div class="al-field">
            <label for="audit-role">Performed by role</label>
            <select id="audit-role" name="role">
                <option value="">All roles</option>
                @foreach($roleOptions as $option)<option value="{{ $option }}" @selected(old('role', $role) === $option)>{{ role_label($option) }}</option>@endforeach
            </select>
        </div>
        <div class="al-field">
            <label for="audit-category">Category</label>
            <select id="audit-category" name="scope">
                <option value="">All categories</option>
                @foreach(['account' => 'Accounts', 'project' => 'Projects', 'workflow' => 'Workflow assignments', 'other' => 'Other'] as $scopeKey => $scopeLabel)
                    <option value="{{ $scopeKey }}" @selected(old('scope', $scope) === $scopeKey)>{{ $scopeLabel }} ({{ $scopeCounts[$scopeKey] }})</option>
                @endforeach
            </select>
        </div>
        <div class="al-field">
            <label for="audit-from">From</label>
            <input id="audit-from" class="pl-date-control" type="date" name="from" value="{{ old('from', $from) }}">
        </div>
        <div class="al-field">
            <label for="audit-to">To</label>
            <input id="audit-to" class="pl-date-control" type="date" name="to" value="{{ old('to', $to) }}">
        </div>
        <div class="al-toolbar-actions">
            <button class="al-filter-apply" type="submit">Apply filters</button>
            <a class="al-filter-reset" href="{{ route('audit.index') }}">Reset</a>
            <span class="al-count" role="status">
            {{ $entries->total() }} {{ \Illuminate\Support\Str::plural('entry', $entries->total()) }}
            </span>
        </div>
    </form>

    <div class="card al-table-panel">
        @if($entries->isEmpty())
            <div class="al-empty">
                <x-ui-icon name="clipboard" :size="30" />
                @if($term !== '' || $scope || $role !== '' || $from !== '' || $to !== '')
                    No entries match this search or filter.
                @else
                    Nothing has been recorded yet. Account and review actions will appear here as they happen.
                @endif
            </div>
        @else
            <div class="al-table-wrap" tabindex="0" role="region" aria-label="System audit trail table, scroll horizontally to view all columns">
                <table class="al-table">
                    <colgroup><col><col><col><col><col><col></colgroup>
                    <thead>
                        <tr><th scope="col">Date &amp; time</th><th scope="col">Category</th><th scope="col">Action</th><th scope="col">Target / subject</th><th scope="col">Performed by</th><th scope="col">Details</th></tr>
                    </thead>
                    <tbody>
                        @foreach($entries as $entry)
                            @php
                                [$aBg, $aFg, $aLabel] = $actionTones[$entry->action] ?? ['#f1f5f9', '#334155', $humanizeAction($entry->action)];
                                $category = str_starts_with($entry->action, 'account.')
                                    ? 'Accounts'
                                    : (str_starts_with($entry->action, 'project.')
                                        ? 'Projects'
                                        : (str_starts_with($entry->action, 'workflow.') ? 'Workflow' : 'Other'));
                                $target = $entry->subject_label ?: match (true) {
                                    str_starts_with($entry->action, 'account.') => 'Account',
                                    str_starts_with($entry->action, 'project.') => 'Project',
                                    str_starts_with($entry->action, 'workflow.') => 'Workflow assignment',
                                    str_starts_with($entry->action, 'evaluation_results.') => 'Evaluation results',
                                    default => '—',
                                };
                                $details = [];
                                foreach ((array) $entry->context as $key => $value) {
                                    if ($value === null || $value === '') {
                                        continue;
                                    }

                                    if (is_array($value)) {
                                        $nested = [];
                                        foreach ($value as $nestedKey => $nestedValue) {
                                            if ($nestedValue !== null && $nestedValue !== '') {
                                                $nested[] = ['label' => $humanizeKey((string) $nestedKey), 'value' => $humanizeValue($nestedValue)];
                                            }
                                        }

                                        if ($nested !== []) {
                                            $details[] = ['label' => $key === 'filters' ? 'Active filters' : $humanizeKey((string) $key), 'items' => $nested];
                                        }

                                        continue;
                                    }

                                    $details[] = ['label' => $humanizeKey((string) $key), 'value' => $humanizeValue($value)];
                                }
                            @endphp
                            <tr>
                                <td class="al-when">
                                    <div class="al-cell-scroll" tabindex="0" role="region" aria-label="Full date and time"><div class="al-cell-flow">
                                    <strong>{{ $entry->created_at->format('M j, Y') }}</strong>
                                    <span>{{ $entry->created_at->format('g:i A') }}</span>
                                    <small>{{ $entry->created_at->diffForHumans() }}</small>
                                    </div></div>
                                </td>
                                <td><div class="al-cell-scroll" tabindex="0" role="region" aria-label="Full category"><div class="al-cell-flow"><span class="al-category">{{ $category }}</span></div></div></td>
                                <td>
                                    <div class="al-cell-scroll" tabindex="0" role="region" aria-label="Full action and description"><div class="al-cell-flow">
                                    <span class="al-action" style="background:{{ $aBg }}; color:{{ $aFg }}">{{ $aLabel }}</span>
                                    <span class="al-action-key">{{ $entry->action }}</span>
                                    <span class="al-summary">{{ $entry->summary }}</span>
                                    </div></div>
                                </td>
                                <td class="al-target">
                                    <div class="al-cell-scroll" tabindex="0" role="region" aria-label="Full target or subject"><div class="al-cell-flow">
                                    <span class="al-target-name">{{ $target }}</span>
                                    </div></div>
                                </td>
                                <td class="al-actor">
                                    <div class="al-cell-scroll" tabindex="0" role="region" aria-label="Full performer name and role"><div class="al-cell-flow">
                                    <strong>{{ $entry->actor_name }}</strong>
                                    @if($entry->actor_role)<small>{{ role_label($entry->actor_role) }}</small>@endif
                                    </div></div>
                                </td>
                                <td>
                                    <div class="al-cell-scroll" tabindex="0" role="region" aria-label="Full audit details"><div class="al-cell-flow">
                                    @if($details !== [])
                                        <dl class="al-details">
                                            @foreach($details as $detail)
                                                @if(isset($detail['items']))
                                                    <div class="al-detail al-detail--group">
                                                        <dt>{{ $detail['label'] }}</dt>
                                                        <dd class="al-detail-items">
                                                            @foreach($detail['items'] as $item)<span class="al-detail-item"><strong>{{ $item['label'] }}:</strong> {{ $item['value'] }}</span>@endforeach
                                                        </dd>
                                                    </div>
                                                @else
                                                    <div class="al-detail"><dt>{{ $detail['label'] }}</dt><dd>{{ $detail['value'] }}</dd></div>
                                                @endif
                                            @endforeach
                                        </dl>
                                    @else
                                        <span class="al-no-details">—</span>
                                    @endif
                                    </div></div>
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
