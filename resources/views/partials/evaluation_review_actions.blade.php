@if(in_array(auth()->user()->role, \App\Services\EvaluationResultsService::AUTHORIZED_ROLES, true) && $reviewEvaluation?->isSubmitted())
    <div class="evaluation-review-actions" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
        <button type="button" class="er-review-button" data-revision-url="{{ route('evaluations.return_for_correction', $reviewActivity) }}" data-revision-title="{{ $reviewActivity->title }}">Request revision</button>
        @if(! $reviewEvaluation->isCompleted() && ! $reviewEvaluation->correction_in_progress)
            <form method="POST" action="{{ route('evaluations.complete', $reviewActivity) }}" style="margin:0" data-confirm data-confirm-title="Mark evaluation completed?" data-confirm-body="Confirm that you have reviewed and accepted this evaluation. The initiator will be notified and editing will stay locked." data-confirm-ok="Mark completed" data-confirm-cancel="Keep reviewing">
                @csrf
                <button type="submit" class="er-review-button er-review-button--complete">Mark completed</button>
            </form>
        @endif
    </div>
@elseif($reviewEvaluation?->correction_in_progress)
    <span>Awaiting resubmission</span>
@else
    <span>Awaiting submission</span>
@endif
