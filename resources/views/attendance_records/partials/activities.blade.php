<table class="ar-table">
    <caption class="ar-sr-only">Activities and recorded attendance totals</caption>
    <thead><tr><th scope="col">Activity / organizer</th><th scope="col">Latest session</th><th scope="col">Sessions</th><th scope="col">Unique attendees</th><th scope="col">Attendance entries</th><th scope="col"><span class="ar-sr-only">Activity attendance</span></th></tr></thead>
    <tbody>
        @foreach($rows as $activity)
            <tr>
                <td data-label="Activity"><a class="ar-title" href="{{ route('attendance.activities.show', array_merge($linkFilters, ['project' => $activity->id])) }}">{{ $activity->title }}</a><span class="ar-muted">{{ $activity->initiator }}</span></td>
                <td data-label="Latest session">{{ $activity->last_session ? \Illuminate\Support\Carbon::parse($activity->last_session)->format('M j, Y') : 'Not recorded' }}@if($activity->last_session)<span class="ar-muted">{{ \Illuminate\Support\Carbon::parse($activity->last_session)->format('g:i A') }}</span>@endif</td>
                <td data-label="Sessions" class="ar-number">{{ number_format($activity->session_count) }}</td>
                <td data-label="Unique attendees" class="ar-number">{{ number_format($activity->attendee_count) }}</td>
                <td data-label="Attendance entries">{{ number_format($activity->entry_count) }}@if(!$activity->entry_count)<span class="ar-muted">No attendance recorded yet</span>@endif</td>
                <td class="ar-table-action"><a class="ar-button" href="{{ route('attendance.activities.show', array_merge($linkFilters, ['project' => $activity->id])) }}" aria-label="View attendance for {{ $activity->title }}"><x-ui-icon name="eye" :size="16" /> View records</a></td>
            </tr>
        @endforeach
    </tbody>
</table>
