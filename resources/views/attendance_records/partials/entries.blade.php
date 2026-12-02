<div class="ar-table-scroll" tabindex="0" role="region" aria-label="Attendance entry details">
    <table class="ar-table ar-table--entries">
        <caption class="ar-sr-only">Participant attendance details, session dates, recorded marks, and sources</caption>
        <thead><tr><th scope="col">Participant</th><th scope="col">Program / department</th><th scope="col">Activity / session</th><th scope="col">Check-in</th><th scope="col">Check-out</th><th scope="col">Attendance status</th><th scope="col">Source</th></tr></thead>
        <tbody>
            @foreach($rows as $entry)
                <tr>
                    <td data-label="Participant"><a class="ar-title" href="{{ route('attendance.participants.show', array_merge($linkFilters, ['participant' => $entry->participant_key])) }}">{{ $entry->name ?: 'Unnamed participant' }}</a><span class="ar-muted">{{ $entry->id_number ?: 'ID not specified' }}</span><span class="ar-muted">{{ $entry->type_label }}</span></td>
                    <td data-label="Academic profile"><span class="ar-cell-title">{{ $entry->program_label }}</span><span class="ar-muted">{{ $entry->department_label }}</span></td>
                    <td data-label="Activity / session"><a class="ar-title" href="{{ route('attendance.activities.show', array_merge($linkFilters, ['project' => $entry->project_id])) }}">{{ $entry->activity }}</a><span class="ar-muted">{{ $entry->date_label }}</span>@unless($entry->session_id)<span class="ar-muted">Session not linked</span>@endunless</td>
                    <td data-label="Check-in">{{ $entry->check_in_label }}</td>
                    <td data-label="Check-out">{{ $entry->check_out_label }}</td>
                    <td data-label="Attendance status"><span class="ar-badge ar-badge--{{ $entry->status }}">{{ $entry->status_label }}</span></td>
                    <td data-label="Source"><span class="ar-source"><x-ui-icon :name="$entry->source === 'qr' ? 'qr' : 'file'" :size="16" /> {{ $entry->source_label }}</span><span class="ar-muted">Recorded {{ $entry->recorded_label }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
