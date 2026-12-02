<a href="{{ route('projects.tracking.index') }}" class="{{ request()->routeIs('projects.tracking.*') ? 'active' : '' }}" @if(request()->routeIs('projects.tracking.*')) aria-current="page" @endif>
    <x-ui-icon name="clock" :size="19" />
    <span>Proposal Tracking</span>
</a>
