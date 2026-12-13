@php
    // Narrative review uses the same four-stage progress treatment as proposal endorsement.
    $stageIndex = match ($report->status) {
        'draft', 'submitted', 'returned_by_secretary' => 0,
        'endorsed_by_secretary', 'returned_by_coordinator' => 1,
        'endorsed_by_coordinator', 'returned_by_celp_head' => 2,
        'approved_by_celp_head', 'certificate_eligible' => 3,
        'certificate_issued' => 4,
        default => 0,
    };
    $isReturned = in_array($report->status, ['returned_by_secretary', 'returned_by_coordinator', 'returned_by_celp_head'], true);
    $completedSteps = max(0, min($stageIndex, 4));
    $reviewStages = [
        ['name' => 'Secretary completeness', 'outcome' => 'Submitted', 'awaiting' => 'Awaiting CELP Secretary completeness review.'],
        ['name' => 'Coordinator endorsement', 'outcome' => 'Endorsed', 'awaiting' => 'Awaiting CELP Coordinator endorsement.'],
        ['name' => 'CELP Head approval', 'outcome' => 'Approved', 'awaiting' => 'Awaiting CELP Head approval.'],
        ['name' => 'Certificate issuance', 'outcome' => 'Issued', 'awaiting' => 'Awaiting annual certificate eligibility.'],
    ];
    $reviewSubtitle = match (true) {
        $report->status === 'certificate_issued' => 'Certificate issued by the CELP Head.',
        $report->status === 'certificate_eligible' => 'Two approved narrative reports found. The CELP Head can issue the certificate.',
        $report->status === 'approved_by_celp_head' => 'Report approved by the CELP Head. Annual eligibility is being tracked.',
        $isReturned => $report->statusLabel().' — awaiting initiator revisions.',
        default => $reviewStages[$stageIndex]['awaiting'],
    };
@endphp

@once
    <link rel="stylesheet" href="@versionedAsset('css/proposal-review-progress.css')">
@endonce

<section class="pt-card pt-workflow" aria-labelledby="narrative-workflow-title">
    <div class="pt-progress-header">
        <div class="pt-progress-heading">
            <span class="pt-progress-icon"><x-ui-icon name="clipboard" :size="25" /></span>
            <div><h2 id="narrative-workflow-title">Narrative report progress</h2><p>{{ $reviewSubtitle }}</p></div>
        </div>
        <div class="pt-progress-summary">
            <strong>{{ $completedSteps }} of 4 complete</strong>
            <progress class="pt-progress-bar" max="4" value="{{ $completedSteps }}" aria-label="Completed narrative report stages" aria-valuetext="{{ $completedSteps }} of 4 complete">{{ $completedSteps }} of 4 complete</progress>
        </div>
    </div>

    <ol class="pt-stages" aria-label="Narrative report review stages">
        @foreach($reviewStages as $stage)
            @php
                $isDone = $loop->index < $stageIndex;
                $isCurrent = $loop->index === $stageIndex;
            @endphp
            <li @class(['pt-stage', 'pt-stage--done' => $isDone, 'pt-stage--current' => $isCurrent, 'pt-stage--returned' => $isCurrent && $isReturned]) @if($isCurrent) aria-current="step" @endif>
                <span class="pt-stage-number" aria-hidden="true">
                    @if($isDone)<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6" /></svg>@else{{ $loop->iteration }}@endif
                </span>
                <div class="pt-stage-copy">
                    <strong>{{ $stage['name'] }}</strong>
                    <span class="pt-stage-status">{{ $isDone ? $stage['outcome'] : ($isCurrent ? ($isReturned ? 'Returned for correction' : ($report->status === 'certificate_eligible' ? 'Certificate eligible' : 'Awaiting review')) : 'Pending') }}</span>
                </div>
            </li>
        @endforeach
    </ol>

    <div class="pt-progress-note"><x-ui-icon name="restore" :size="17" /><p>Returned reports are revised by the initiator and resubmitted to the CELP Secretary for a fresh completeness check.</p></div>
</section>
