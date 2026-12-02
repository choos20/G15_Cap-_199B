<a href="{{ route('attendance.index') }}" class="{{ request()->routeIs('attendance.index', 'attendance.activities.show', 'attendance.participants.show') ? 'active' : '' }}" @if(request()->routeIs('attendance.index', 'attendance.activities.show', 'attendance.participants.show')) aria-current="page" @endif>
    <x-ui-icon name="calendar-check" :size="19" />
    <span>Attendance Records</span>
</a>
