<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\EvaluationCustomAnswer;
use App\Models\EvaluationCustomQuestion;
use App\Models\EvaluationResponse;
use App\Models\EvaluationResponseEvidence;
use App\Models\EvaluationResponseRating;
use App\Notifications\ProjectStatusChanged;
use App\Support\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Beneficiary evaluations for completed activities.
 *
 * Beneficiaries answer a printed form at the venue. The project initiator —
 * the student organization or college/department that ran the activity —
 * encodes those forms here afterwards, one saved form per respondent. CELP
 * staff read the resulting summaries but never encode.
 */
class EvaluationController extends Controller
{
    /** Roles that run activities and therefore encode their own forms. */
    private const INITIATOR_ROLES = ['student_org', 'college_department'];

    /** Roles that read every summary but encode nothing. */
    private const OVERSIGHT_ROLES = ['celp_secretary', 'coordinator', 'celp_head', 'csa_director'];

    public const REOPEN_REVIEW_ROLES = ['celp_secretary', 'coordinator', 'celp_head'];

    /**
     * Activities eligible for evaluation: the initiator's own completed
     * activities under a project that cleared review.
     */
    private function eligibleQuery(Request $request)
    {
        $user = $request->user();

        $query = Announcement::query()
            // Response counts are eager loaded with the batch; the list shows
            // one per row and would otherwise issue a query per activity.
            ->with([
                'creator',
                'project',
                'evaluation' => fn ($e) => $e->with('reviewer')->withCount([
                    'responses',
                    'responses as beneficiary_responses_count' => fn ($responses) => $responses->where('respondent_type', 'beneficiary'),
                    'responses as implementer_responses_count' => fn ($responses) => $responses->where('respondent_type', 'implementer'),
                ]),
            ])
            ->whereNotNull('event_date')
            // event_date is stored as a Manila-local datetime, not UTC.
            ->where('event_date', '<=', Carbon::now('Asia/Manila')->format('Y-m-d H:i:s'))
            ->whereHas('project', fn ($p) => $p->whereIn('status', ['approved', 'csa_cleared']));

        // Initiators see what they ran, plus activities whose submitted batch
        // they are responsible for correcting. Oversight roles see everything.
        if (in_array($user->role, self::INITIATOR_ROLES, true)) {
            $query->where(function ($activities) use ($user) {
                $activities->where('created_by', $user->id)
                    ->orWhereHas('evaluation', fn ($evaluation) => $evaluation
                        ->where('submitted_by', $user->id));
            });
        } elseif (! in_array($user->role, self::OVERSIGHT_ROLES, true)) {
            abort(403, 'Unauthorized');
        }

        return $query;
    }

