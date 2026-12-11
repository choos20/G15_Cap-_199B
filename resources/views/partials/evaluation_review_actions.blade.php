@php($pendingReopen = $reviewEvaluation?->pendingReopenRequest())
@if($reviewEvaluation?->isCompleted())
    <span class="er-review-pending">Completed &middot; editing locked</span>
@elseif($pendingReopen)
    <a class="er-review-button" href="{{ route('evaluations.summary', $reviewActivity) }}#reopen-review">Reopen requested</a>
@elseif(in_array(auth()->user()->role, \App\Services\EvaluationResultsService::AUTHORIZED_ROLES, true) && $reviewEvaluation?->isSubmitted())
    <div class="evaluation-review-actions">
        <button type="button" class="er-review-button" data-revision-url="{{ route('evaluations.return_for_correction', $reviewActivity) }}" data-revision-title="{{ $reviewActivity->title }}">Request revision</button>
        @if(! $reviewEvaluation->isCompleted() && ! $reviewEvaluation->correction_in_progress)
            <form method="POST" action="{{ route('evaluations.complete', $reviewActivity) }}" style="margin:0" data-confirm data-confirm-variant="evaluation-completion" data-confirm-title="Mark evaluation completed?" data-confirm-item="{{ $reviewActivity->title }}" data-confirm-item-caption="Evaluation under review" data-confirm-body="Confirm that you have reviewed the submitted forms and supporting evidence and accept this evaluation as complete." data-confirm-note="The project initiator will be notified. Completed evaluations cannot be edited or reopened." data-confirm-note-tone="info" data-confirm-ok="Mark completed" data-confirm-cancel="Keep reviewing">
                @csrf
                <button type="submit" class="er-review-button er-review-button--complete">Mark completed</button>
            </form>
        @endif
    </div>
@elseif($reviewEvaluation?->correction_in_progress)
    <span class="er-review-pending">Awaiting resubmission</span>
@else
    <span class="er-review-pending">Awaiting submission</span>
@endif
