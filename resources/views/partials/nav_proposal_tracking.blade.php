<a href="{{ route('projects.tracking.index') }}" class="proposal-tracking-link {{ request()->routeIs('projects.tracking.*', 'workflow-assignments.*') ? 'active' : '' }}" @if(request()->routeIs('projects.tracking.*', 'workflow-assignments.*')) aria-current="page" @endif>
    <x-ui-icon name="clock" :size="19" />
    <span>Proposal Tracking</span>
</a>
