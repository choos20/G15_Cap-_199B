@if($isOwner)
    <link rel="stylesheet" href="@versionedAsset('css/activity-completion.css')">

    @php
        $completionReady = $announcement->eventHasPassed()
            && $announcement->project?->status === 'csa_cleared'
            && $announcement->status === 'published'
            && $announcement->archived_at === null;
    @endphp

    <section class="ac-card {{ $announcement->isCompleted() ? 'ac-card--complete' : 'ac-card--pending' }}" aria-labelledby="activity-completion-title">
        <div class="ac-card__icon" aria-hidden="true">
            @if($announcement->isCompleted())
                <svg viewBox="0 0 24 24" fill="none"><path d="m5 12 4.2 4.2L19 6.5" /></svg>
            @else
                <x-ui-icon name="clock" :size="22" />
            @endif
        </div>
        <div class="ac-card__copy">
            <span class="ac-card__eyebrow">Post-activity step</span>
            <h3 id="activity-completion-title">{{ $announcement->isCompleted() ? 'Activity completed' : 'Mark activity completed' }}</h3>
            @if($announcement->isCompleted())
                <p>Recorded {{ $announcement->completed_at?->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT. {{ $announcement->category === 'Volunteer recruitment' ? 'Eligible attendees can now receive certificates.' : 'This activity is ready for its narrative report.' }}</p>
            @elseif(!$announcement->event_date)
                <p>Add an activity date before confirming completion.</p>
            @elseif(!$announcement->eventHasPassed())
                <p>Completion opens after the scheduled activity date.</p>
            @elseif($announcement->project?->status !== 'csa_cleared')
                <p>The linked project must finish CSA clearance first.</p>
            @elseif($announcement->status !== 'published')
                <p>Publish this activity before confirming completion.</p>
            @else
                <p>Confirm that this outreach activity took place. This unlocks the narrative-report step.</p>
            @endif
        </div>
        <div class="ac-card__action">
            @if($announcement->isCompleted())
                <form method="POST" action="{{ route('activities.completion.undo', $announcement) }}" data-confirm
                      data-confirm-title="Undo activity completion?"
                      data-confirm-body="The narrative report step will be paused until you mark this activity completed again."
                      data-confirm-ok="Undo completion" data-confirm-cancel="Keep completed">
                    @csrf
                    <button type="submit" class="ac-button ac-button--secondary"><x-ui-icon name="restore" :size="16" /> Undo</button>
                </form>
                @if($announcement->category === 'Volunteer recruitment')
                    <a href="{{ route('student_org.certificates.index', $announcement) }}" class="ac-button ac-button--secondary">Open certificates</a>
                @endif
            @elseif($completionReady)
                <form method="POST" action="{{ route('activities.completion.store', $announcement) }}" data-confirm
                      data-confirm-title="Mark activity completed?"
                      data-confirm-body="This confirms that the outreach activity took place and unlocks its narrative report."
                      data-confirm-ok="Mark completed" data-confirm-cancel="Not yet">
                    @csrf
                    <button type="submit" class="ac-button ac-button--primary"><x-ui-icon name="check-circle" :size="16" /> Mark completed</button>
                </form>
            @else
                <span class="ac-card__locked"><x-ui-icon name="lock" :size="15" /> Not ready</span>
            @endif
        </div>
        <div class="ac-card__line" aria-hidden="true"><span></span></div>
    </section>
@endif
