@php
    $accountRoles = creatable_roles_for(auth()->user());
@endphp

@if($accountRoles)
    <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.index') || request()->routeIs('users.edit') ? 'active' : '' }}">
        <x-ui-icon name="users-group" :size="19" />
        <span>{{ auth()->user()->role === 'csa_director' ? 'Manage Organizations' : 'Manage accounts' }}</span>
    </a>
@endif
