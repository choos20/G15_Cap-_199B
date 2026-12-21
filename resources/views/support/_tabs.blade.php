<nav class="support-tabs" aria-label="Help and Support sections">
    <a href="{{ route('support.index') }}" class="support-tab{{ request()->routeIs('support.index') ? ' is-active' : '' }}">
        <x-ui-icon name="circle-help" :size="17" />
        <span>Help Center</span>
    </a>
    <a href="{{ route('support.create') }}" class="support-tab{{ request()->routeIs('support.create') ? ' is-active' : '' }}">
        <x-ui-icon name="send" :size="16" />
        <span>Contact Support</span>
    </a>
    <a href="{{ route('support.my_tickets') }}" class="support-tab{{ request()->routeIs('support.my_tickets') ? ' is-active' : '' }}">
        <x-ui-icon name="clipboard" :size="16" />
        <span>My Support Requests</span>
    </a>
    @if($canManageQueue ?? false)
        <a href="{{ route('support.manage') }}" class="support-tab{{ request()->routeIs('support.manage') ? ' is-active' : '' }}">
            <x-ui-icon name="inbox" :size="16" />
            <span>Support Queue</span>
            @if(($staffOpenCount ?? $navSupportOpenCount ?? 0) > 0)
                <span class="support-tab__count">{{ $staffOpenCount ?? $navSupportOpenCount }}</span>
            @endif
        </a>
    @endif
    @if($canManageRouting ?? false)
        <a href="{{ route('support.routing') }}" class="support-tab{{ request()->routeIs('support.routing') ? ' is-active' : '' }}">
            <x-ui-icon name="settings" :size="16" />
            <span>Routing Settings</span>
        </a>
    @endif
</nav>
