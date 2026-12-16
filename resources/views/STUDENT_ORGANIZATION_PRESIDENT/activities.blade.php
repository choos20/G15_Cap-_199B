@extends('layouts.admin')

@section('title', 'My Activities')
@section('subtitle', 'Activities & Volunteers')

@section('content')
    @php
        $tabs = [
            'all' => 'All activities',
            'drafts' => 'Drafts',
            'published' => 'Published',
            'completed' => 'Completed',
        ];
        $emptyMessages = [
            'all' => 'No activities found.',
            'drafts' => 'No draft activities.',
            'published' => 'No published activities.',
            'completed' => 'No completed activities.',
        ];
        $hasFilters = $queryText !== '' || $dateFilter !== 'all';
        $tabQuery = request()->except(['page', 'tab']);
    @endphp

    <style>
        .ia-page { width:100%; min-width:0; color:#17231e; }
        .ia-page .sr-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
        .ia-shell { width:100%; overflow:hidden; border:1px solid #dbe8e0; border-radius:16px; background:#fff; box-shadow:0 8px 24px rgba(15,53,39,.05); }
        .ia-header { display:flex; align-items:flex-start; justify-content:space-between; gap:20px; padding:26px 28px 0; }
        .ia-kicker { color:#0b7656; font-size:.76rem; font-weight:850; letter-spacing:.12em; text-transform:uppercase; }
        .ia-title { margin:4px 0 0; color:#111b17; font-size:clamp(1.65rem,2.5vw,2.15rem); line-height:1.15; letter-spacing:-.03em; }
        .ia-manage { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:42px; padding:9px 15px; border:1px solid #0b6a4a; border-radius:9px; background:#fff; color:#0b6a4a; font:inherit; font-size:.86rem; font-weight:800; text-decoration:none; white-space:nowrap; transition:background 160ms ease, color 160ms ease, transform 160ms ease; }
        .ia-manage:hover { background:#effaf3; transform:translateY(-1px); }
        .ia-tabs { display:flex; align-items:flex-end; gap:4px; min-width:0; overflow-x:auto; margin:22px 28px 0; border-bottom:1px solid #d7e3dc; scrollbar-width:thin; }
        .ia-tab { display:inline-flex; align-items:center; gap:8px; min-height:48px; padding:0 16px; border-bottom:3px solid transparent; color:#3d5148; font-size:.9rem; font-weight:750; text-decoration:none; white-space:nowrap; transition:color 160ms ease, border-color 160ms ease, background 160ms ease; }
        .ia-tab:hover { color:#0b7656; background:#f7fcf9; }
        .ia-tab.is-active { border-color:#087c5b; color:#087c5b; }
        .ia-tab__count { display:inline-flex; align-items:center; justify-content:center; min-width:25px; height:23px; padding:0 7px; border-radius:999px; background:#edf3ef; color:#52665d; font-size:.74rem; font-weight:850; }
        .ia-tab.is-active .ia-tab__count { background:#dff4e8; color:#087c5b; }
        .ia-toolbar { display:flex; align-items:center; gap:12px; padding:20px 28px 18px; }
        .ia-search { position:relative; flex:1 1 auto; min-width:220px; }
        .ia-search svg { position:absolute; top:50%; left:13px; color:#667970; transform:translateY(-50%); pointer-events:none; }
        .ia-search input, .ia-date-select, .ia-date-input { width:100%; min-height:43px; border:1px solid #cbd9d1; border-radius:9px; background:#fff; color:#17231e; font:inherit; font-size:.86rem; transition:border-color 160ms ease, box-shadow 160ms ease; }
        .ia-search input { padding:10px 13px 10px 40px; }
        .ia-date-wrap { position:relative; flex:0 1 235px; min-width:180px; }
        .ia-date-wrap > svg { position:absolute; top:50%; left:13px; z-index:1; color:#0b7656; transform:translateY(-50%); pointer-events:none; }
        .ia-date-select { padding:10px 34px 10px 40px; appearance:auto; }
        .ia-date-input { padding:10px 12px; }
        .ia-search input:focus, .ia-date-select:focus, .ia-date-input:focus { border-color:#0b7656; outline:0; box-shadow:0 0 0 3px rgba(8,124,91,.12); }
        .ia-reset { flex:0 0 auto; color:#0b6a4a; font-size:.86rem; font-weight:800; text-decoration:underline; text-underline-offset:3px; }
        .ia-reset:hover { color:#064e3b; }
        .ia-custom-dates { display:flex; align-items:center; gap:8px; flex:0 1 320px; }
        .ia-custom-dates .ia-date-input { min-width:0; }
        .ia-table-wrap { margin:0 22px; overflow-x:auto; border:1px solid #dce6e1; border-radius:11px; }
        .ia-table { width:100%; min-width:820px; border-collapse:collapse; table-layout:fixed; }
        .ia-table thead { background:#f2f5f4; }
        .ia-table th { padding:13px 16px; color:#3b4d45; font-size:.76rem; font-weight:850; letter-spacing:.045em; text-align:left; text-transform:uppercase; }
        .ia-table th:nth-child(1) { width:32%; }
        .ia-table th:nth-child(2) { width:18%; }
        .ia-table th:nth-child(3) { width:18%; text-align:center; }
        .ia-table th:nth-child(4) { width:15%; }
        .ia-table th:nth-child(5) { width:17%; text-align:right; }
        .ia-table td { padding:16px; border-top:1px solid #e2e9e5; vertical-align:middle; }
        .ia-table tbody tr { transition:background 160ms ease; }
        .ia-table tbody tr:hover { background:#fbfefc; }
        .ia-activity-link { display:block; color:#17231e; font-size:.96rem; font-weight:850; line-height:1.35; text-decoration:none; }
        .ia-activity-link:hover { color:#0b7656; }
        .ia-location { display:flex; align-items:center; gap:6px; margin-top:5px; color:#687970; font-size:.78rem; line-height:1.35; }
        .ia-location svg { flex:0 0 auto; color:#0b7656; }
        .ia-schedule-date { display:block; color:#26382f; font-size:.87rem; font-weight:800; }
        .ia-schedule-time { display:block; margin-top:3px; color:#6a7c73; font-size:.78rem; }
        .ia-count { color:#26382f; font-size:.95rem; font-weight:850; text-align:center; }
        .ia-status { display:inline-flex; align-items:center; min-height:28px; padding:4px 10px; border-radius:999px; font-size:.76rem; font-weight:850; }
        .ia-status--draft { background:#eef1f2; color:#53616a; }
        .ia-status--published { background:#e0efff; color:#1764b0; }
        .ia-status--completed { background:#d9f5e5; color:#087c5b; }
        .ia-ready { display:block; margin-top:6px; color:#087c5b; font-size:.75rem; font-weight:750; line-height:1.25; }
        .ia-action-cell { text-align:right; }
        .ia-action-stack { display:flex; align-items:flex-end; flex-direction:column; gap:5px; }
        .ia-action, .ia-action-form button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:38px; padding:8px 12px; border:1px solid #bdd6c8; border-radius:8px; background:#fff; color:#27624a; font:inherit; font-size:.78rem; font-weight:850; text-decoration:none; white-space:nowrap; cursor:pointer; transition:background 160ms ease, border-color 160ms ease, color 160ms ease, transform 160ms ease; }
        .ia-action:hover, .ia-action-form button:hover { border-color:#0b7656; background:#effaf3; color:#0b6a4a; transform:translateY(-1px); }
        .ia-action--primary, .ia-action-form button.ia-action--primary { border-color:#087c5b; background:#087c5b; color:#fff; }
        .ia-action--primary:hover, .ia-action-form button.ia-action--primary:hover { border-color:#065f46; background:#065f46; color:#fff; }
        .ia-action-form { margin:0; }
        .ia-empty { margin:0 22px; padding:44px 20px; border:1px dashed #b9d5c4; border-radius:11px; background:#fbfefc; color:#52665d; text-align:center; }
        .ia-empty h2 { margin:0; color:#26382f; font-size:1rem; }
        .ia-empty p { margin:7px 0 0; color:#6a7c73; font-size:.86rem; }
        .ia-pagination { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:18px 28px 24px; }
        .ia-pagination__range { color:#5c7066; font-size:.82rem; font-variant-numeric:tabular-nums; }
        .ia-pagination__nav { display:flex; align-items:center; gap:6px; }
        .ia-page-link, .ia-page-current { display:inline-flex; align-items:center; justify-content:center; min-width:36px; height:36px; padding:0 8px; border:1px solid transparent; border-radius:8px; font-size:.8rem; font-weight:800; text-decoration:none; }
        .ia-page-link { border-color:#d9e5df; color:#3e5147; background:#fff; transition:background 160ms ease, border-color 160ms ease, color 160ms ease; }
        .ia-page-link:hover { border-color:#a9cdb8; background:#effaf3; color:#087c5b; }
        .ia-page-current { border-color:#087c5b; background:#087c5b; color:#fff; }
        .ia-page-disabled { color:#b1beb8; border-color:#edf1ef; background:#fafcfb; }
        @media(max-width:760px) {
            .ia-header { padding:22px 20px 0; }
            .ia-manage { width:100%; }
            .ia-tabs { margin-right:20px; margin-left:20px; }
            .ia-toolbar { align-items:stretch; flex-direction:column; padding:18px 20px; }
            .ia-search, .ia-date-wrap, .ia-custom-dates { width:100%; max-width:none; flex-basis:auto; }
            .ia-custom-dates { display:grid; grid-template-columns:1fr 1fr; }
            .ia-table-wrap { margin:0 20px; overflow:visible; border:0; }
            .ia-table { min-width:0; }
            .ia-table, .ia-table tbody, .ia-table tr, .ia-table td { display:block; width:100%; }
            .ia-table thead { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); }
            .ia-table tbody { display:grid; gap:10px; }
            .ia-table tr { padding:15px; border:1px solid #dce6e1; border-radius:11px; background:#fff; }
            .ia-table td { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; padding:7px 0; border:0; text-align:right; }
            .ia-table td::before { content:attr(data-label); flex:0 0 118px; color:#75847d; font-size:.7rem; font-weight:850; letter-spacing:.04em; text-align:left; text-transform:uppercase; }
            .ia-table td.ia-activity-cell { display:block; padding-top:0; text-align:left; }
            .ia-table td.ia-activity-cell::before { display:none; }
            .ia-table td.ia-schedule-cell { text-align:right; }
            .ia-table td.ia-count-cell { align-items:center; }
            .ia-table td.ia-status-cell { align-items:center; }
            .ia-table td.ia-action-cell { display:block; padding-bottom:0; text-align:left; }
            .ia-table td.ia-action-cell::before { display:none; }
            .ia-action-stack { align-items:stretch; }
            .ia-action, .ia-action-form, .ia-action-form button { width:100%; }
            .ia-ready { text-align:right; }
            .ia-pagination { align-items:flex-start; flex-direction:column; padding:18px 20px 22px; }
            .ia-pagination__nav { width:100%; justify-content:flex-end; }
        }
    </style>

    <div class="ia-page">
        @if(session('status'))
            <div class="card" role="status" style="margin-bottom:16px; padding:13px 16px; border-left:4px solid #16a34a; background:#effaf3; color:#1f563f">{{ session('status') }}</div>
        @endif

        <section class="ia-shell" aria-labelledby="my-activities-title">
            <header class="ia-header">
                <div>
                    <div class="ia-kicker">Activities &amp; Volunteers</div>
                    <h1 class="ia-title" id="my-activities-title">My Activities</h1>
                </div>
                <a class="ia-manage" href="{{ route('student_org.announcements') }}"><x-ui-icon name="megaphone" :size="18" /> Manage announcements</a>
            </header>

            <nav class="ia-tabs" aria-label="Activity status filters">
                @foreach($tabs as $tabKey => $tabLabel)
                    <a class="ia-tab {{ $tab === $tabKey ? 'is-active' : '' }}" href="{{ route('student_org.activities', array_merge($tabQuery, ['tab' => $tabKey])) }}" @if($tab === $tabKey) aria-current="page" @endif>
                        {{ $tabLabel }}
                        <span class="ia-tab__count">{{ $tabCounts[$tabKey] }}</span>
                    </a>
                @endforeach
            </nav>

            <form class="ia-toolbar" method="GET" action="{{ route('student_org.activities') }}">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label class="ia-search" aria-label="Search activities">
                    <x-ui-icon name="search" :size="19" />
                    <input type="search" name="q" value="{{ $queryText }}" placeholder="Search activities" autocomplete="off">
                </label>
                <label class="ia-date-wrap" aria-label="Filter by date">
                    <x-ui-icon name="calendar" :size="18" />
                    <select class="ia-date-select" name="date_filter" onchange="this.form.submit()">
                        <option value="all" @selected($dateFilter === 'all')>All dates</option>
                        <option value="today" @selected($dateFilter === 'today')>Today</option>
                        <option value="week" @selected($dateFilter === 'week')>This week</option>
                        <option value="month" @selected($dateFilter === 'month')>This month</option>
                        <option value="custom" @selected($dateFilter === 'custom')>Custom date range</option>
                    </select>
                </label>
                @if($dateFilter === 'custom')
                    <div class="ia-custom-dates">
                        <label><span class="sr-only">From date</span><input class="ia-date-input" type="date" name="date_from" value="{{ $dateFrom }}"></label>
                        <label><span class="sr-only">To date</span><input class="ia-date-input" type="date" name="date_to" value="{{ $dateTo }}"></label>
                    </div>
                @endif
                <button class="ia-action ia-action--primary" type="submit"><x-ui-icon name="filter" :size="16" /> Apply</button>
                <a class="ia-reset" href="{{ route('student_org.activities', ['tab' => $tab]) }}">Reset</a>
            </form>

            @if($activities->isEmpty())
                <div class="ia-empty" role="status">
                    <h2>{{ $hasFilters ? 'No activities match your search.' : $emptyMessages[$tab] }}</h2>
                    <p>{{ $hasFilters ? 'Try a different title, location, or date range.' : 'Activities in this status will appear here.' }}</p>
                </div>
            @else
                <div class="ia-table-wrap">
                    <table class="ia-table">
                        <thead>
                            <tr>
                                <th scope="col">Activity</th>
                                <th scope="col">Schedule</th>
                                <th scope="col">Approved participants</th>
                                <th scope="col">Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activities as $activity)
                                @php
                                    $isCompleted = $activity->isCompleted();
                                    $isDraft = !$isCompleted && $activity->status === 'draft';
                                    $isPublished = !$isCompleted && $activity->status === 'published';
                                    $canComplete = $isPublished
                                        && $activity->eventHasPassed()
                                        && $activity->project?->status === 'csa_cleared'
                                        && $activity->archived_at === null;
                                    $detailUrl = $isDraft
                                        ? route('student_org.announcements.show', $activity)
                                        : route('activities.show', $activity);
                                    $eventDate = $activity->event_date?->timezone($displayTimezone);
                                @endphp
                                <tr>
                                    <td class="ia-activity-cell" data-label="Activity">
                                        <a class="ia-activity-link" href="{{ $detailUrl }}">{{ $activity->title }}</a>
                                        <span class="ia-location"><x-ui-icon name="location" :size="15" /> {{ $activity->event_location ?: 'Location not recorded' }}</span>
                                    </td>
                                    <td class="ia-schedule-cell" data-label="Schedule">
                                        @if($eventDate)
                                            <span class="ia-schedule-date">{{ $eventDate->format('M j, Y') }}</span>
                                            <span class="ia-schedule-time">{{ $eventDate->format('g:i A') }}</span>
                                        @else
                                            <span class="ia-schedule-date">Date not set</span>
                                            <span class="ia-schedule-time">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="ia-count-cell" data-label="Approved participants"><span class="ia-count">{{ $activity->approved_volunteers }}</span></td>
                                    <td class="ia-status-cell" data-label="Status">
                                        @if($isCompleted)
                                            <span class="ia-status ia-status--completed">Completed</span>
                                        @elseif($isDraft)
                                            <span class="ia-status ia-status--draft">Draft</span>
                                            @if($activity->project?->status === 'csa_cleared')<span class="ia-ready">CSA cleared · Ready for announcement</span>@endif
                                        @else
                                            <span class="ia-status ia-status--published">Published</span>
                                            @if($canComplete)<span class="ia-ready">Ready for completion</span>@endif
                                        @endif
                                    </td>
                                    <td class="ia-action-cell" data-label="Action">
                                        @if($isDraft)
                                            <a class="ia-action" href="{{ route('student_org.announcements.edit', $activity) }}"><x-ui-icon name="pencil" :size="16" /> Continue setup</a>
                                        @elseif($isCompleted)
                                            <a class="ia-action" href="{{ route('student_org.certificates.index', $activity) }}"><x-ui-icon name="file" :size="16" /> Manage certificates</a>
                                        @elseif($canComplete)
                                            <div class="ia-action-stack">
                                                <form class="ia-action-form" method="POST" action="{{ route('activities.completion.store', $activity) }}" data-confirm
                                                      data-confirm-title="Mark activity completed?"
                                                      data-confirm-body="This confirms that {{ $activity->title }} took place and unlocks its certificate workflow."
                                                      data-confirm-ok="Mark completed"
                                                      data-confirm-cancel="Not yet">
                                                    @csrf
                                                    <button class="ia-action--primary" type="submit"><x-ui-icon name="check-circle" :size="16" /> Mark completed</button>
                                                </form>
                                            </div>
                                        @else
                                            <a class="ia-action" href="{{ $detailUrl }}"><x-ui-icon name="eye" :size="16" /> Open activity</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="ia-pagination">
                    <span class="ia-pagination__range">Showing {{ $activities->firstItem() }}&ndash;{{ $activities->lastItem() }} of {{ $activities->total() }} activities</span>
                    <nav class="ia-pagination__nav" aria-label="Activity pagination">
                        @if($activities->onFirstPage())
                            <span class="ia-page-link ia-page-disabled" aria-disabled="true"><x-ui-icon name="chevron-left" :size="17" /></span>
                        @else
                            <a class="ia-page-link" href="{{ $activities->previousPageUrl() }}" rel="prev" aria-label="Previous page"><x-ui-icon name="chevron-left" :size="17" /></a>
                        @endif
                        @foreach($activities->getUrlRange(max(1, $activities->currentPage() - 2), min($activities->lastPage(), $activities->currentPage() + 2)) as $page => $url)
                            @if($page === $activities->currentPage())
                                <span class="ia-page-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="ia-page-link" href="{{ $url }}" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                        @if($activities->hasMorePages())
                            <a class="ia-page-link" href="{{ $activities->nextPageUrl() }}" rel="next" aria-label="Next page"><x-ui-icon name="chevron-right" :size="17" /></a>
                        @else
                            <span class="ia-page-link ia-page-disabled" aria-disabled="true"><x-ui-icon name="chevron-right" :size="17" /></span>
                        @endif
                    </nav>
                </div>
            @endif
        </section>
    </div>
@endsection
