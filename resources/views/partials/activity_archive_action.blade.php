@if(in_array(auth()->user()->role, ['student_org', 'college_department'], true) && (int) $activity->created_by === (int) auth()->id() && ($activity->archived_at || $activity->eventHasPassed()))
    @php($isArchived = $activity->archived_at !== null)
    <form method="POST" action="{{ route($isArchived ? 'activities.restore' : 'activities.archive', $activity) }}" style="margin:0" data-confirm
          data-confirm-title="{{ $isArchived ? 'Restore activity?' : 'Archive activity?' }}"
          data-confirm-item="{{ $activity->title }}"
          data-confirm-body="{{ $isArchived ? 'Return this activity to your activity list.' : 'Move this past activity to Archived. You can restore it whenever needed.' }}"
          data-confirm-note="Attachments, attendance, volunteer records, and evaluations will be kept."
          data-confirm-ok="{{ $isArchived ? 'Restore activity' : 'Archive activity' }}" data-confirm-cancel="Cancel">
        @csrf
        <button type="submit" class="activity-archive-button" style="display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:36px;padding:6px 10px;border:1px solid #cdded4;border-radius:7px;background:#fff;color:#0b6a4a;font:inherit;font-size:13px;cursor:pointer">
            <x-ui-icon :name="$isArchived ? 'restore' : 'archive'" :size="16" />
            {{ $isArchived ? 'Restore' : 'Archive' }}
        </button>
    </form>
@endif
