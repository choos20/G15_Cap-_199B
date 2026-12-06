@props(['project', 'compliance' => false])
@php
    $state = $compliance ? $project->csa_state : $project->status;
    $tone = match (true) {
        $state === 'changes_requested', str_starts_with((string) $state, 'returned_by_') => 'attention',
        $compliance && $state === 'submitted' => 'review',
        $state === 'cleared', $state === 'csa_cleared',
            ! $compliance && in_array($state, ['endorsed_by_secretary', 'endorsed_by_coordinator', 'approved'], true) => 'endorsed',
        default => 'pending',
    };
    $icon = match ($tone) {
        'endorsed' => 'check-circle',
        'attention' => 'circle-help',
        'review' => 'file',
        default => 'clock',
    };
@endphp
<span {{ $attributes->class(['proposal-status', 'proposal-status--'.$tone]) }}><x-ui-icon :name="$icon" :size="15" /><span>{{ $compliance ? $project->csaStatusLabel() : $project->trackingStatusLabel() }}</span></span>
