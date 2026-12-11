@php
    // The proposal's current stage resets on resubmission; earlier cycles do not add progress.
    $stageIndex = match ($project->status) {
        'submitted', 'returned_by_secretary' => 0,
        'endorsed_by_secretary', 'returned_by_coordinator' => 1,
        'endorsed_by_coordinator', 'returned_by_celp_head' => 2,
        'approved', 'returned_by_csa' => 3,
        'csa_cleared' => 4,
        default => -1,
    };
    $isArchived = $project->trashed();
    $isReturned = str_starts_with($project->status, 'returned_by_');
    $completedSteps = max(0, min($stageIndex, 4));
    $reviewStages = [
        ['name' => 'Secretary endorsement', 'outcome' => 'Endorsed', 'awaiting' => 'Awaiting CELP Secretary endorsement.'],
        ['name' => 'CELP Coordinator endorsement', 'outcome' => 'Endorsed', 'awaiting' => 'Awaiting CELP Coordinator endorsement.'],
        ['name' => 'CELP Head approval', 'outcome' => 'Approved', 'awaiting' => 'Awaiting CELP Head approval.'],
        ['name' => 'CSA clearance', 'outcome' => 'Cleared', 'awaiting' => 'Awaiting CSA clearance.'],
    ];
    $reviewSubtitle = match (true) {
        $isArchived => 'Archived — restore this proposal to continue review.',
        $isReturned => $project->trackingStatusLabel().' — awaiting initiator revisions.',
        $stageIndex === 4 => 'CSA clearance complete — proposal fully approved.',
        $stageIndex === 3 && $project->csa_state === 'awaiting_submission' => 'Awaiting CSA requirements from the project initiator.',
        $stageIndex === 3 && $project->csa_state === 'changes_requested' => 'Awaiting additional CSA documents from the project initiator.',
        $stageIndex === 3 && $project->csa_state === 'awaiting_signed_loi' => 'Initial documents reviewed · Signed LOI pending.',
        $stageIndex === 3 && $project->csa_state === 'signed_loi_correction' => 'Awaiting a corrected signed LOI from the project initiator.',
        $stageIndex === 3 && $project->csa_state === 'signed_loi_submitted' => 'Signed LOI submitted · Awaiting CSA verification.',
        $stageIndex >= 0 => $reviewStages[$stageIndex]['awaiting'],
        default => 'Contact the CELP Secretary to confirm the current review stage.',
    };
@endphp

@once
    {{-- A separate asset path keeps cached tracking styles from retaining old stage colors. --}}
    <link rel="stylesheet" href="@versionedAsset('css/proposal-review-progress.css')">
@endonce

<section class="pt-card pt-workflow" aria-labelledby="workflow-title">
    <div class="pt-progress-header">
        <div class="pt-progress-heading">
            <span class="pt-progress-icon"><x-ui-icon name="clipboard" :size="25" /></span>
            <div><h2 id="workflow-title">Proposal review progress</h2><p>{{ $reviewSubtitle }}</p></div>
        </div>
        <div class="pt-progress-summary">
            @if($stageIndex >= 0)
                <strong>{{ $completedSteps }} of 4 complete</strong>
                <progress class="pt-progress-bar" max="4" value="{{ $completedSteps }}" aria-label="Completed steps in the current review cycle" aria-valuetext="{{ $completedSteps }} of 4 complete">{{ $completedSteps }} of 4 complete</progress>
            @else
                <span class="pt-progress-unavailable">Progress unavailable</span>
            @endif
        </div>
    </div>

    <ol class="pt-stages" aria-label="Proposal review stages">
        @foreach($reviewStages as $stage)
            @php
                $isDone = $loop->index < $stageIndex;
                $isCurrent = $loop->index === $stageIndex;
            @endphp
            <li @class(['pt-stage', 'pt-stage--done' => $isDone, 'pt-stage--current' => $isCurrent, 'pt-stage--returned' => $isCurrent && $isReturned && ! $isArchived, 'pt-stage--paused' => $isCurrent && $isArchived]) @if($isCurrent) aria-current="step" @endif>
                <span class="pt-stage-number" aria-hidden="true">
                    @if($isDone)<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6" /></svg>@else{{ $loop->iteration }}@endif
                </span>
                <div class="pt-stage-copy">
                    <strong>{{ $stage['name'] }}</strong>
                    <span class="pt-stage-status">{{ $isDone ? $stage['outcome'] : ($isCurrent ? ($isArchived ? 'Paused while archived' : ($isReturned ? 'Returned for revision' : ($stageIndex === 3 && $project->csa_state ? $project->csaStatusLabel() : 'Awaiting review'))) : 'Pending') }}</span>
                </div>
            </li>
        @endforeach
    </ol>

    <div class="pt-progress-note"><x-ui-icon name="restore" :size="17" /><p>{{ $stageIndex === 3 && $project->csa_state ? 'CSA document corrections return directly to CSA. Proposal amendments require a new CELP review.' : 'Resubmitted proposals return to the Secretary for review.' }}</p></div>
</section>
