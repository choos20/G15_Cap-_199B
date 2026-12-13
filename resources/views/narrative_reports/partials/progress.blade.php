@php
    $stageIndex = match ($report->status) {
        'draft', 'submitted', 'returned_by_secretary' => 0,
        'endorsed_by_secretary', 'returned_by_coordinator' => 1,
        'endorsed_by_coordinator', 'returned_by_celp_head' => 2,
        'approved_by_celp_head', 'certificate_eligible' => 3,
        'certificate_issued' => 4,
        default => 0,
    };
    $returned = in_array($report->status, ['returned_by_secretary', 'returned_by_coordinator'], true);
    $stages = [
        ['name' => 'Secretary completeness', 'done' => 'Submitted'],
        ['name' => 'Coordinator endorsement', 'done' => 'Endorsed'],
        ['name' => 'CELP Head approval', 'done' => 'Approved'],
        ['name' => 'Certificate issuance', 'done' => 'Issued'],
    ];
@endphp

<section class="nr-workflow" aria-labelledby="nr-workflow-title">
    <div class="nr-workflow__header">
        <div><span class="nr-eyebrow"><x-ui-icon name="clock" :size="15" /> Report progress</span><h2 id="nr-workflow-title">Narrative report workflow</h2><p>{{ $returned ? $report->statusLabel().' — awaiting initiator revisions.' : ($report->statusLabel()) }}</p></div>
        <div class="nr-workflow__summary"><strong>{{ min($stageIndex, 4) }} of 4 complete</strong><progress max="4" value="{{ min($stageIndex, 4) }}" aria-label="Narrative report workflow progress">{{ min($stageIndex, 4) }} of 4</progress></div>
    </div>
    <ol class="nr-workflow__steps" aria-label="Narrative report workflow stages">
        @foreach($stages as $stage)
            @php($isDone = $loop->index < $stageIndex)
            @php($isCurrent = $loop->index === $stageIndex)
            <li class="{{ $isDone ? 'is-done' : '' }} {{ $isCurrent ? 'is-current' : '' }} {{ $isCurrent && $returned ? 'is-returned' : '' }}" @if($isCurrent) aria-current="step" @endif>
                <span class="nr-workflow__number">{{ $isDone ? '✓' : $loop->iteration }}</span>
                <strong>{{ $stage['name'] }}</strong>
                <small>{{ $isDone ? $stage['done'] : ($isCurrent ? ($returned ? 'Returned for correction' : 'Current stage') : 'Pending') }}</small>
            </li>
        @endforeach
    </ol>
</section>
