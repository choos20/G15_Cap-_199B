@php
    $accountRoles = creatable_roles_for(auth()->user());
@endphp

@if($accountRoles)
    <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.index') || request()->routeIs('users.edit') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6 7a3 3 0 1 1 6 0 3 3 0 0 1-6 0zm0 7a5 5 0 0 1 10 0v2H6v-2z" fill="currentColor"/></svg>
        <span>{{ auth()->user()->role === 'csa_director' ? 'Manage Organizations' : 'Manage accounts' }}</span>
    </a>
@endif
