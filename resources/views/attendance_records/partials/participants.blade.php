<table class="ar-table">
    <caption class="ar-sr-only">Participants and their attendance across activities</caption>
    <thead><tr><th scope="col">Participant</th><th scope="col">Academic profile</th><th scope="col">Activities</th><th scope="col">Attendance entries</th><th scope="col">Latest session</th><th scope="col"><span class="ar-sr-only">Attendance history</span></th></tr></thead>
    <tbody>
        @foreach($rows as $person)
            <tr>
                <td data-label="Participant"><a class="ar-title" href="{{ route('attendance.participants.show', array_merge($linkFilters, ['participant' => $person->participant_key])) }}">{{ $person->name ?: 'Unnamed participant' }}</a><span class="ar-muted">{{ $person->id_number ?: 'ID not specified' }} · {{ $person->type_label }}</span></td>
                <td data-label="Academic profile"><span class="ar-cell-title">{{ $person->program_label }}</span><span class="ar-muted">{{ $person->department_label }}</span></td>
                <td data-label="Activities" class="ar-number">{{ number_format($person->activity_count) }}</td>
                <td data-label="Attendance entries">{{ number_format($person->entry_count) }}<span class="ar-muted">{{ number_format($person->attended_entries) }} with confirmed attendance</span></td>
                <td data-label="Latest session">{{ $person->date_label }}</td>
                <td class="ar-table-action"><a class="ar-button" href="{{ route('attendance.participants.show', array_merge($linkFilters, ['participant' => $person->participant_key])) }}" aria-label="View attendance history for {{ $person->name }}"><x-ui-icon name="clock" :size="16" /> View history</a></td>
            </tr>
        @endforeach
    </tbody>
</table>
