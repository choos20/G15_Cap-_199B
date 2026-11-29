<a href="{{ route('announcements.index') }}" class="{{ request()->routeIs('announcements.*') ? 'active' : '' }}">
    <x-ui-icon name="megaphone" :size="19" />
    <span>Community announcements</span>
</a>