    public function index(Request $request)
    {
        $activities = $this->eligibleQuery($request)
            ->when($request->query('q'), function ($q, $term) {
                $q->where(function ($w) use ($term) {
                    $w->where('title', 'like', "%{$term}%")
                        ->orWhere('event_location', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('event_date')
            ->get();

        // AY options come from the full eligible set, so the filter still
        // offers a year even after it has been filtered out of the list.
        $ayOptions = AcademicPeriod::labelsFrom(
            $this->eligibleQuery($request)->pluck('event_date')
        );

        $ay = $request->query('ay') ?: AcademicPeriod::current();
        if ($range = AcademicPeriod::range($ay)) {
            [$from, $to] = $range;
            $activities = $activities->filter(
                fn ($a) => $a->event_date >= $from && $a->event_date <= $to
            );
        }

        // Status is derived from the responses on file, so it is filtered
        // here rather than in SQL.
        $status = $request->query('status');
        if ($status && array_key_exists($status, Evaluation::STATUS_LABELS)) {
            $activities = $activities->filter(
                fn ($a) => $this->statusOf($a) === $status
            );
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $activities = new LengthAwarePaginator(
            $activities->forPage($page, 10)->values(),
            $activities->count(),
            10,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );
        $activities->withQueryString();

        return view('evaluations.index', [
            'activities' => $activities,
            'ayOptions' => $ayOptions,
            'ay' => $ay,
            'status' => $status,
            'q' => $request->query('q'),
            'canEncode' => in_array($request->user()->role, self::INITIATOR_ROLES, true),
        ]);
    }

    /** Status of an activity that may not have an evaluation row yet. */
    private function statusOf(Announcement $announcement): string
    {
        return $announcement->evaluation?->status() ?? 'not_started';
    }

    private function isInitiator($user): bool
    {
        return in_array($user->role, self::INITIATOR_ROLES, true);
    }

    /**
     * The activity owner always manages its evaluation. The person who last
     * submitted the batch may also manage it while the batch is submitted or
     * reopened by CELP for correction. A submitted batch stays locked while
     * its initiator requests permission to reopen it.
     */
    private function canManageEvaluation($user, Announcement $announcement, ?Evaluation $evaluation = null): bool
    {
        if (! $this->isInitiator($user)) {
            return false;
        }

        $evaluation ??= $announcement->evaluation;

        return (int) $announcement->created_by === (int) $user->id
            || ($evaluation
                && ($evaluation->isSubmitted() || $evaluation->correction_in_progress)
                && (int) $evaluation->submitted_by === (int) $user->id);
    }

    private function authorizeActivityEligibility(Request $request, Announcement $announcement): void
    {
        $user = $request->user();

        abort_unless($this->isInitiator($user), 403,
            'Only the project initiator encodes beneficiary evaluations.');

        abort_unless($announcement->project()
            ->whereIn('status', ['approved', 'csa_cleared'])
            ->exists(), 403,
            'This activity is not part of an approved project.');

        abort_unless($announcement->eventHasPassed(), 403,
            'This activity has not taken place yet.');
    }

    /**
     * Guard for anything that writes. The activity owner or the original
     * submitter may encode while the batch is open for correction.
     */
    private function authorizeEncoding(Request $request, Announcement $announcement): void
    {
        $this->authorizeActivityEligibility($request, $announcement);

        abort_unless($this->canManageEvaluation($request->user(), $announcement), 403,
            'You may only encode evaluations for activities you own or submitted.');
    }

    private function authorizeCorrection(Request $request, Announcement $announcement, Evaluation $evaluation): void
    {
        $this->authorizeActivityEligibility($request, $announcement);

        abort_unless($this->canManageEvaluation($request->user(), $announcement, $evaluation), 403,
            'Only the activity owner or original submitter can reopen this evaluation.');
    }

    private function canReturnForCorrection($user, Evaluation $evaluation): bool
    {
        return in_array($user->role, self::OVERSIGHT_ROLES, true)
            && $evaluation->isSubmitted() && ! $evaluation->isCompleted();
    }

    private function authorizeReturnForCorrection(Request $request, Announcement $announcement, Evaluation $evaluation): void
    {
        abort_unless(
            $this->canReturnForCorrection($request->user(), $evaluation),
            403,
            'Only oversight staff can return a submitted evaluation for correction.'
        );
    }

    /** Guard for read-only screens. */
    private function authorizeViewing(Request $request, Announcement $announcement): void
    {
        $user = $request->user();

        if (in_array($user->role, self::OVERSIGHT_ROLES, true)) {
            return;
        }

        abort_unless($this->canManageEvaluation($user, $announcement), 403, 'Unauthorized');
    }

    /** The batch is created on first visit, not before it is needed. */
    private function batchFor(Announcement $announcement): Evaluation
    {
        return Evaluation::firstOrCreate(['announcement_id' => $announcement->id]);
    }

    /** Ensure a new activity gets its own copy of the five default criteria. */
    private function criteriaFor(Evaluation $evaluation, string $respondentType)
    {
        if (! $evaluation->criterionSelections()->where('respondent_type', $respondentType)->exists()) {
            EvaluationCriterion::active($respondentType)->values()->each(
                fn ($criterion, int $index) => $evaluation->criterionSelections()->create([
                    'criterion_id' => $criterion->id,
                    'respondent_type' => $respondentType,
                    'sort_order' => $index,
                ])
            );
        }

        return $evaluation->criteriaFor($respondentType);
    }

    public function encode(Request $request, Announcement $announcement)
    {
        $this->authorizeEncoding($request, $announcement);

        $evaluation = $this->batchFor($announcement);

        abort_if($evaluation->isSubmitted(), 403,
            'This evaluation batch has been submitted and can no longer be edited.');

        $respondentType = $request->query('respondent_type', 'beneficiary');
        abort_unless(in_array($respondentType, ['beneficiary', 'implementer'], true), 422, 'Invalid respondent type.');

        $editResponse = $request->query('edit_response')
            ? $evaluation->responses()
                ->where('respondent_type', $respondentType)
                ->with([
                    'ratings',
                    'customAnswers',
                    'evidence' => fn ($query) => $query->select([
                        'id', 'evaluation_response_id', 'original_name', 'file_mime', 'file_size', 'uploaded_by', 'created_at',
                    ]),
                ])
                ->findOrFail($request->query('edit_response'))
            : null;

        $criteria = $this->criteriaFor($evaluation, $respondentType);
        $availableCriteria = EvaluationCriterion::active($respondentType);

        return view('STUDENT_ORGANIZATION_PRESIDENT.evaluations.encode', [
            'announcement' => $announcement->load('creator'),
            'evaluation' => $evaluation,
            'respondentType' => $respondentType,
            'editResponse' => $editResponse,
            'savedResponses' => $evaluation->responses()
                ->where('respondent_type', $respondentType)
                ->orderBy('form_number')->orderBy('id')
                ->get(['id', 'evaluation_id', 'respondent_type', 'form_number', 'created_at']),
            'removedResponses' => $evaluation->responses()->withoutGlobalScope('active_forms')
                ->whereNotNull('removed_at')->where('respondent_type', $respondentType)->orderByDesc('removed_at')
                ->get(['id', 'evaluation_id', 'respondent_type', 'removed_form_number', 'removal_reason']),
            'respondentTypes' => [
                'beneficiary' => 'Beneficiary',
                'implementer' => 'Student Volunteer / Implementer',
            ],
            'criteria' => $criteria,
            'availableCriteria' => $availableCriteria,
            'selectedCriterionIds' => $criteria->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'heardAboutOptions' => EvaluationResponse::heardAboutOptions($respondentType),
            'customQuestions' => $evaluation->customQuestions()
                ->where('respondent_type', $respondentType)
                ->orderBy('sort_order')
                ->get(),
            'questionsLocked' => $evaluation->responses()->withoutGlobalScope('active_forms')->exists(),
            'responseCounts' => $evaluation->responses()
                ->selectRaw('respondent_type, COUNT(*) as total')
                ->groupBy('respondent_type')
                ->pluck('total', 'respondent_type'),
            'encodedCount' => $evaluation->responses()->where('respondent_type', $respondentType)->count(),
            'evidenceCount' => $evaluation->responses()
                ->where('respondent_type', $respondentType)
                ->whereHas('evidence')
                ->count(),
            'totalEncodedCount' => $evaluation->responses()->count(),
            'runningAverage' => $evaluation->overallAverage($respondentType),
            'criterionAverages' => $evaluation->averagesByCriterion($respondentType),
            'submissionWarning' => $this->submissionWarning($evaluation),
            // A new response is saved before the finish action is checked. Use
            // the projected count so the UI does not warn when this is the
            // final missing form.
            'submissionWarningAfterSave' => $this->submissionWarning(
                $evaluation,
                $editResponse ? null : $respondentType
            ),
        ]);
    }

    /**
     * Save one encoded paper form. Each call creates a new response with its
     * own set of criterion scores; nothing is ever hand-tallied.
     */
    public function storeResponse(Request $request, Announcement $announcement)
    {
        return $this->saveResponse($request, $announcement);
    }

    public function updateResponse(Request $request, Announcement $announcement, EvaluationResponse $response)
    {
        return $this->saveResponse($request, $announcement, $response);
    }

    private function saveResponse(Request $request, Announcement $announcement, ?EvaluationResponse $response = null)
    {
        $this->authorizeEncoding($request, $announcement);

        $evaluation = $this->batchFor($announcement);

        abort_if($evaluation->isSubmitted(), 403,
            'This evaluation batch has been submitted and can no longer be edited.');

        $respondentType = $request->input('respondent_type');
        abort_unless(in_array($respondentType, ['beneficiary', 'implementer'], true), 422, 'Select a valid respondent group.');
        if ($response) {
            abort_unless(
                $response->evaluation_id === $evaluation->id
                    && $response->respondent_type === $respondentType,
                404
            );
        }
        $criteria = $this->criteriaFor($evaluation, $respondentType);
        $questions = $evaluation->customQuestions()
            ->where('respondent_type', $respondentType)
            ->orderBy('sort_order')
            ->get();

        $rules = [
            'heard_about' => ['nullable', 'in:' . implode(',', array_keys(EvaluationResponse::HEARD_ABOUT))],
            'heard_about_sources' => ['nullable', 'array'],
            'heard_about_sources.*' => [Rule::in(array_keys(EvaluationResponse::heardAboutOptions($respondentType)))],
            'suggestions' => ['nullable', 'string', 'max:1000'],
            'observations' => ['nullable', 'string', 'max:1000'],
            'volunteer_interest' => ['nullable', 'in:yes,no,maybe'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
        $messages = [];

        // Every active criterion must carry a score — a partially rated form
        // would silently skew that criterion's average.
        foreach ($criteria as $criterion) {
            $rules["ratings.{$criterion->id}"] = ['required', 'integer', 'between:1,5'];
            $messages["ratings.{$criterion->id}.required"] =
                'Rate "' . $criterion->short_label . '" before saving this form.';
        }

        foreach ($questions as $question) {
            $field = "custom_answers.{$question->id}";
            $required = $question->is_required ? 'required' : 'nullable';
            $rules[$field] = match ($question->question_type) {
                'rating' => [$required, 'integer', 'between:1,5'],
                'text' => [$required, 'string', 'max:1000'],
                'yes_no_maybe' => [$required, 'in:yes,no,maybe'],
                'multiple_choice' => [$required, Rule::in($question->options ?? [])],
                default => ['prohibited'],
            };
            if ($question->is_required) {
                $messages["{$field}.required"] = 'Answer "' . $question->question . '" before saving this form.';
            }
        }

        $data = $request->validate($rules, $messages);

        $evidenceFile = $request->file('evidence');
        if (! $evidenceFile && ! ($response && $response->evidence()->exists())) {
            return Redirect::back()
                ->withErrors(['evidence' => 'Attach the scanned or photographed paper form before saving this response.'])
                ->withInput();
        }

        $evidenceBytes = null;
        $evidenceName = null;
        $evidenceMime = null;
        if ($evidenceFile) {
            $evidenceBytes = $evidenceFile->get();
            abort_unless(is_string($evidenceBytes) && $evidenceBytes !== '', 422, 'The evidence file could not be read. Please retry the upload.');
            $evidenceName = preg_replace(
                '/[\r\n\0]/',
                '',
                basename(str_replace('\\', '/', $evidenceFile->getClientOriginalName()))
            ) ?: 'evaluation-proof';
            $evidenceMime = $evidenceFile->getMimeType() ?: 'application/octet-stream';
        }

        DB::transaction(function () use (
            $data,
            $evaluation,
            $criteria,
            $questions,
            $respondentType,
            $request,
            $evidenceBytes,
            $evidenceName,
            $evidenceMime,
            &$response
        ) {
            $evaluation = Evaluation::whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            abort_if($evaluation->isSubmitted() || $evaluation->isCompleted(), 403, 'This evaluation is locked.');
            if ($response) {
                abort_unless($evaluation->responses()->whereKey($response->id)->exists(), 409, 'This form was removed. Refresh before editing.');
            }
            $attributes = [
                'heard_about' => $data['heard_about'] ?? null,
                'heard_about_sources' => $data['heard_about_sources'] ?? null,
                'volunteer_interest' => $data['volunteer_interest'] ?? null,
                'suggestions' => $data['suggestions'] ?? null,
                'observations' => $data['observations'] ?? null,
            ];
            if ($response) {
                $response->update($attributes);
            } else {
                $response = EvaluationResponse::create($attributes + [
                    'evaluation_id' => $evaluation->id,
                    'respondent_type' => $respondentType,
                    'form_number' => (int) $evaluation->responses()
                        ->where('respondent_type', $respondentType)
                        ->max('form_number') + 1,
                    'source' => EvaluationResponse::SOURCE_PAPER,
                    'encoded_by' => $request->user()->id,
                ]);
            }

            if ($evidenceBytes !== null) {
                EvaluationResponseEvidence::updateOrCreate(
                    ['evaluation_response_id' => $response->id],
                    [
                        'original_name' => $evidenceName,
                        'file_mime' => $evidenceMime,
                        'file_size' => strlen($evidenceBytes),
                        'file_sha256' => hash('sha256', $evidenceBytes),
                        'file_data' => $evidenceBytes,
                        'uploaded_by' => $request->user()->id,
                    ]
                );
            }

            foreach ($criteria as $criterion) {
                EvaluationResponseRating::updateOrCreate(
                    ['response_id' => $response->id, 'criterion_id' => $criterion->id],
                    ['score' => (int) $data['ratings'][$criterion->id]]
                );
            }

            foreach ($questions as $question) {
                $answer = $data['custom_answers'][$question->id] ?? null;
                if ($answer !== null && $answer !== '') {
                    EvaluationCustomAnswer::updateOrCreate(
                        ['response_id' => $response->id, 'question_id' => $question->id],
                        ['answer' => (string) $answer]
                    );
                } else {
                    EvaluationCustomAnswer::query()
                        ->where('response_id', $response->id)
                        ->where('question_id', $question->id)
                        ->delete();
                }
            }
        });

        $total = $evaluation->responses()->count();
        $wasEditing = $response->wasRecentlyCreated === false && $response->exists;

        // "Save & finish batch" closes the batch in the same action.
        if ($request->input('action') === 'finish') {
            $evaluation->refresh();
            if (($warning = $this->submissionWarning($evaluation)) !== null
                && ! $request->boolean('confirm_incomplete')) {
                return Redirect::route('evaluations.encode', [
                    'announcement' => $announcement,
                    'respondent_type' => $respondentType,
                ])->withErrors([
                    'batch' => $warning . ' Confirm that you want to submit an incomplete batch before continuing.',
                ]);
            }

            $this->submitBatch($evaluation, $request->user()->id);

            return Redirect::route('evaluations.summary', $announcement)
                ->with('status', "Batch submitted with {$total} encoded forms.");
        }

        return Redirect::route('evaluations.encode', [
            'announcement' => $announcement,
            'respondent_type' => $respondentType,
        ])
            ->with('status', $wasEditing
                ? 'Saved form updated.'
                : "Form {$total} saved. Ready for the next one.");
    }

    public function storeQuestion(Request $request, Announcement $announcement)
    {
        $this->authorizeEncoding($request, $announcement);
        $evaluation = $this->batchFor($announcement);
        abort_if($evaluation->isSubmitted(), 403, 'This evaluation batch has been submitted and can no longer be edited.');
        abort_if($evaluation->responses()->withoutGlobalScope('active_forms')->exists(), 403, 'Questions are locked after the first response is saved.');

        $data = $request->validate([
            'respondent_type' => ['required', 'in:beneficiary,implementer'],
            'question' => ['required', 'string', 'max:255'],
            'question_type' => ['required', Rule::in(array_keys(EvaluationCustomQuestion::TYPES))],
            'options' => ['nullable', 'string', 'max:2000'],
            'is_required' => ['nullable', 'boolean'],
        ]);

        $options = match ($data['question_type']) {
            'yes_no_maybe' => ['Yes', 'No', 'Maybe'],
            'multiple_choice' => array_values(array_unique(array_filter(array_map(
                'trim',
                preg_split('/\r\n|\r|\n/', $data['options'] ?? '')
            )))),
            default => null,
        };
        if ($data['question_type'] === 'multiple_choice' && count($options) < 2) {
            return Redirect::back()->withErrors([
                'options' => 'Enter at least two answer choices, one per line.',
            ])->withInput();
        }

        EvaluationCustomQuestion::create([
            'evaluation_id' => $evaluation->id,
            'respondent_type' => $data['respondent_type'],
            'question' => trim($data['question']),
            'question_type' => $data['question_type'],
            'options' => $options,
            'is_required' => $request->boolean('is_required'),
            'sort_order' => (int) $evaluation->customQuestions()
                ->where('respondent_type', $data['respondent_type'])
                ->max('sort_order') + 1,
        ]);

        return Redirect::route('evaluations.encode', [
            'announcement' => $announcement,
            'respondent_type' => $data['respondent_type'],
        ])->with('status', 'Custom question added to the form.');
    }

    public function updateQuestion(Request $request, Announcement $announcement, EvaluationCustomQuestion $question)
    {
        $this->authorizeEncoding($request, $announcement);
        $evaluation = $this->batchFor($announcement);
        abort_unless($question->evaluation_id === $evaluation->id, 404);
        abort_if($evaluation->isSubmitted(), 403, 'This evaluation batch has been submitted and can no longer be edited.');
        abort_if($evaluation->responses()->withoutGlobalScope('active_forms')->exists(), 403, 'Questions are locked after the first response is saved.');

        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'question_type' => ['required', Rule::in(array_keys(EvaluationCustomQuestion::TYPES))],
            'options' => ['nullable', 'string', 'max:2000'],
            'is_required' => ['nullable', 'boolean'],
        ]);

        $options = match ($data['question_type']) {
            'yes_no_maybe' => ['Yes', 'No', 'Maybe'],
            'multiple_choice' => array_values(array_unique(array_filter(array_map(
                'trim',
                preg_split('/\r\n|\r|\n/', $data['options'] ?? '')
            )))),
            default => null,
        };
        if ($data['question_type'] === 'multiple_choice' && count($options) < 2) {
            return Redirect::back()->withErrors([
                'options' => 'Enter at least two answer choices, one per line.',
            ])->withInput();
        }

        $question->update([
            'question' => trim($data['question']),
            'question_type' => $data['question_type'],
            'options' => $options,
            'is_required' => $request->boolean('is_required'),
        ]);

        return Redirect::route('evaluations.encode', [
            'announcement' => $announcement,
            'respondent_type' => $question->respondent_type,
        ])->with('status', 'Additional question updated.');
    }

    public function destroyQuestion(Request $request, Announcement $announcement, EvaluationCustomQuestion $question)
    {
        $this->authorizeEncoding($request, $announcement);
        $evaluation = $this->batchFor($announcement);
        abort_unless($question->evaluation_id === $evaluation->id, 404);
        abort_if($evaluation->isSubmitted() || $evaluation->responses()->withoutGlobalScope('active_forms')->exists(), 403,
            'Questions are locked after the first response is saved.');

        $respondentType = $question->respondent_type;
        $question->delete();

        return Redirect::route('evaluations.encode', [
            'announcement' => $announcement,
            'respondent_type' => $respondentType,
        ])->with('status', 'Custom question removed.');
    }

    /** Save the default rating criteria for this activity only. */
    public function updateCriteria(Request $request, Announcement $announcement)
    {
        $this->authorizeEncoding($request, $announcement);
        $evaluation = $this->batchFor($announcement);
        abort_if($evaluation->isSubmitted(), 403, 'This evaluation batch has been submitted and can no longer be edited.');
        abort_if($evaluation->responses()->withoutGlobalScope('active_forms')->exists(), 403, 'Rating questions are locked after the first response is saved.');

        $data = $request->validate([
            'respondent_type' => ['required', 'in:beneficiary,implementer'],
            'criteria' => ['required', 'array', 'min:1'],
            'criteria.*' => ['integer'],
        ], [
            'criteria.min' => 'Keep at least one default rating question, or add a custom rating question below.',
        ]);

        $criterionIds = array_values(array_unique(array_map('intval', $data['criteria'])));
        $available = EvaluationCriterion::active($data['respondent_type'])
            ->whereIn('id', $criterionIds)
            ->get()
            ->keyBy('id');

        if ($available->count() !== count($criterionIds)) {
            return Redirect::back()->withErrors(['criteria' => 'One or more selected rating questions is not available.']);
        }

        DB::transaction(function () use ($evaluation, $data, $criterionIds): void {
            $evaluation->criterionSelections()->where('respondent_type', $data['respondent_type'])->delete();
            foreach ($criterionIds as $index => $criterionId) {
                $evaluation->criterionSelections()->create([
                    'criterion_id' => $criterionId,
                    'respondent_type' => $data['respondent_type'],
                    'sort_order' => $index,
                ]);
            }
        });

        return Redirect::route('evaluations.encode', [
            'announcement' => $announcement,
            'respondent_type' => $data['respondent_type'],
        ])->with('status', 'Rating questions updated for this activity.');
    }

    /** Record the beneficiary headcount, so progress reads "12 of 38". */
    public function updateTarget(Request $request, Announcement $announcement)
    {
        $this->authorizeEncoding($request, $announcement);
        $evaluation = $this->batchFor($announcement);
        abort_if($evaluation->isSubmitted(), 403,
            'This evaluation batch has been submitted and can no longer be edited.');

        $data = $request->validate([
            'expected_beneficiaries' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'expected_beneficiaries.required' => 'Enter how many beneficiaries attended.',
        ]);

        $evaluation->update($data);

        return Redirect::back()->with('status', 'Beneficiary count updated.');
    }

    public function updatePaperCounts(Request $request, Announcement $announcement)
    {
        $this->authorizeEncoding($request, $announcement);
        $evaluation = $this->batchFor($announcement);
        abort_if($evaluation->isSubmitted(), 403);
        $data = $request->validate([
            'paper_beneficiary_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'paper_implementer_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $evaluation->update($data);
        return back()->with('status', 'Paper form counts updated.');
    }

    /**
     * Compare encoded responses with the paper forms received, when the user
     * has recorded those totals. Attendance and paper forms remain separate.
     *
     * @return array<string, array{encoded: int, expected: int, missing: int}>
     */
    private function submissionGaps(Evaluation $evaluation, ?string $additionalRespondentType = null): array
    {
        $counts = $evaluation->responses()
            ->selectRaw('respondent_type, COUNT(*) as total')
            ->groupBy('respondent_type')
            ->pluck('total', 'respondent_type');

        if ($additionalRespondentType !== null) {
            $counts->put(
                $additionalRespondentType,
                (int) $counts->get($additionalRespondentType, 0) + 1
            );
        }

        $gaps = [];
        foreach ([
            'beneficiary' => 'paper_beneficiary_count',
            'implementer' => 'paper_implementer_count',
        ] as $type => $column) {
            $expected = $evaluation->{$column};
            $encoded = (int) ($counts[$type] ?? 0);

            if ($expected !== null && $encoded < (int) $expected) {
                $gaps[$type] = [
                    'encoded' => $encoded,
                    'expected' => (int) $expected,
                    'missing' => (int) $expected - $encoded,
                ];
            }
        }

        return $gaps;
    }

    private function submissionWarning(Evaluation $evaluation, ?string $additionalRespondentType = null): ?string
    {
        $labels = [
            'beneficiary' => 'beneficiary',
            'implementer' => 'volunteer / implementer',
        ];
        $parts = [];

        foreach ($this->submissionGaps($evaluation, $additionalRespondentType) as $type => $gap) {
            $parts[] = sprintf(
                '%d of %d %s forms encoded (%d remaining)',
                $gap['encoded'],
                $gap['expected'],
                $labels[$type],
                $gap['missing']
            );
        }

        return $parts === []
            ? null
            : 'Incomplete batch: ' . implode(' and ', $parts) . '.';
    }

    private function recordHistory(Evaluation $evaluation, int $userId, string $action, ?string $reason = null, array $context = []): void
    {
        $counts = $evaluation->responses()->selectRaw('respondent_type, COUNT(*) as total')
            ->groupBy('respondent_type')->pluck('total', 'respondent_type');
        $evaluation->history()->create(($context ? ['context' => $context] : []) + [
            'user_id' => $userId, 'action' => $action, 'reason' => $reason,
            'beneficiary_count' => $counts['beneficiary'] ?? 0,
            'implementer_count' => $counts['implementer'] ?? 0,
        ]);
    }

    public function manageForms(Request $request, Announcement $announcement)
    {
        $this->authorizeEncoding($request, $announcement);
        $data = $request->validate([
            'operation' => ['required', Rule::in(['remove', 'restore', 'reorder'])],
            'respondent_type' => ['required', Rule::in(['beneficiary', 'implementer'])],
            'response_id' => ['required_unless:operation,reorder', 'nullable', 'integer'],
            'reason' => ['required_if:operation,remove', 'nullable', 'string', 'max:500', 'not_regex:/^\s*$/'],
            'confirm_remove' => ['exclude_unless:operation,remove', 'required', 'accepted'],
            'order' => ['required_if:operation,reorder', 'array'],
            'order.*' => ['integer', 'distinct'],
        ]);
        $evaluation = $announcement->evaluation()->firstOrFail();
        $removedId = null;
        DB::transaction(function () use ($request, $data, $evaluation, &$removedId): void {
            $evaluation = Evaluation::whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            abort_if($evaluation->isSubmitted() || $evaluation->isCompleted(), 403, 'This evaluation is locked.');
            $query = $evaluation->responses()->where('respondent_type', $data['respondent_type']);
            $ids = (clone $query)->orderBy('form_number')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
            if ($data['operation'] === 'reorder') {
                $ordered = array_map('intval', $data['order']);
                $expected = $ids; $actual = $ordered; sort($expected); sort($actual);
                abort_unless($expected === $actual, 409, 'The saved forms changed. Refresh before reordering.');
                $ids = $ordered;
            } else {
                $response = $evaluation->responses()->withoutGlobalScope('active_forms')
                    ->where('respondent_type', $data['respondent_type'])->findOrFail($data['response_id']);
                if ($data['operation'] === 'remove') {
                    abort_if($response->removed_at !== null, 409, 'This form has already been removed.');
                    $removedId = $response->id;
                    $response->forceFill(['removed_at' => now(), 'removed_by' => $request->user()->id,
                        'removal_reason' => trim($data['reason']), 'removed_form_number' => $response->form_number,
                        'form_number' => null])->save();
                    $ids = array_values(array_diff($ids, [$response->id]));
                } else {
                    abort_if($response->removed_at === null, 409, 'This form is already active.');
                    $response->forceFill(['removed_at' => null, 'removed_by' => null, 'removal_reason' => null, 'form_number' => null])->save();
                    $ids[] = (int) $response->id;
                }
            }
            // Null the positions first to avoid the per-group unique constraint.
            (clone $query)->update(['form_number' => null]);
            foreach ($ids as $position => $id) {
                (clone $query)->whereKey($id)->update(['form_number' => $position + 1]);
            }
            $this->recordHistory($evaluation, $request->user()->id, match ($data['operation']) {
                'remove' => 'form_removed', 'restore' => 'form_restored', default => 'forms_reordered',
            }, $data['reason'] ?? null, ['respondent_type' => $data['respondent_type'],
                'response_id' => $data['response_id'] ?? null, 'active_response_order' => $ids]);
        });
        $redirect = redirect()->route('evaluations.encode', ['announcement' => $announcement, 'respondent_type' => $data['respondent_type']])
            ->with('status', match ($data['operation']) {
                'remove' => 'Form removed. You can undo this or restore it from Removed forms.',
                'restore' => 'Form restored at the end of the saved forms.', default => 'Form order saved.',
            });
        return $removedId ? $redirect->with('removed_form_id', $removedId) : $redirect;
    }

    private function submitBatch(Evaluation $evaluation, int $userId): void
    {
        DB::transaction(function () use ($evaluation, $userId) {
            $evaluation = Evaluation::whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            abort_if($evaluation->isSubmitted(), 403, 'This batch is already submitted.');
            $this->recordHistory($evaluation, $userId, $evaluation->correction_in_progress ? 'resubmitted' : 'submitted');
            $evaluation->update(['submitted_at' => now(), 'submitted_by' => $userId, 'correction_in_progress' => false]);
        });
    }

    public function reopen(Request $request, Announcement $announcement)
    {
        $evaluation = $announcement->evaluation()->firstOrFail();
        $this->authorizeCorrection($request, $announcement, $evaluation);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500', 'not_regex:/^\\s*$/']]);
        DB::transaction(function () use ($evaluation, $request, $data) {
            $evaluation = Evaluation::whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            abort_unless($evaluation->isSubmitted(), 403, 'This batch is not submitted.');
            abort_if($evaluation->isCompleted(), 403, 'Completed evaluations cannot be reopened.');
            abort_if($evaluation->pendingReopenRequest(), 409, 'A reopen request is already awaiting a CELP decision.');
            $this->recordHistory($evaluation, $request->user()->id, 'reopen_requested', trim($data['reason']));
        });
        $this->notifyReopenReview($announcement, $evaluation, $request, 'Evaluation reopen requested', trim($data['reason']));
        return redirect()->route('evaluations.summary', $announcement)->with('status', 'Reopen request sent to CELP. The submitted evaluation stays locked until approved.');
    }

    public function decideReopen(Request $request, Announcement $announcement)
    {
        abort_unless(in_array($request->user()->role, self::REOPEN_REVIEW_ROLES, true), 403);
        $data = $request->validate([
            'request_id' => ['required', 'integer'],
            'decision' => ['required', Rule::in(['approve', 'decline'])],
            'reason' => ['required', 'string', 'max:500', 'not_regex:/^\s*$/'],
        ]);
        $evaluation = $announcement->evaluation()->firstOrFail();
        DB::transaction(function () use ($request, $evaluation, $data): void {
            $evaluation = Evaluation::whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            $pending = $evaluation->pendingReopenRequest();
            abort_unless($pending && (int) $pending->id === (int) $data['request_id'], 409, 'This request is no longer pending. Refresh before continuing.');
            $this->recordHistory($evaluation, $request->user()->id,
                $data['decision'] === 'approve' ? 'reopen_approved' : 'reopen_declined', trim($data['reason']));
            if ($data['decision'] === 'approve') {
                $evaluation->update(['submitted_at' => null, 'correction_in_progress' => true]);
            }
        });
        $approved = $data['decision'] === 'approve';
        $this->notifyReopenReview($announcement, $evaluation, $request,
            $approved ? 'Evaluation reopen approved' : 'Evaluation reopen declined', trim($data['reason']));
        return redirect()->route('evaluations.summary', $announcement)->with('status',
            $approved ? 'Reopen approved. The initiator may correct and resubmit the evaluation.' : 'Reopen declined. The evaluation remains submitted and locked.');
    }

    private function notifyReopenReview(Announcement $announcement, Evaluation $evaluation, Request $request, string $title, string $reason): void
    {
        $announcement->load(['creator', 'project']);
        if (! $announcement->project) {
            return;
        }
        $evaluation->load('submitter');
        $recipients = \App\Models\User::whereIn('role', self::REOPEN_REVIEW_ROLES)->get()
            ->concat(collect([$announcement->creator, $evaluation->submitter])->filter())->unique('id')
            ->reject(fn ($user) => (int) $user->id === (int) $request->user()->id);
        $notification = new ProjectStatusChanged($announcement->project, $title,
            $title.' for "'.$announcement->title.'" by '.$request->user()->name.'. Reason: '.$reason,
            route('evaluations.summary', $announcement), $request->user(), 'evaluation_updates');
        foreach ($recipients as $recipient) {
            foreach (['database', 'mail'] as $channel) {
                try {
                    Notification::sendNow($recipient, $notification, [$channel]);
                } catch (\Throwable $error) {
                    report($error);
                }
            }
        }
    }

    public function reopenCompleted(Request $request, Announcement $announcement)
    {
        abort_unless($request->user()->role === 'celp_head', 403, 'Only CELP Head can reopen a completed evaluation.');
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500', 'not_regex:/^\s*$/'],
            'confirm_reopen' => ['required', 'accepted'],
        ]);
        $evaluation = $announcement->evaluation()->firstOrFail();
        DB::transaction(function () use ($evaluation, $request, $data): void {
            $evaluation = Evaluation::whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            abort_unless($evaluation->isCompleted() && $evaluation->isSubmitted(), 409, 'Only a completed evaluation can be reopened here. Refresh to see its current status.');
            $this->recordHistory($evaluation, $request->user()->id, 'reopened_by_celp_head', trim($data['reason']));
            $evaluation->update([
                'submitted_at' => null, 'completed_at' => null, 'completed_by' => null,
                'correction_in_progress' => true,
            ]);
        });
        $this->notifyReopenReview($announcement, $evaluation, $request, 'Completed evaluation reopened by CELP Head', trim($data['reason']));
        return redirect()->route('evaluations.summary', $announcement)
            ->with('status', 'Evaluation reopened for revision. The initiator must correct and resubmit it for review. Previous acceptance remains in the history.');
    }

    public function returnForCorrection(Request $request, Announcement $announcement)
    {
        $evaluation = $announcement->evaluation()->firstOrFail();
        $this->authorizeReturnForCorrection($request, $announcement, $evaluation);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500', 'not_regex:/^\s*$/'],
        ]);
        $reason = trim($data['reason']);

        DB::transaction(function () use ($evaluation, $request, $reason): void {
            $evaluation = Evaluation::whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            abort_unless($evaluation->isSubmitted(), 403, 'This batch is not submitted.');
            abort_if($evaluation->isCompleted(), 403, 'Completed evaluations cannot be returned for correction.');
            $this->recordHistory($evaluation, $request->user()->id, 'returned_for_correction', $reason);
            // Keep the submitted responses and original submitter so the
            // initiator can correct the batch and resubmit it.
            $evaluation->update(['submitted_at' => null, 'correction_in_progress' => true]);
        });

        $announcement->load(['creator', 'project']);
        $evaluation->load('submitter');
        $recipients = collect([$announcement->creator, $evaluation->submitter])
            ->filter()
            ->unique('id')
            ->reject(fn ($recipient) => (int) $recipient->id === (int) $request->user()->id);

        if ($announcement->project && $recipients->isNotEmpty()) {
            $notification = new ProjectStatusChanged(
                $announcement->project,
                'Evaluation returned for correction',
                'The evaluation for "'.$announcement->title.'" was returned for correction. Reviewer message: '.$reason,
                route('evaluations.summary', $announcement),
                $request->user(),
                'evaluation_updates'
            );

            foreach ($recipients as $recipient) {
                foreach (['database', 'mail'] as $channel) {
                    try {
                        Notification::sendNow($recipient, $notification, [$channel]);
                    } catch (\Throwable $error) {
                        report($error);
                    }
                }
            }
        }

        return redirect()->route('evaluations.summary', $announcement)
            ->with('status', 'Evaluation returned to the initiator for correction.');
    }

    public function complete(Request $request, Announcement $announcement)
    {
        abort_unless(in_array($request->user()->role, self::OVERSIGHT_ROLES, true), 403);
        $evaluation = $announcement->evaluation()->firstOrFail();
        DB::transaction(function () use ($evaluation, $request): void {
            $evaluation = Evaluation::whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            abort_unless($evaluation->isSubmitted() && ! $evaluation->correction_in_progress, 409, 'Only a submitted evaluation awaiting review can be completed.');
            abort_if($evaluation->isCompleted(), 409, 'This evaluation has already been completed.');
            abort_if($evaluation->pendingReopenRequest(), 409, 'Approve or decline the pending reopen request before marking completed.');
            $this->recordHistory($evaluation, $request->user()->id, 'completed', 'Reviewed and accepted.');
            $evaluation->update(['completed_at' => now(), 'completed_by' => $request->user()->id]);
        });

        $announcement->load(['creator', 'project']);
        $evaluation->load('submitter');
        if ($announcement->project) {
            $notification = new ProjectStatusChanged(
                $announcement->project, 'Evaluation completed',
                'The evaluation for "'.$announcement->title.'" was reviewed and accepted by '.$request->user()->name.'.',
                route('evaluations.summary', $announcement), $request->user(), 'evaluation_updates'
            );
            foreach (collect([$announcement->creator, $evaluation->submitter])->filter()->unique('id') as $recipient) {
                foreach (['database', 'mail'] as $channel) {
                    try {
                        Notification::sendNow($recipient, $notification, [$channel]);
                    } catch (\Throwable $error) {
                        report($error);
                    }
                }
            }
        }
        return redirect()->route('evaluations.summary', $announcement)->with('status', 'Evaluation reviewed and marked completed.');
    }

    /** Close the batch without encoding a further form. */
    public function finish(Request $request, Announcement $announcement)
    {
        $this->authorizeEncoding($request, $announcement);

        $evaluation = $this->batchFor($announcement);

        abort_if($evaluation->isSubmitted(), 403, 'This batch is already submitted.');

        if ($evaluation->responses()->count() === 0) {
            return Redirect::back()->withErrors([
                'batch' => 'Encode at least one form before submitting the batch.',
            ]);
        }

        if (($warning = $this->submissionWarning($evaluation)) !== null
            && ! $request->boolean('confirm_incomplete')) {
            return Redirect::back()->withErrors([
                'batch' => $warning . ' Confirm that you want to submit an incomplete batch before continuing.',
            ]);
        }

        $this->submitBatch($evaluation, $request->user()->id);

        return Redirect::route('evaluations.summary', $announcement)
            ->with('status', 'Evaluation batch submitted.');
    }

    public function summary(Request $request, Announcement $announcement)
    {
        $this->authorizeViewing($request, $announcement);

        $evaluation = $announcement->evaluation;

        abort_if($evaluation === null, 404, 'No evaluation has been started for this activity.');

        $responses = $evaluation->responses()
            ->with([
                'customAnswers.question',
                'encoder:id,name',
                'evidence' => fn ($query) => $query->select([
                    'id', 'evaluation_response_id', 'original_name', 'file_mime', 'file_size', 'uploaded_by', 'created_at',
                ]),
            ])
            ->orderBy('created_at')
            ->get();
        $responsesByType = $responses->groupBy('respondent_type');
        $averages = [
            'beneficiary' => $evaluation->averagesByCriterion('beneficiary'),
            'implementer' => $evaluation->averagesByCriterion('implementer'),
        ];
        $overallByType = [
            'beneficiary' => $evaluation->overallAverage('beneficiary'),
            'implementer' => $evaluation->overallAverage('implementer'),
        ];

        $criteria = collect(['beneficiary', 'implementer'])
            ->flatMap(fn (string $type) => $evaluation->criteriaFor($type))
            ->merge(EvaluationCriterion::query()
                ->whereIn('id', array_merge(
                    array_keys($averages['beneficiary']),
                    array_keys($averages['implementer'])
                ))
                ->get())
            ->unique('id')
            ->sortBy(fn ($criterion) => $criterion->respondent_type.'|'.str_pad((string) $criterion->sort_order, 4, '0', STR_PAD_LEFT))
            ->values();
        $customQuestions = $evaluation->customQuestions()
            ->with(['answers.response'])
            ->orderBy('respondent_type')
            ->orderBy('sort_order')
            ->get();

        $history = $evaluation->history()->with('user')->orderByDesc('id')->get();

        return view('evaluations.summary', [
            'announcement' => $announcement->load('creator'),
            'evaluation' => $evaluation,
            'criteria' => $criteria,
            'averages' => $averages,
            'overallByType' => $overallByType,
            'responsesByType' => $responsesByType,
            'responses' => $responses,
            'customQuestions' => $customQuestions,
            'responseCount' => $responses->count(),
            'evidenceCount' => $responses->filter(fn ($response) => $response->evidence !== null)->count(),
            'countsBySource' => $evaluation->countsBySource(),
            'sourceCounts' => $responses->pluck('heard_about_sources')->filter()
                ->flatten()->countBy()->all(),
            'heardAboutLabels' => EvaluationResponse::heardAboutLabels(),
            'suggestions' => $responses->pluck('suggestions')->filter()->values(),
            'observations' => $responses->pluck('observations')->filter()->values(),
            'volunteerInterestCounts' => $responses->groupBy('respondent_type')
                ->map(fn ($group) => $group->pluck('volunteer_interest')->filter()->countBy()->all())
                ->all(),
            'canEncode' => $this->canManageEvaluation($request->user(), $announcement, $evaluation),
            'canReturnForCorrection' => $this->canReturnForCorrection($request->user(), $evaluation),
            'submissionWarning' => $this->submissionWarning($evaluation),
            'history' => $history,
            'latestCorrectionRequest' => in_array($history->first()?->action, ['returned_for_correction', 'reopen_approved', 'reopened_by_celp_head'], true)
                ? $history->first()
                : null,
        ]);
    }

    /** Stream a proof file only to the activity owner or authorized oversight staff. */
    public function evidence(Request $request, EvaluationResponse $response)
    {
        $evaluation = $response->evaluation()->with('announcement')->firstOrFail();
        $this->authorizeViewing($request, $evaluation->announcement);

        $evidence = $response->evidence()->firstOrFail();
        $bytes = $evidence->file_data;
        abort_unless(is_string($bytes) && $bytes !== '', 404, 'Evidence file is unavailable.');

        $disposition = $request->boolean('download')
            ? HeaderUtils::DISPOSITION_ATTACHMENT
            : HeaderUtils::DISPOSITION_INLINE;
        $safeName = preg_replace(
            '/[\r\n\0]/',
            '',
            basename(str_replace('\\', '/', (string) $evidence->original_name))
        ) ?: 'evaluation-proof';

        return response($bytes, 200, [
            'Content-Type' => $evidence->file_mime,
            'Content-Length' => (string) strlen($bytes),
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $safeName),
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
