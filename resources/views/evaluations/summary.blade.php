@extends('layouts.admin')

@section('title', 'Evaluation summary')
@section('subtitle', $announcement->title)

@section('content')
    <style>
        .su-crumbs { font-size:0.85rem; color:#5b7067; margin-bottom:14px; }
        .su-crumbs a { color:#0b6a4a; text-decoration:none; font-weight:600; }
        .su-crumbs a:hover { text-decoration:underline; }

        .su-tiles { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:16px; }
        .su-tile { background:#fff; border:1px solid #e5e7eb; border-radius:16px; padding:22px; }
        .su-tile h4 { margin:0 0 10px; font-size:0.87rem; color:#52665d; font-weight:700; }
        .su-big { font-size:2.2rem; font-weight:800; color:#0f172a; line-height:1; }
        .su-sub { font-size:0.85rem; color:#5b7067; margin-top:5px; }

        .su-src { display:flex; align-items:center; gap:9px; padding:4px 0; font-size:0.88rem; color:#475569; }
        .su-src i { width:11px; height:11px; border-radius:3px; display:inline-block; flex-shrink:0; }
        .su-src b { margin-left:auto; color:#0f172a; font-variant-numeric:tabular-nums; }

        .su-card { background:#fff; border:1px solid #e5e7eb; border-radius:16px; padding:24px; margin-top:18px; }
        .su-card h3 { margin:0 0 4px; font-size:1.05rem; color:#0f172a; }
        .su-card .hint { font-size:0.85rem; color:#5b7067; margin-bottom:18px; }

        .su-row { display:grid; grid-template-columns:minmax(140px,240px) 1fr 46px; gap:14px; align-items:center; padding:7px 0; }
        .su-row .nm { font-size:0.9rem; color:#334155; }
        .su-track { height:13px; border-radius:4px; background:#f1f5f9; overflow:hidden; }
        .su-track i { display:block; height:100%; background:#0f7a52; border-radius:4px; }
        .su-val { text-align:right; font-weight:700; color:#0f172a; font-variant-numeric:tabular-nums; font-size:0.9rem; }
        .su-axis { display:flex; justify-content:space-between; margin-top:8px; padding-left:calc(min(240px,25%) + 14px);
                   padding-right:60px; font-size:0.78rem; color:#52665d; }

        .su-two { display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-top:18px; }
        @media (max-width: 860px) { .su-two { grid-template-columns:1fr; } }
        .su-rating-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
        .su-rating-grid > .su-card { margin-top:0; min-width:0; }
        .su-collapsible { padding:0; overflow:hidden; }
        .su-collapsible > summary { display:flex; align-items:center; justify-content:space-between; gap:18px; padding:24px; cursor:pointer; list-style:none; }
        .su-collapsible > summary::-webkit-details-marker { display:none; }
        .su-collapsible > summary::after { content:'Show'; flex:0 0 auto; padding:7px 11px; border:1px solid #cbd5e1; border-radius:8px; color:#334155; font-size:.78rem; font-weight:700; }
        .su-collapsible[open] > summary::after { content:'Hide'; border-color:#b7d8c7; background:#f0fdf4; color:#0b6a4a; }
        .su-collapsible > summary .hint { margin:4px 0 0; }
        .su-collapsible__body { padding:0 24px 24px; }
        @media (max-width: 860px) { .su-rating-grid { grid-template-columns:1fr; } }
        .su-correction-panel { margin-bottom:18px; padding:16px 18px; border-color:#f5d08a; background:#fffbeb; }
        .su-correction-header { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:12px; }
        .su-correction-header h3 { margin:0 0 3px; }
        .su-correction-header p { margin:0; color:#6b7280; font-size:.86rem; line-height:1.45; }
        .su-correction-badge { flex:0 0 auto; padding:5px 9px; border-radius:999px; background:#fef3c7; color:#92400e; font-size:.75rem; font-weight:700; }
        .su-correction-form { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:12px; align-items:end; }
        .su-correction-form label { display:block; margin-bottom:6px; color:#334155; font-size:.86rem; font-weight:700; }
        .su-correction-form textarea { display:block; width:100%; box-sizing:border-box; min-height:58px; resize:vertical; margin:0; padding:9px 10px; border:1px solid #cbd5e1; border-radius:8px; background:#fff; color:#0f172a; font:inherit; }
        .su-reopen-decision { grid-template-columns:minmax(0,1fr); }
        .su-reopen-decision__actions { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:10px; }
        .su-reopen-decision__actions button[value="decline"] { background:#fff; color:#0b6a4a; border:1px solid #b9d8c8; }
        #reopen-review { scroll-margin-top:20px; }
        #reopen-review p + p { margin-top:8px; }
        .su-correction-form textarea:focus { outline:2px solid #f59e0b; outline-offset:1px; border-color:#d97706; }
        .su-correction-form button { padding:10px 16px; border:0; border-radius:10px; background:#0b6a4a; color:#fff; font-weight:700; cursor:pointer; white-space:nowrap; }
        .su-review-return { position:relative; margin-left:auto; }
        .su-review-return > summary { display:inline-flex; align-items:center; justify-content:center; min-height:40px; padding:10px 16px; border:1px solid #d97706; border-radius:10px; background:#fff; color:#b45309; font-size:.9rem; font-weight:700; cursor:pointer; list-style:none; }
        .su-review-return > summary::-webkit-details-marker { display:none; }
        .su-review-return > summary:hover, .su-review-return[open] > summary { background:#fffbeb; border-color:#b45309; }
        .su-review-return__body { position:absolute; top:calc(100% + 10px); right:0; z-index:20; width:min(520px,calc(100vw - 48px)); padding:16px 18px; border:1px solid #f5d08a; border-radius:12px; background:#fffdf5; box-shadow:0 14px 32px rgba(120,76,15,.16); }
        .su-review-return__body h3 { margin:0 0 4px; font-size:.98rem; }
        .su-review-return__body p { margin:0 0 12px; color:#6b7280; font-size:.84rem; line-height:1.45; }
        .su-review-return__form label { display:block; margin-bottom:6px; color:#334155; font-size:.84rem; font-weight:700; }
        .su-review-return__form textarea { display:block; width:100%; min-height:78px; box-sizing:border-box; resize:vertical; padding:9px 10px; border:1px solid #cbd5e1; border-radius:8px; background:#fff; color:#0f172a; font:inherit; }
        .su-review-return__form textarea:focus { outline:2px solid #f59e0b; outline-offset:1px; border-color:#d97706; }
        .su-review-return__actions { display:flex; justify-content:flex-end; gap:8px; margin-top:12px; }
        .su-review-return__actions button { padding:10px 14px; border:0; border-radius:9px; background:#b45309; color:#fff; font-weight:700; cursor:pointer; }
        .su-correction-request { border-color:#f5d08a; background:#fffbeb; color:#92400e; }
        .su-correction-request p { margin:4px 0 0; color:#78350f; line-height:1.5; }
        .su-correction-request small { display:block; margin-top:5px; color:#92400e; }
        @media (max-width: 700px) {
            .su-correction-header { flex-direction:column; gap:8px; }
            .su-correction-form { grid-template-columns:1fr; }
            .su-correction-form button { justify-self:start; }
            .su-review-return { width:100%; }
            .su-review-return > summary { width:100%; box-sizing:border-box; }
            .su-review-return__body { position:static; width:auto; margin-top:10px; }
        }
        .su-quote { border-left:3px solid #e2e8f0; padding:4px 0 4px 14px; margin-bottom:14px; color:#475569; font-size:0.9rem; }
        .su-more { color:#0b6a4a; font-weight:700; font-size:0.86rem; background:none; border:none; cursor:pointer; padding:0; }
        .su-more:hover { text-decoration:underline; }

        .su-note { margin-top:18px; display:flex; gap:10px; align-items:flex-start; padding:14px 18px; border-radius:14px;
                   background:#f8fafc; border:1px solid #e2e8f0; color:#475569; font-size:0.87rem; }
    </style>

    @php
        $target = $evaluation->expected_beneficiaries;
        $reopenRequest = $evaluation->pendingReopenRequest();
        $respondentLabels = [
            'beneficiary' => 'Beneficiary',
            'implementer' => 'Student Volunteer / Implementer',
        ];
    @endphp

    <div class="su-crumbs">
        <a href="{{ route('student_org.evaluations') }}">Evaluations</a> &rsaquo; Evaluation summary
    </div>

    <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:18px">
        <h2 style="margin:0; font-size:1.5rem; color:#0f172a">{{ $announcement->title }}</h2>
        @if($canEncode && ! $evaluation->isSubmitted())
            <a href="{{ route('evaluations.encode', $announcement) }}"
               class="su-primary-button"
               style="margin-left:auto; padding:10px 16px; border-radius:12px; background:#0b6a4a; color:#fff; font-weight:700; text-decoration:none; font-size:0.9rem">
                Continue encoding
            </a>
        @elseif($canEncode && $evaluation->isSubmitted() && ! $evaluation->isCompleted() && ! $reopenRequest)
            <a href="#reopen-form"
               class="su-primary-button"
               style="margin-left:auto; padding:10px 16px; border-radius:12px; background:#0b6a4a; color:#fff; font-weight:700; text-decoration:none; font-size:0.9rem">
                Request to reopen
            </a>
        @endif
        @if(in_array(auth()->user()->role, \App\Services\EvaluationResultsService::AUTHORIZED_ROLES, true))
            @include('partials.evaluation_review_actions', ['reviewActivity' => $announcement, 'reviewEvaluation' => $evaluation])
        @endif
    </div>

    @if($reopenRequest)
        <section id="reopen-review" class="su-card su-correction-panel" aria-labelledby="reopen-review-title">
            <div class="su-correction-header"><div>
                <h3 id="reopen-review-title">Reopen request awaiting CELP decision</h3>
                <p>The evaluation remains submitted and locked until a CELP reviewer approves this request.</p>
                <p>Requested by {{ $reopenRequest->user?->name ?? 'the initiator' }} on {{ $reopenRequest->created_at->timezone(config('app.display_timezone', 'Asia/Manila'))->format('j M Y, g:i A') }}.</p>
                <p style="white-space:pre-wrap;overflow-wrap:anywhere"><strong>Reason:</strong> {{ $reopenRequest->reason }}</p>
            </div></div>
            @if(in_array(auth()->user()->role, \App\Http\Controllers\EvaluationController::REOPEN_REVIEW_ROLES, true))
                <form method="POST" action="{{ route('evaluations.reopen_decision', $announcement) }}" class="su-correction-form su-reopen-decision">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ $reopenRequest->id }}">
                    <div>
                        <label for="reopen-decision-reason">Decision comments *</label>
                        <textarea id="reopen-decision-reason" name="reason" required maxlength="500" rows="3" placeholder="Explain your decision and any corrections allowed.">{{ old('reason') }}</textarea>
                    </div>
                    <div class="su-reopen-decision__actions">
                        <button type="submit" name="decision" value="decline">Decline request</button>
                        <button type="submit" name="decision" value="approve">Approve reopening</button>
                    </div>
                </form>
            @endif
        </section>
    @endif

    @if($canEncode && $evaluation->isSubmitted() && ! $evaluation->isCompleted() && ! $reopenRequest)
        <div id="reopen-form" class="su-card su-correction-panel" role="region" aria-labelledby="reopen-title">
            <div class="su-correction-header">
                <div>
                    <h3 id="reopen-title">Request permission to reopen</h3>
                    <p>Explain what needs correcting. Your evaluation remains submitted and locked until CELP approves your request.</p>
                </div>
                <span class="su-correction-badge">Correction</span>
            </div>
            <form method="POST" action="{{ route('evaluations.reopen', $announcement) }}" class="su-correction-form">
                @csrf
                <div>
                    <label for="reopen-reason">Reason for correction <span style="color:#b45309" aria-hidden="true">*</span></label>
                    <textarea id="reopen-reason" name="reason" required maxlength="500" rows="2" placeholder="Briefly explain what needs to be corrected.">{{ old('reason') }}</textarea>
                </div>
                <button type="submit">Send reopen request</button>
            </form>
        </div>
    @endif

    @if(session('status'))
        <div style="margin-bottom:16px; padding:14px 18px; border-radius:12px; background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; font-weight:600">
            {{ session('status') }}
        </div>
    @endif

    @if($evaluation->isCompleted())
        <div class="su-note" role="status">
            <strong>Completed — reviewed and accepted.</strong>
            Reviewed and accepted by {{ $evaluation->reviewer?->name ?? 'CELP reviewer' }} on {{ $evaluation->completed_at->timezone(config('app.display_timezone', 'Asia/Manila'))->format('j M Y, g:i A') }}.
        </div>
    @elseif($evaluation->isSubmitted())
        <div class="su-note" role="status">Submitted — awaiting CELP review.</div>
    @endif
    @php
        $beneficiaryForms = $responsesByType->get('beneficiary', collect())->count();
    @endphp
    @if($evaluation->expected_beneficiaries !== null && $evaluation->expected_beneficiaries > 0 && $beneficiaryForms > $evaluation->expected_beneficiaries)
        <div class="su-note su-correction-request" role="status">
            <div><strong>Beneficiary counts need review.</strong>
                <p>{{ $beneficiaryForms }} beneficiary forms are recorded for {{ $evaluation->expected_beneficiaries }} eligible beneficiaries. Verify the attendance count and check for duplicate or incorrectly encoded forms.</p>
                @if($evaluation->isCompleted())<p>Only CELP Head can reopen this completed evaluation for correction.</p>@endif
            </div>
        </div>
    @endif
    @if($evaluation->correction_in_progress)
        @if($canEncode && $latestCorrectionRequest)
            <div class="su-note su-correction-request" role="alert">
                <div>
                    <strong>Correction requested by {{ $latestCorrectionRequest->user->name ?? 'an oversight reviewer' }}.</strong>
                    <p>{{ $latestCorrectionRequest->reason }}</p>
                    <small>{{ $latestCorrectionRequest->created_at->timezone(config('app.display_timezone', 'Asia/Manila'))->format('j M Y, g:i A') }}</small>
                </div>
            </div>
        @else
            <div class="su-note" role="status"><strong>Reopened for correction.</strong> These results are being updated and have not yet been resubmitted.</div>
        @endif
    @endif
    @if($canEncode && ! $evaluation->isSubmitted() && $submissionWarning)
        <div class="su-note" role="alert" style="border-color:#fed7aa; background:#fff7ed; color:#9a3412">
            <strong>Before submitting:</strong> {{ $submissionWarning }} Add the missing forms, or confirm below if this batch is intentionally incomplete.
        </div>
    @endif
    @if($errors->any())
        <div class="su-note" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="su-tiles">
        <div class="su-tile">
            <h4>Beneficiary responses</h4>
            <div class="su-big">{{ $responsesByType->get('beneficiary', collect())->count() }}</div>
            <div class="su-sub">@if($evaluation->paper_beneficiary_count !== null) of {{ $evaluation->paper_beneficiary_count }} paper forms received @else forms encoded @endif @if($target) · {{ $target }} beneficiaries attended @endif</div>
        </div>
        <div class="su-tile">
            <h4>Volunteer / implementer responses</h4>
            <div class="su-big">{{ $responsesByType->get('implementer', collect())->count() }}</div>
            <div class="su-sub">@if($evaluation->paper_implementer_count !== null) of {{ $evaluation->paper_implementer_count }} paper forms received @else forms encoded @endif</div>
        </div>
        <div class="su-tile">
            <h4>Total responses</h4>
            <div class="su-big">{{ $responseCount }}</div>
            <div class="su-sub">all respondent types</div>
        </div>
    </div>

    <div class="su-rating-grid">
    @foreach($respondentLabels as $type => $label)
        @php
            $typeResponses = $responsesByType->get($type, collect());
            $typeCriteria = $criteria->filter(fn ($criterion) => $criterion->respondent_type === $type);
        @endphp
        <div class="su-card">
            <h3>{{ $label }} ratings</h3>
            <div class="hint">{{ $typeResponses->count() }} {{ Str::plural('response', $typeResponses->count()) }} &middot; scale: 1 (Poor) to 5 (Excellent) &middot;
                average {{ isset($overallByType[$type]) ? number_format($overallByType[$type], 2).' / 5' : 'not available' }}
            </div>
            @if($typeResponses->isEmpty())
                <div style="padding:24px 0; color:#5b7067">No {{ strtolower($label) }} forms have been encoded yet.</div>
            @else
                <x-evaluation-ratings :show-type="false" :items="$typeCriteria->map(fn ($criterion) => ['label' => $criterion->short_label, 'respondent_type' => $type, 'average' => $averages[$type][$criterion->id] ?? null, 'legacy' => ! $criterion->is_active])" :overall="['Overall average' => $overallByType[$type] ?? null]" />
            @endif
        </div>
    @endforeach
    </div>

    @if($customQuestions->isNotEmpty())
        <div class="su-card">
            <h3>Additional question results</h3>
            <div class="hint">Answers to questions added for this activity</div>
            @foreach($customQuestions as $question)
                @php $answers = $question->answers->filter(fn ($answer) => filled($answer->answer)); @endphp
                <div style="padding:14px 0; border-top:1px solid #f1f5f9">
                    <strong style="color:#334155">{{ $question->question }}</strong>
                    <span style="color:#5b7067; font-size:.8rem"> · {{ $respondentLabels[$question->respondent_type] ?? ucfirst($question->respondent_type) }} · {{ $answers->count() }} answers</span>
                    @if($question->question_type === 'rating')
                        @php $average = $answers->avg(fn ($answer) => (float) $answer->answer); @endphp
                        <div style="margin-top:7px; color:#0f172a; font-weight:700">{{ $average !== null ? number_format($average, 2).' / 5 average' : 'No ratings' }}</div>
                    @elseif(in_array($question->question_type, ['yes_no_maybe', 'multiple_choice'], true))
                        <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:8px">
                            @foreach($answers->countBy(fn ($item) => $item->answer) as $answer => $count)
                                <span class="su-src" style="padding:6px 10px; border:1px solid #e2e8f0; border-radius:999px">{{ $answer }} <b>{{ $count }}</b></span>
                            @endforeach
                        </div>
                    @else
                        @forelse($answers as $answer)
                            <div class="su-quote" style="margin-top:8px">{{ $answer->answer }}</div>
                        @empty
                            <div style="margin-top:7px; color:#5b7067">No written answers.</div>
                        @endforelse
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <div class="su-card">
        <h3>Interest in volunteering again</h3>
        <div class="su-two" style="margin-top:0">
            @foreach($respondentLabels as $type => $label)
                <div>
                    <strong>{{ $label }}</strong>
                    @forelse($volunteerInterestCounts[$type] ?? [] as $answer => $count)
                        <div class="su-src">{{ ucfirst($answer) }} <b>{{ $count }}</b></div>
                    @empty
                        <div style="margin-top:7px; color:#5b7067; font-size:.88rem">No answers recorded.</div>
                    @endforelse
                </div>
            @endforeach
        </div>
    </div>

    <div class="su-card">
        <h3>How respondents heard about the activity</h3>
        <div class="hint">Respondents could select more than one source</div>
        @forelse($sourceCounts as $source => $count)
            <div class="su-src">{{ $heardAboutLabels[$source] ?? ucfirst(str_replace('_', ' ', $source)) }} <b>{{ $count }}</b></div>
        @empty
            <div style="color:#5b7067; font-size:.9rem">No responses recorded.</div>
        @endforelse
    </div>

    <details class="su-card su-collapsible">
        <summary>
            <span>
                <h3>Private paper-form proof</h3>
                <span class="hint">{{ $evidenceCount }} of {{ $responseCount }} encoded forms have a proof attachment. Only authorized activity owners and oversight staff can open these files.</span>
            </span>
        </summary>
        <div class="su-collapsible__body">
        @forelse($responses->sortBy(fn ($response) => [$response->respondent_type, $response->form_number ?? $response->id]) as $response)
            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; padding:11px 0; border-top:1px solid #f1f5f9">
                <div>
                    <strong style="color:#334155">{{ ucfirst($response->respondent_type) }} Form {{ $response->form_number ?? $loop->iteration }}</strong>
                    <div style="color:#5b7067; font-size:.8rem; margin-top:3px">
                        Uploaded by {{ $response->evidence?->uploader?->name ?? $response->encoder?->name ?? 'Unknown uploader' }}
                        &middot; {{ $response->evidence?->created_at?->timezone(config('app.display_timezone', 'Asia/Manila'))->format('M j, Y g:i A') ?? 'No proof attached' }}
                    </div>
                </div>
                @if($response->evidence)
                    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap">
                        <span style="color:#5b7067; font-size:.8rem; overflow-wrap:anywhere">{{ $response->evidence->original_name }}</span>
                        <a href="{{ route('evaluations.responses.evidence', $response) }}" target="_blank" rel="noopener" style="color:#0b6a4a; font-weight:700; font-size:.84rem">View</a>
                        <a href="{{ route('evaluations.responses.evidence', ['response' => $response, 'download' => 1]) }}" style="color:#0b6a4a; font-weight:700; font-size:.84rem">Download</a>
                    </div>
                @else
                    <span style="color:#9a3412; font-size:.84rem">Proof not attached</span>
                @endif
            </div>
        @empty
            <div style="color:#5b7067; font-size:.9rem">No encoded forms are available yet.</div>
        @endforelse
        </div>
    </details>

    <div class="su-two">
        <div class="su-card" style="margin-top:0">
            <h3>Suggestions</h3>
            <div class="hint">{{ $suggestions->count() }} of {{ $responseCount }} responded</div>
            @forelse($suggestions->take(3) as $text)
                <div class="su-quote">{{ $text }}</div>
            @empty
                <div style="color:#5b7067; font-size:0.9rem">No suggestions were recorded.</div>
            @endforelse
            @if($suggestions->count() > 3)
                <div id="more-suggestions" style="display:none">
                    @foreach($suggestions->slice(3) as $text)
                        <div class="su-quote">{{ $text }}</div>
                    @endforeach
                </div>
                <button type="button" class="su-more" data-reveal="more-suggestions">Show all {{ $suggestions->count() }} suggestions</button>
            @endif
        </div>

        <div class="su-card" style="margin-top:0">
            <h3>Observations</h3>
            <div class="hint">{{ $observations->count() }} of {{ $responseCount }} responded</div>
            @forelse($observations->take(3) as $text)
                <div class="su-quote">{{ $text }}</div>
            @empty
                <div style="color:#5b7067; font-size:0.9rem">No observations were recorded.</div>
            @endforelse
            @if($observations->count() > 3)
                <div id="more-observations" style="display:none">
                    @foreach($observations->slice(3) as $text)
                        <div class="su-quote">{{ $text }}</div>
                    @endforeach
                </div>
                <button type="button" class="su-more" data-reveal="more-observations">Show all {{ $observations->count() }} observations</button>
            @endif
        </div>
    </div>

    @if($canEncode && ! $evaluation->isSubmitted() && $responseCount > 0)
        <form method="POST" action="{{ route('evaluations.finish', $announcement) }}" style="margin-top:18px"
              data-confirm
              data-confirm-title="{{ $submissionWarning ? 'Submit incomplete batch?' : 'Submit this evaluation batch?' }}"
              data-confirm-body="Submit {{ $responsesByType->get('beneficiary', collect())->count() }} beneficiary forms{{ $evaluation->paper_beneficiary_count !== null ? ' of '.$evaluation->paper_beneficiary_count.' received' : '' }} and {{ $responsesByType->get('implementer', collect())->count() }} volunteer / implementer forms{{ $evaluation->paper_implementer_count !== null ? ' of '.$evaluation->paper_implementer_count.' received' : '' }}{{ $submissionWarning ? '. '.$submissionWarning : '. All recorded paper forms are accounted for.' }}"
              data-confirm-note="Submission locks editing. Corrections require CELP approval. Only CELP Head can reopen completed evaluations."
              data-confirm-ok="Submit batch"
              data-confirm-cancel="Keep reviewing"
              data-confirm-tone="{{ $submissionWarning ? 'warning' : 'success' }}">
            @csrf
            @if($submissionWarning)
                <label style="display:flex; align-items:flex-start; gap:8px; margin-bottom:12px; color:#9a3412; font-size:.88rem">
                    <input type="checkbox" name="confirm_incomplete" value="1" required style="margin-top:3px">
                    <span>{{ $submissionWarning }} I understand that I am submitting this batch before all recorded paper forms are encoded.</span>
                </label>
            @endif
            <button type="submit"
                    class="su-primary-button"
                    style="padding:12px 20px; border-radius:12px; background:#0b6a4a; color:#fff; border:none; font-weight:700; cursor:pointer; font-size:0.92rem">
                Submit this batch
            </button>
            <span style="margin-left:12px; color:#52665d; font-size:0.87rem">Submission locks editing. Corrections require CELP approval.</span>
        </form>
    @endif

    @if($history->isNotEmpty())
        <details class="su-card su-collapsible">
            <summary>
                <span>
                    <h3>Submission and correction history</h3>
                    <span class="hint">{{ $history->count() }} recorded {{ Str::plural('event', $history->count()) }}</span>
                </span>
            </summary>
            <div class="su-collapsible__body">
            @foreach($history as $event)
                <div style="padding:10px 0;border-bottom:1px solid #e2e8f0;color:#475569">
                    <strong>{{ \Illuminate\Support\Str::headline($event->action) }}</strong> by {{ $event->user->name ?? 'Unavailable user' }} · {{ $event->created_at->timezone(config('app.display_timezone', 'Asia/Manila'))->format('j M Y, g:i A') }}
                    · {{ $event->beneficiary_count }} beneficiary, {{ $event->implementer_count }} volunteer / implementer forms
                    @if($event->reason)<div>Reason: {{ $event->reason }}</div>@endif
                </div>
            @endforeach
            </div>
        </details>
    @endif

    @if($evaluation->isSubmitted())
        <div class="su-note">
            <span aria-hidden="true">✅</span>
            <div>
                Batch submitted {{ $evaluation->submitted_at->format('j M Y, g:i A') }}
                @if($evaluation->submitter) by {{ $evaluation->submitter->name }} @endif.
                Averages are computed from the individual responses stored against this activity.
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.su-more').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var target = document.getElementById(btn.dataset.reveal);
                    if (!target) return;
                    target.style.display = 'block';
                    btn.style.display = 'none';
                });
            });
        });
    </script>
@if(in_array(auth()->user()->role, \App\Services\EvaluationResultsService::AUTHORIZED_ROLES, true))
    @include('partials.evaluation_revision_dialog')
@endif
@endsection
