<a href="{{ route('workflow-assignments.index') }}" class="{{ request()->routeIs('workflow-assignments.*') ? 'active' : '' }}" @if(request()->routeIs('workflow-assignments.*')) aria-current="page" @endif>
    <x-ui-icon name="users" :size="19" />
    <span>Workflow Assignments</span>
</a>
