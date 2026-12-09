<a href="{{ route('projects.csa_review') }}" class="{{ request()->routeIs('projects.csa_review*', 'projects.csa_compliance.*', 'csa.documents.*', 'csa.requirements.*') ? 'active' : '' }}">
    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 4h7l3 3h6v13H4V4z" fill="currentColor"/></svg>
    <span>{{ \App\Services\ProjectTrackingService::REVIEW_LABELS['csa_director'] }}</span>
</a>
<a href="{{ route('projects.tracking.index') }}" class="{{ request()->routeIs('projects.tracking.*') ? 'active' : '' }}">
    <x-ui-icon name="clock" :size="19" />
    <span>Proposal Tracking</span>
</a>
<details class="nav-group" @if(request()->routeIs('activities.index', 'activities.show', 'organizations.*', 'templates.*', 'volunteer_records.*')) open @endif>
    <summary>
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 0 0 5z" fill="currentColor"/></svg>
        <span>Activities &amp; resources</span>
    </summary>
    <div class="nav-group-links">
        <a href="{{ route('activities.index') }}" class="{{ request()->routeIs('activities.index', 'activities.show') ? 'active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 0 0 5z" fill="currentColor"/></svg>
            <span>Browse Activities</span>
        </a>
        @include('partials.nav_organizations')
        @include('partials.nav_templates')
        <a href="{{ route('volunteer_records.index') }}" class="{{ request()->routeIs('volunteer_records.*') ? 'active' : '' }}">
            <x-ui-icon name="users" :size="16" />
            <span>Volunteer Records</span>
        </a>
    </div>
</details>
<a href="{{ route('csa.reports.index') }}" class="{{ request()->routeIs('csa.reports.*') ? 'active' : '' }}">
    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 17h3v-6H5v6zm5 0h3v-10h-3v10zm5 0h3v-4h-3v4z" fill="currentColor"/></svg>
    <span>Reports</span>
</a>
<a href="{{ route('evaluation_results.index') }}" class="{{ request()->routeIs('evaluation_results.*') ? 'active' : '' }}">
    <x-ui-icon name="chart" :size="19" />
    <span>Evaluation Results</span>
</a>
@include('partials.nav_accounts')
