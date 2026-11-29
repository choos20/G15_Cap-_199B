@php
    $announcementNavRole = auth()->user()->role;
    $announcementNavRoute = in_array($announcementNavRole, ['student_org', 'college_department'], true)
        ? 'student_org.announcements'
        : ($announcementNavRole === 'celp_secretary' ? 'celp.secretary.announcements' : 'announcements.index');
@endphp
<a href="{{ route($announcementNavRoute) }}" class="{{ request()->routeIs('announcements.*', 'student_org.announcements*', 'celp.secretary.announcements*') ? 'active' : '' }}">
    <x-ui-icon name="megaphone" :size="19" />
    <span>Announcements</span>
</a>
