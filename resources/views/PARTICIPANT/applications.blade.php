@extends('layouts.admin')
@section('title', 'My Applications')
@section('subtitle', 'Enrollment log for activities you have applied to')
@section('content')
    <style>
        .applications-panel{background:#fff;border:1px solid #e1e9e5;border-radius:12px;padding:14px;min-width:0}.applications-table caption{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        .applications-toolbar{display:grid;grid-template-columns:minmax(220px,1.6fr) repeat(3,minmax(145px,1fr)) auto;gap:10px;align-items:center;margin:0 0 10px}.applications-toolbar input,.applications-toolbar select,.applications-clear{min-width:0;min-height:44px;padding:9px 12px;border:1px solid #64748b;border-radius:8px;background:#fff;color:#111827;font:inherit;font-size:.9rem}.applications-toolbar input:focus-visible,.applications-toolbar select:focus-visible,.applications-clear:focus-visible{outline:3px solid #0b7656;outline-offset:2px}.applications-clear{cursor:pointer;font-weight:650}.applications-clear:hover{background:#f1f5f3}.applications-count{margin:0 0 12px;color:#374151;font-size:.9rem;line-height:1.5}.applications-no-results{padding:24px 12px;color:#374151;text-align:center}
        .applications-panel [hidden]{display:none!important}
        .applications-desktop{max-width:100%;overflow-x:auto}.applications-table{width:100%;min-width:760px;border-collapse:collapse;text-align:left;table-layout:fixed}
        .applications-table th{padding:12px 14px;background:#edf4f1;color:#244439;font-size:.8rem;text-align:left}
        .applications-table th:first-child{width:33%;border-radius:7px 0 0 7px}.applications-table th:nth-child(2),.applications-table th:nth-child(3){width:13%}.applications-table th:nth-child(4){width:17%}.applications-table th:last-child{width:24%;border-radius:0 7px 7px 0}
        .applications-table td{padding:16px 14px;border-bottom:1px solid #e7eeeb;vertical-align:top;color:#42566a;font-size:.87rem;overflow-wrap:anywhere}.applications-table tr:last-child td{border-bottom:0}
        .application-identity{display:flex;align-items:flex-start;gap:12px;min-width:0}.application-identity-copy{min-width:0}.application-title{display:block;color:#102c28;font-size:.95rem;font-weight:750;line-height:1.4;text-decoration:none;overflow-wrap:anywhere}.application-title:hover{text-decoration:underline}.application-organization{display:block;margin-top:3px;color:#52665d;font-size:.78rem;line-height:1.45;text-decoration:none;overflow-wrap:anywhere}.application-organization[href]:hover{text-decoration:underline}
        .application-status{display:inline-block;padding:4px 9px;border-radius:7px;font-size:.75rem;font-weight:700;line-height:1.35;white-space:nowrap}.application-action{margin-top:8px;color:#52665d;font-size:.78rem;line-height:1.45}.application-action form{margin:0}.application-withdraw{background:#fff;color:#b91c1c;border:1px solid #dc7777;padding:7px 13px;border-radius:7px;font:inherit;font-weight:700;cursor:pointer}.application-withdraw:hover{background:#fff4f4}.application-withdrawal-unavailable__title,.application-withdrawal-unavailable__reason{display:block}
        .application-attachments{display:grid;gap:8px}.application-attachment{display:flex;align-items:flex-start;gap:7px;color:#111827;text-decoration:none;font-size:.9rem;line-height:1.4;overflow-wrap:anywhere}.application-attachment svg{flex:0 0 16px;margin-top:2px;color:#087c5b;stroke:#087c5b}.application-attachment:hover{text-decoration:underline}.application-empty-files{color:#374151;font-size:.85rem}.application-note{margin-top:6px;color:#374151;font-size:.82rem;line-height:1.45}
        .applications-mobile{display:none}.application-mobile-card{border:1px solid #dfe9e3;border-radius:10px;background:#fff}.application-mobile-card+.application-mobile-card{margin-top:12px}.application-mobile-card summary{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:9px 12px;align-items:start;padding:15px;cursor:pointer;list-style:none}.application-mobile-card summary::-webkit-details-marker{display:none}.application-mobile-card summary:focus-visible{outline:3px solid #0b7656;outline-offset:2px}.application-mobile-date{display:block;margin-top:4px;color:#52665d;font-size:.8rem}.application-mobile-toggle{grid-column:1/-1;color:#086344;font-size:.8rem;font-weight:700}.application-mobile-toggle:after{content:' +';}.application-mobile-card[open] .application-mobile-toggle:after{content:' −'}.application-mobile-details{display:grid;gap:14px;padding:0 15px 16px;border-top:1px solid #e7eeeb}.application-mobile-details>div:first-child{padding-top:14px}.application-mobile-details h3{margin:0 0 5px;color:#52665d;font-size:.72rem;text-transform:uppercase;letter-spacing:.04em}.application-mobile-details .application-organization{margin:0}.application-mobile-details .application-action{margin:0}
        @media(max-width:1000px){.applications-toolbar{grid-template-columns:repeat(2,minmax(0,1fr))}.applications-toolbar input{grid-column:1/-1}}
        @media(max-width:760px){.applications-panel{padding:0;border:0;background:transparent}.applications-desktop{display:none}.applications-mobile{display:block}.application-withdraw{min-height:44px}}
        @media(max-width:480px){.applications-toolbar{grid-template-columns:minmax(0,1fr)}.applications-toolbar input{grid-column:auto}.applications-toolbar>*{width:100%}.application-mobile-card summary{grid-template-columns:minmax(0,1fr)}.application-mobile-card summary>.application-status{justify-self:start}}
    </style>
    @php($statusColors = ['pending' => ['#fffbeb', '#92400e'], 'waitlisted' => ['#eef2ff', '#3730a3'], 'approved' => ['#ecfdf5', '#065f46'], 'declined' => ['#fef2f2', '#991b1b'], 'withdrawn' => ['#f1f5f9', '#475569']])
    @if(session('status'))<div class="card" role="status" style="border-left:4px solid #16a34a;background:#ecfdf5;color:#134e4a;padding:16px 20px;margin-bottom:20px">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="card" role="alert" style="border-left:4px solid #dc2626;background:#fef2f2;color:#7f1d1d;padding:16px 20px;margin-bottom:20px">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    @if($applications->isEmpty())
        <div class="card" style="padding:40px;text-align:center;color:#52665d">You haven't applied to any activities yet.<div style="margin-top:14px"><a href="{{ route('participant.activities') }}">Browse open activities</a></div></div>
    @else
        <div class="applications-panel" data-today="{{ now('Asia/Manila')->toDateString() }}">
            <div class="applications-toolbar" aria-label="Filter your applications">
                <input type="search" data-app-search aria-label="Search activities or organizations" placeholder="Search activities or organizations">
                <select data-app-org-filter aria-label="Filter by organization type"><option value="">All organization types</option><option value="co_curricular">Co-curricular</option><option value="extra_curricular">Extra-curricular</option></select>
                <select data-app-status-filter aria-label="Filter by application status"><option value="">All statuses</option><option value="pending">Pending</option><option value="waitlisted">Waitlisted</option><option value="approved">Approved</option><option value="declined">Declined</option><option value="withdrawn">Withdrawn</option></select>
                <select data-app-date-filter aria-label="Filter by activity date"><option value="">All dates</option><option value="upcoming">Upcoming</option><option value="past">Past</option><option value="unscheduled">Not scheduled</option></select>
                <button class="applications-clear" type="button" data-app-clear>Clear filters</button>
            </div>
            <p class="applications-count" data-app-count aria-live="polite" role="status"></p>
            <div class="applications-desktop"><table class="applications-table"><caption class="sr-only">Your activity applications</caption><thead><tr><th scope="col">Activity &amp; organizer</th><th scope="col">Activity date</th><th scope="col">Applied</th><th scope="col">Status</th><th scope="col">Submitted files</th></tr></thead><tbody>
            @foreach($applications as $application)
                @php([$bg, $color] = $statusColors[$application->status] ?? ['#f1f5f9', '#475569'])
                @php($projectId = $application->announcement?->project_id)
                @php($hasAttendance = $projectId && $attendedProjectIds->contains((int) $projectId))
                <tr data-application-item data-search="{{ $application->announcement->title }} {{ $application->announcement->creator?->organization_name ?: $application->announcement->creator?->name }}" data-status="{{ $application->status }}" data-org-type="{{ $application->announcement->creator?->org_classification ?? '' }}" data-event-date="{{ $application->announcement->event_date?->toDateString() ?? '' }}"><td><div class="application-identity"><x-organization-avatar :organization="$application->announcement->creator" :size="30" /><div class="application-identity-copy"><a class="application-title" href="{{ route('participant.activities.show', $application->announcement) }}">{{ $application->announcement->title }}</a>@include('PARTICIPANT.partials.application-organizer')</div></div></td>
                    <td>{{ $application->announcement->event_date?->format('M j, Y') ?? 'Not scheduled' }}</td><td><time datetime="{{ $application->created_at->toIso8601String() }}" title="{{ $application->created_at->format('M j, Y') }}">{{ $application->created_at->diffForHumans() }}</time></td>
                    <td><span class="application-status" style="background:{{ $bg }};color:{{ $color }}">{{ ucfirst($application->status) }}</span>@if($application->status === 'waitlisted')<p class="application-note">Waiting for a slot. Your place is confirmed only after organizer approval.</p>@endif @include('PARTICIPANT.partials.application-action')</td>
                    <td>@include('PARTICIPANT.partials.application-files')</td></tr>
            @endforeach
            </tbody></table></div>
            <div class="applications-mobile" aria-label="Your activity applications">
            @foreach($applications as $application)
                @php([$bg, $color] = $statusColors[$application->status] ?? ['#f1f5f9', '#475569'])
                @php($projectId = $application->announcement?->project_id)
                @php($hasAttendance = $projectId && $attendedProjectIds->contains((int) $projectId))
                <details class="application-mobile-card" data-application-item data-search="{{ $application->announcement->title }} {{ $application->announcement->creator?->organization_name ?: $application->announcement->creator?->name }}" data-status="{{ $application->status }}" data-org-type="{{ $application->announcement->creator?->org_classification ?? '' }}" data-event-date="{{ $application->announcement->event_date?->toDateString() ?? '' }}"><summary><span><strong class="application-title">{{ $application->announcement->title }}</strong><span class="application-mobile-date">{{ $application->announcement->event_date?->format('M j, Y') ?? 'Date not scheduled' }}</span></span><span class="application-status" style="background:{{ $bg }};color:{{ $color }}">{{ ucfirst($application->status) }}</span><span class="application-mobile-toggle">Application details</span></summary>
                    <div class="application-mobile-details"><div><h3>Organizer</h3>@include('PARTICIPANT.partials.application-organizer')</div><div><h3>Applied</h3><time datetime="{{ $application->created_at->toIso8601String() }}">{{ $application->created_at->diffForHumans() }}</time></div><div><h3>Submitted files</h3>@include('PARTICIPANT.partials.application-files')</div><div><a href="{{ route('participant.activities.show', $application->announcement) }}">View activity</a>@if($application->status === 'waitlisted')<p class="application-note">Waiting for a slot. Your place is confirmed only after organizer approval.</p>@endif @include('PARTICIPANT.partials.application-action')</div></div>
                </details>
            @endforeach
            </div>
            <p class="applications-no-results" data-app-empty hidden>No applications match these filters. Try changing or clearing your filters.</p>
        </div>
        <script>
            (() => {
                const panel = document.querySelector('.applications-panel');
                if (!panel) return;
                const search = panel.querySelector('[data-app-search]');
                const orgFilter = panel.querySelector('[data-app-org-filter]');
                const statusFilter = panel.querySelector('[data-app-status-filter]');
                const dateFilter = panel.querySelector('[data-app-date-filter]');
                const count = panel.querySelector('[data-app-count]');
                const empty = panel.querySelector('[data-app-empty]');
                const items = [...panel.querySelectorAll('[data-application-item]')];
                const desktopItems = items.filter(item => item.tagName === 'TR');
                const now = new Date();
                const today = panel.dataset.today || `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
                const normalize = value => value.toLocaleLowerCase().trim().replace(/\s+/g, ' ');

                const applyFilters = () => {
                    const query = normalize(search.value);
                    let shown = 0;
                    items.forEach(item => {
                        const date = item.dataset.eventDate;
                        const dateMatches = !dateFilter.value
                            || (dateFilter.value === 'unscheduled' && !date)
                            || (dateFilter.value === 'upcoming' && date && date >= today)
                            || (dateFilter.value === 'past' && date && date < today);
                        const matches = normalize(item.dataset.search || '').includes(query)
                            && (!orgFilter.value || item.dataset.orgType === orgFilter.value)
                            && (!statusFilter.value || item.dataset.status === statusFilter.value)
                            && dateMatches;
                        item.hidden = !matches;
                        if (matches && item.tagName === 'TR') shown++;
                    });
                    count.textContent = `Showing ${shown} of ${desktopItems.length} ${desktopItems.length === 1 ? 'application' : 'applications'}`;
                    empty.hidden = shown !== 0;
                };

                [search, orgFilter, statusFilter, dateFilter].forEach(control => {
                    control.addEventListener(control === search ? 'input' : 'change', applyFilters);
                });
                panel.querySelector('[data-app-clear]').addEventListener('click', () => {
                    search.value = '';
                    orgFilter.value = '';
                    statusFilter.value = '';
                    dateFilter.value = '';
                    applyFilters();
                    search.focus();
                });
                applyFilters();
            })();
        </script>
    @endif
@endsection
