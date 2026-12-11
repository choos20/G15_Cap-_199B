@php($pendingReopen = $reviewEvaluation?->pendingReopenRequest())
@if($reviewEvaluation?->isCompleted())
    <div class="evaluation-review-actions">
        <span class="er-review-state er-review-state--completed"><x-ui-icon name="check-circle" :size="15" />Reviewed &amp; accepted</span>
        @if(auth()->user()->role === 'celp_head')
            <button type="button" class="er-review-button" data-revision-url="{{ route('evaluations.reopen_completed', $reviewActivity) }}" data-revision-title="{{ $reviewActivity->title }}" data-revision-mode="reopen-completed">Reopen for editing</button>
        @else
            <span class="er-review-pending">Editing locked</span>
        @endif
    </div>
@elseif($pendingReopen)
    <div class="evaluation-review-actions">
        <span class="er-review-state er-review-state--waiting">Reopen requested</span>
        <a class="er-review-button" href="{{ route('evaluations.summary', $reviewActivity) }}#reopen-review">View request</a>
    </div>
@elseif(in_array(auth()->user()->role, \App\Services\EvaluationResultsService::AUTHORIZED_ROLES, true) && $reviewEvaluation?->isSubmitted())
    <div class="evaluation-review-actions">
        <button type="button" class="er-review-button" data-revision-url="{{ route('evaluations.return_for_correction', $reviewActivity) }}" data-revision-title="{{ $reviewActivity->title }}">Request revision</button>
        @if(! $reviewEvaluation->isCompleted() && ! $reviewEvaluation->correction_in_progress)
            <form method="POST" action="{{ route('evaluations.complete', $reviewActivity) }}" style="margin:0" data-confirm data-confirm-variant="evaluation-completion" data-confirm-title="Mark evaluation completed?" data-confirm-item="{{ $reviewActivity->title }}" data-confirm-item-caption="Evaluation under review" data-confirm-body="Confirm that you have reviewed the submitted forms and supporting evidence and accept this evaluation as complete." data-confirm-note="The initiator will be notified. Editing will be locked. Only CELP Head can reopen a completed evaluation for correction." data-confirm-note-tone="info" data-confirm-ok="Mark completed" data-confirm-cancel="Keep reviewing">
                @csrf
                <button type="submit" class="er-review-button er-review-button--complete">Mark completed</button>
            </form>
        @endif
    </div>
@elseif($reviewEvaluation?->correction_in_progress)
    <div class="evaluation-review-actions"><span class="er-review-state er-review-state--waiting">Revision in progress</span><span class="er-review-pending">Awaiting PI resubmission</span></div>
@else
    <div class="evaluation-review-actions"><span class="er-review-state">Not yet submitted</span><span class="er-review-pending">Awaiting PI submission</span></div>
@endif
