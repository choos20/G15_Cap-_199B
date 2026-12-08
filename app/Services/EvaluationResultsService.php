<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\EvaluationResponse;
use App\Models\User;
use App\Support\AcademicPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Read-only analytics for the existing activity evaluation records.
 *
 * This service sits beside the formal report controllers. It centralizes the
 * scope and filter rules so the dashboard, table, and future exports cannot
 * accidentally calculate from different activity populations.
 */
class EvaluationResultsService
{
    public const AUTHORIZED_ROLES = [
        'celp_secretary',
        'coordinator',
        'celp_head',
        'csa_director',
    ];

    private const INITIATOR_ROLES = ['student_org', 'college_department'];

    private const SORT_LABELS = [
        'date' => 'Activity date',
        'title' => 'Activity title',
        'organization' => 'Organizing office / organization',
        'responses' => 'Response count',
        'response_rate' => 'Response rate',
        'average' => 'Average rating',
        'status' => 'Evaluation status',
    ];

    private ?bool $correctionColumnAvailable = null;

    public function authorize(?User $user): void
    {
        abort_unless(
            $user && in_array($user->role, self::AUTHORIZED_ROLES, true),
            403,
            'You are not authorized to view activity evaluation results.'
        );
    }

    /** Normalize and validate only filters backed by active relationships. */
    public function filters(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'ay' => ['nullable', 'string', 'regex:/^(?:all|\d{4}-\d{4})$/'],
            'term' => ['nullable', Rule::in(array_keys(AcademicPeriod::TERMS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'college' => ['nullable', 'string', 'max:150'],
            'initiator' => ['nullable', 'integer'],
            'category' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Evaluation::STATUS_LABELS))],
            'respondent_type' => ['nullable', Rule::in(['beneficiary', 'implementer'])],
            'average_rating_min' => ['nullable', 'numeric', 'between:1,5'],
            'average_rating_max' => ['nullable', 'numeric', 'between:1,5'],
            'response_rate_min' => ['nullable', 'numeric', 'between:0,100'],
            'response_rate_max' => ['nullable', 'numeric', 'between:0,100'],
            // Keep accepting the previous query names so bookmarked exports do
            // not fail after the filter semantics become average-based.
            'rating_min' => ['nullable', 'numeric', 'between:1,5'],
            'rating_max' => ['nullable', 'numeric', 'between:1,5'],
            'sort' => ['nullable', Rule::in(array_keys(self::SORT_LABELS))],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'columns' => ['nullable', 'string', 'max:2000'],
        ]);

        $ay = $validated['ay'] ?? 'all';
        $term = $validated['term'] ?? null;

        if ($ay !== 'all') {
            preg_match('/^(\d{4})-(\d{4})$/', $ay, $parts);
            abort_unless(
                isset($parts[1], $parts[2]) && (int) $parts[2] === (int) $parts[1] + 1,
                422,
                'The selected academic year is invalid.'
            );
        } else {
            $term = null;
        }

        $averageRatingMin = $validated['average_rating_min'] ?? $validated['rating_min'] ?? null;
        $averageRatingMax = $validated['average_rating_max'] ?? $validated['rating_max'] ?? null;
        $responseRateMin = $validated['response_rate_min'] ?? null;
        $responseRateMax = $validated['response_rate_max'] ?? null;
        $respondentType = $validated['respondent_type'] ?? null;

        if ($averageRatingMin !== null && $averageRatingMax !== null && (float) $averageRatingMax < (float) $averageRatingMin) {
            abort(422, 'The maximum average rating must be at least the minimum average rating.');
        }

        if ($responseRateMin !== null && $responseRateMax !== null && (float) $responseRateMax < (float) $responseRateMin) {
            abort(422, 'The maximum response rate must be at least the minimum response rate.');
        }

        if ($respondentType === 'implementer' && ($responseRateMin !== null || $responseRateMax !== null)) {
            abort(422, 'Response-rate filters require a beneficiary or all-respondent scope because eligible implementer counts are not stored.');
        }

        if (! empty($validated['initiator'])) {
            abort_unless(
                User::query()
                    ->whereKey($validated['initiator'])
                    ->whereIn('role', self::INITIATOR_ROLES)
                    ->exists(),
                404
            );
        }

        $range = $ay === 'all' ? null : AcademicPeriod::range($ay, $term);
        abort_unless($ay === 'all' || $range, 422, 'The selected academic period is invalid.');

        return [
            'q' => trim((string) ($validated['q'] ?? '')),
            'ay' => $ay,
            'term' => $term,
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
            'college' => $validated['college'] ?? null,
            'initiator' => $validated['initiator'] ?? null,
            'category' => $validated['category'] ?? null,
            'status' => $validated['status'] ?? null,
            'respondent_type' => $validated['respondent_type'] ?? null,
            'average_rating_min' => $averageRatingMin !== null ? (float) $averageRatingMin : null,
            'average_rating_max' => $averageRatingMax !== null ? (float) $averageRatingMax : null,
            'response_rate_min' => $responseRateMin !== null ? (float) $responseRateMin : null,
            'response_rate_max' => $responseRateMax !== null ? (float) $responseRateMax : null,
            'sort' => $validated['sort'] ?? 'date',
            'direction' => $validated['direction'] ?? 'desc',
            'columns' => $validated['columns'] ?? null,
            'start' => $range[0] ?? null,
            'end' => $range[1] ?? null,
        ];
    }

    /**
     * Completed approved activities remain visible even when no evaluation
     * row exists yet, so monitoring can show them as "Not started".
     */
    public function activityQuery(array $filters): Builder
    {
        $query = $this->completedActivityQuery();

        if ($filters['start'] && $filters['end']) {
            $query->whereBetween('announcements.event_date', [$filters['start'], $filters['end']]);
        }

        $query
            ->when($filters['from'], fn (Builder $builder, string $from) => $builder->whereDate('announcements.event_date', '>=', $from))
            ->when($filters['to'], fn (Builder $builder, string $to) => $builder->whereDate('announcements.event_date', '<=', $to))
            ->when($filters['initiator'], fn (Builder $builder, int|string $initiator) => $builder->where('announcements.created_by', $initiator))
            ->when($filters['category'], fn (Builder $builder, string $category) => $builder->where('announcements.category', $category))
            ->when($filters['college'], function (Builder $builder, string $college): void {
                $builder->whereHas('creator', function (Builder $creator) use ($college): void {
                    $creator->where(function (Builder $match) use ($college): void {
                        $match->where('org_college', $college)
                            ->orWhere('affiliation', $college);
                    });
                });
            });

        if ($filters['q'] !== '') {
            $needle = '%'.mb_strtolower($filters['q']).'%';
            $query->where(function (Builder $match) use ($needle): void {
                $match->whereRaw('LOWER(announcements.title) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(COALESCE(announcements.event_location, '')) LIKE ?", [$needle])
                    ->orWhereHas('creator', function (Builder $creator) use ($needle): void {
                        $creator->whereRaw("LOWER(COALESCE(organization_name, '')) LIKE ?", [$needle])
                            ->orWhereRaw('LOWER(name) LIKE ?', [$needle]);
                    });
            });
        }

        if ($filters['respondent_type']) {
            $query->whereHas(
                'evaluation.responses',
                fn (Builder $responses) => $responses->where('respondent_type', $filters['respondent_type'])
            );
        }

        $this->applyAverageRatingFilter($query, $filters);
        $this->applyResponseRateFilter($query, $filters);
        $this->applyStatusFilter($query, $filters['status']);

        return $query;
    }

    public function paginate(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->activityQuery($filters)
            ->with(['creator', 'project'])
            ->with([
                'evaluation' => fn ($evaluation) => $evaluation->withCount([
                    'responses',
                    'responses as beneficiary_responses_count' => fn ($responses) => $responses->where('respondent_type', 'beneficiary'),
                    'responses as implementer_responses_count' => fn ($responses) => $responses->where('respondent_type', 'implementer'),
                ]),
            ]);
        $this->applyOrdering($query, $filters);
        $activities = $query->paginate($perPage)->withQueryString();

        $this->decorateRows($activities->getCollection(), $filters['respondent_type']);

        return $activities;
    }

    /** Return every filtered activity for an authorized export. */
    public function allRows(array $filters): Collection
    {
        $query = $this->activityQuery($filters)
            ->with(['creator', 'project'])
            ->with([
                'evaluation' => fn ($evaluation) => $evaluation->withCount([
                    'responses',
                    'responses as beneficiary_responses_count' => fn ($responses) => $responses->where('respondent_type', 'beneficiary'),
                    'responses as implementer_responses_count' => fn ($responses) => $responses->where('respondent_type', 'implementer'),
                ]),
            ]);
        $this->applyOrdering($query, $filters);
        $activities = $query->get();

        $this->decorateRows($activities, $filters['respondent_type']);

        return $activities;
    }

    /** Activities that can be selected for a comparison from the current scope. */
    public function comparisonCandidates(array $filters): Collection
    {
        $query = $this->activityQuery($filters)
            ->whereHas('evaluation.responses')
            ->with(['creator', 'evaluation']);
        $this->applyOrdering($query, $filters);

        return $query->limit(50)->get();
    }

    /**
     * Compare two to four activities while keeping incompatible instruments
     * visible but disabling misleading criterion-level comparisons.
     */
    public function compare(array $filters, array $selectedIds): array
    {
        $ids = collect($selectedIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();
        abort_unless($ids->count() >= 2 && $ids->count() <= 4, 422, 'Select between two and four activities to compare.');

        $activities = $this->activityQuery($filters)
            ->whereHas('evaluation.responses')
            ->whereIn('announcements.id', $ids)
            ->with([
                'creator',
                'project',
                'evaluation.responses.ratings.criterion',
                'evaluation.customQuestions',
            ])
            ->orderByDesc('announcements.event_date')
            ->orderByDesc('announcements.id')
            ->get();

        abort_unless($activities->count() === $ids->count(), 422, 'One or more selected activities are outside your authorized evaluation scope.');

        $respondentType = $filters['respondent_type'];
        $activityData = $activities->map(function (Announcement $activity) use ($respondentType): array {
            $evaluation = $activity->evaluation;
            $responses = $evaluation?->responses ?? collect();
            $selectedResponses = $respondentType
                ? $responses->where('respondent_type', $respondentType)
                : $responses;
            $selectedRatings = $selectedResponses->flatMap(fn ($response) => $response->ratings);
            $criterionValues = collect();
            foreach ($selectedResponses as $response) {
                foreach ($response->ratings as $rating) {
                    $criterion = $rating->criterion;
                    if (! $criterion) {
                        continue;
                    }
                    $key = $response->respondent_type.'|'.$criterion->short_label;
                    $entry = $criterionValues->get($key, [
                        'key' => $key,
                        'label' => $criterion->short_label,
                        'respondent_type' => $response->respondent_type,
                        'scores' => [],
                    ]);
                    $entry['scores'][] = (int) $rating->score;
                    $criterionValues->put($key, $entry);
                }
            }
            $criterionValues = $criterionValues->map(function (array $entry): array {
                $entry['average'] = $entry['scores'] === [] ? null : round((float) collect($entry['scores'])->avg(), 2);
                $entry['count'] = count($entry['scores']);
                unset($entry['scores']);

                return $entry;
            });

            $allCriteria = collect();
            foreach ($responses as $response) {
                foreach ($response->ratings as $rating) {
                    if (! $rating->criterion) {
                        continue;
                    }
                    $allCriteria->put($response->respondent_type.'|'.$rating->criterion->short_label, [
                        'key' => $response->respondent_type.'|'.$rating->criterion->short_label,
                        'label' => $rating->criterion->short_label,
                        'respondent_type' => $response->respondent_type,
                        'scale' => '1-5',
                    ]);
                }
            }
            $customSignature = ($evaluation?->customQuestions ?? collect())
                ->map(fn ($question) => [
                    'respondent_type' => $question->respondent_type,
                    'question' => $question->question,
                    'question_type' => $question->question_type,
                    'options' => $question->options ?? [],
                ])
                ->sortBy(fn (array $question) => json_encode($question))
                ->values()
                ->all();
            $status = $this->statusOf($evaluation);
            $eligible = $respondentType === 'implementer' ? null : $evaluation?->expected_beneficiaries;
            $responseCount = $selectedResponses->count();
            $responseRate = $eligible !== null && (int) $eligible > 0
                ? round(($responseCount / (int) $eligible) * 100, 1)
                : null;

            return [
                'id' => (int) $activity->id,
                'title' => $activity->title,
                'organization' => $activity->creator?->organization_name ?: $activity->creator?->name ?: 'Unknown',
                'date' => $activity->event_date,
                'responses' => $responseCount,
                'eligible' => $eligible,
                'response_rate' => $responseRate,
                'average' => $selectedRatings->isEmpty() ? null : round((float) $selectedRatings->avg('score'), 2),
                'status' => $status,
                'status_label' => Evaluation::STATUS_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status)),
                'criteria' => $criterionValues,
                'criteria_signature' => $allCriteria->sortKeys()->values()->all(),
                'custom_signature' => $customSignature,
            ];
        })->values();

        $criteriaSignatures = $activityData
            ->map(fn (array $activity) => json_encode($activity['criteria_signature']))
            ->unique()
            ->values();
        $customSignatures = $activityData
            ->map(fn (array $activity) => json_encode($activity['custom_signature']))
            ->unique()
            ->values();
        $criteriaCompatible = $criteriaSignatures->count() <= 1;
        $customQuestionsCompatible = $customSignatures->count() <= 1;
        $criteria = collect();

        if ($criteriaCompatible) {
            $keys = $activityData->first()['criteria']->keys();
            foreach ($keys as $key) {
                $first = $activityData->first()['criteria']->get($key);
                $criteria->push([
                    'key' => $key,
                    'label' => $first['label'],
                    'respondent_type' => $first['respondent_type'],
                    'values' => $activityData->map(fn (array $activity) => $activity['criteria']->get($key)['average'] ?? null)->all(),
                ]);
            }
        }

        $notices = [];
        if (! $criteriaCompatible) {
            $notices[] = 'Criterion-level comparison is unavailable because the selected activities use different stored evaluation criteria or instruments.';
        }
        if (! $customQuestionsCompatible) {
            $notices[] = 'Additional question results are not compared because the selected activities use different custom questions.';
        }
        if ($respondentType === 'implementer') {
            $notices[] = 'Implementer response rates are shown as N/A because the current data model does not store an eligible implementer population.';
        }

        return [
            'activities' => $activityData,
            'criteria' => $criteria,
            'criteriaCompatible' => $criteriaCompatible,
            'customQuestionsCompatible' => $customQuestionsCompatible,
            'notices' => $notices,
            'respondentType' => $respondentType,
        ];
    }

    public function dashboard(array $filters): array
    {
        $activityQuery = $this->activityQuery($filters);
        $activityIds = (clone $activityQuery)
            ->reorder()
            ->pluck('announcements.id')
            ->map(fn ($id) => (int) $id)
            ->values();

        $totalActivities = $activityIds->count();
        if ($totalActivities === 0) {
            return $this->emptyDashboard();
        }

        $evaluations = $this->evaluationRows($activityIds);
        $statusCounts = $this->statusCounts($activityIds, $evaluations);
        $evaluationIds = $evaluations->pluck('id');
        $respondentScope = $filters['respondent_type'];
        $allResponseCounts = $this->responseCounts($evaluationIds, null);
        $responseCounts = $this->responseCounts($evaluationIds, $respondentScope);
        $allRatingQuery = $this->ratingQuery($evaluationIds, null);
        $ratingQuery = $this->ratingQuery($evaluationIds, $respondentScope);
        $overallAverage = $ratingQuery->avg('ratings.score');
        $beneficiaryAverage = $respondentScope === 'implementer'
            ? null
            : (clone $allRatingQuery)->where('responses.respondent_type', 'beneficiary')->avg('ratings.score');
        $implementerAverage = $respondentScope === 'beneficiary'
            ? null
            : (clone $allRatingQuery)->where('responses.respondent_type', 'implementer')->avg('ratings.score');
        $beneficiaryResponses = $respondentScope === 'implementer'
            ? null
            : (int) ($allResponseCounts['beneficiary'] ?? 0);
        $implementerResponses = $respondentScope === 'beneficiary'
            ? null
            : (int) ($allResponseCounts['implementer'] ?? 0);
        $eligibleRespondents = $respondentScope === 'implementer'
            ? null
            : $evaluations
                ->filter(fn (Evaluation $evaluation) => $evaluation->expected_beneficiaries !== null)
                ->sum(fn (Evaluation $evaluation) => (int) $evaluation->expected_beneficiaries);
        $responseRateNumerator = $beneficiaryResponses ?? 0;

        $activityDates = Announcement::query()
            ->whereIn('id', $activityIds)
            ->pluck('event_date', 'id');
        $responseCountsByEvaluation = $evaluations->mapWithKeys(function (Evaluation $evaluation) use ($filters): array {
            $count = $filters['respondent_type'] === null
                ? (int) ($evaluation->responses_count ?? 0)
                : (int) ($evaluation->{$filters['respondent_type'].'_responses_count'} ?? 0);

            return [(int) $evaluation->announcement_id => $count];
        });

        return [
            'totalActivities' => $totalActivities,
            'evaluatedActivities' => $statusCounts['encoding'] + $statusCounts['correction'] + $statusCounts['submitted'],
            'responseCount' => array_sum($responseCounts),
            'beneficiaryResponseCount' => $beneficiaryResponses,
            'implementerResponseCount' => $implementerResponses,
            'overallAverage' => $overallAverage === null ? null : round((float) $overallAverage, 2),
            'beneficiaryAverage' => $beneficiaryAverage === null ? null : round((float) $beneficiaryAverage, 2),
            'implementerAverage' => $implementerAverage === null ? null : round((float) $implementerAverage, 2),
            'eligibleRespondents' => $eligibleRespondents !== null && $eligibleRespondents > 0 ? $eligibleRespondents : null,
            'responseRate' => $eligibleRespondents !== null && $eligibleRespondents > 0
                ? round(($responseRateNumerator / $eligibleRespondents) * 100, 1)
                : null,
            'responseRateLabel' => 'Beneficiary response rate',
            'completedEvaluations' => $statusCounts['submitted'],
            'pendingEvaluations' => $totalActivities - $statusCounts['submitted'],
            'statusCounts' => $statusCounts,
            'criterionAverages' => $this->criterionAverages($evaluations->pluck('id'), $filters['respondent_type']),
            'ratingDistribution' => $this->ratingDistribution($ratingQuery),
            'monthlyTrend' => $this->monthlyTrend($activityDates, $responseCountsByEvaluation),
            'organizationAverages' => $this->organizationAverages($activityIds, $filters['respondent_type']),
            'topActivities' => $this->topActivities($activityIds, $filters['respondent_type']),
        ];
    }

    /**
     * Build the read-only detail payload for one activity. Response-level
     * rows intentionally contain no user id, name, or encoder information.
     */
    public function detail(Announcement $announcement, ?string $respondentType = null): array
    {
        $activity = $this->completedActivityQuery()
            ->with(['creator', 'project'])
            ->whereKey($announcement->getKey())
            ->firstOrFail();

        $evaluation = $activity->evaluation()->first();
        abort_if($evaluation === null, 404, 'No evaluation has been started for this activity.');

        $responses = $evaluation->responses()
            ->with([
                'ratings.criterion',
                'encoder:id,name',
                'evidence' => fn ($query) => $query->select([
                    'id', 'evaluation_response_id', 'original_name', 'file_mime', 'file_size', 'uploaded_by', 'created_at',
                ])->with('uploader:id,name'),
            ])
            ->when($respondentType, fn ($query) => $query->where('respondent_type', $respondentType))
            ->orderBy('id')
            ->get();
        $ratings = $responses->flatMap(fn ($response) => $response->ratings);
        $criterionIds = $ratings->pluck('criterion_id')->filter()->unique()->values();
        $configuredCriteria = collect(['beneficiary', 'implementer'])
            ->filter(fn (string $type) => $respondentType === null || $respondentType === $type)
            ->flatMap(fn (string $type) => $evaluation->criteriaFor($type));
        $criteria = $configuredCriteria
            ->merge(EvaluationCriterion::query()
                ->whereIn('id', $criterionIds)
                ->when($respondentType, fn (Builder $query) => $query->where('respondent_type', $respondentType))
                ->get())
            ->unique('id')
            ->sortBy(fn (EvaluationCriterion $criterion) => $criterion->respondent_type.'|'.str_pad((string) $criterion->sort_order, 4, '0', STR_PAD_LEFT))
            ->values();
        $ratingsByCriterion = $ratings->groupBy('criterion_id');

        $criterionResults = $criteria->map(function (EvaluationCriterion $criterion) use ($ratingsByCriterion): array {
            $criterionRatings = $ratingsByCriterion->get($criterion->id, collect());

            return [
                'label' => $criterion->short_label,
                'respondent_type' => $criterion->respondent_type,
                'average' => $criterionRatings->isEmpty() ? null : round((float) $criterionRatings->avg('score'), 2),
                'count' => $criterionRatings->count(),
                'legacy' => ! $criterion->is_active,
            ];
        })->values();

        $overallByType = [];
        $distribution = [
            'beneficiary' => array_fill_keys([1, 2, 3, 4, 5], 0),
            'implementer' => array_fill_keys([1, 2, 3, 4, 5], 0),
            'overall' => array_fill_keys([1, 2, 3, 4, 5], 0),
        ];
        foreach (['beneficiary', 'implementer'] as $type) {
            $typeRatings = $responses
                ->where('respondent_type', $type)
                ->flatMap(fn ($response) => $response->ratings);
            $overallByType[$type] = $typeRatings->isEmpty()
                ? null
                : round((float) $typeRatings->avg('score'), 2);
        }
        foreach ($responses as $response) {
            foreach ($response->ratings as $rating) {
                $score = (int) $rating->score;
                if (! array_key_exists($score, $distribution['overall'])) {
                    continue;
                }
                $distribution['overall'][$score]++;
                if (isset($distribution[$response->respondent_type])) {
                    $distribution[$response->respondent_type][$score]++;
                }
            }
        }

        $respondentLabels = [
            'beneficiary' => 'Beneficiary',
            'implementer' => 'Volunteer / implementer',
        ];
        $responseStats = [];
        foreach ($respondentLabels as $type => $label) {
            $count = $responses->where('respondent_type', $type)->count();
            $eligible = $type === 'beneficiary' ? $evaluation->expected_beneficiaries : null;
            $responseStats[$type] = [
                'label' => $label,
                'responses' => $count,
                'eligible' => $eligible,
                'rate' => $eligible !== null && (int) $eligible > 0
                    ? round(($count / (int) $eligible) * 100, 1)
                    : null,
            ];
        }

        $responseRows = $responses->values()->map(function (EvaluationResponse $response, int $index): array {
            $ratingValues = $response->ratings->pluck('score');
            $evidence = $response->evidence;

            return [
                'number' => $response->form_number ?? $index + 1,
                'type' => $response->respondent_type,
                'source' => EvaluationResponse::SOURCE_LABELS[$response->source] ?? ucfirst((string) $response->source),
                'average' => $ratingValues->isEmpty() ? null : round((float) $ratingValues->avg(), 2),
                'rating_count' => $ratingValues->count(),
                'encoded_by' => $response->encoder?->name ?? 'Unknown uploader',
                'encoded_at' => $response->created_at,
                'evidence' => $evidence ? [
                    'name' => $evidence->original_name,
                    'mime' => $evidence->file_mime,
                    'size' => $evidence->file_size,
                    'uploaded_by' => $evidence->uploader?->name ?? 'Unknown uploader',
                    'uploaded_at' => $evidence->created_at,
                    'view_url' => route('evaluations.responses.evidence', ['response' => $response]),
                    'download_url' => route('evaluations.responses.evidence', ['response' => $response, 'download' => 1]),
                ] : null,
            ];
        });

        $customResults = $evaluation->customQuestions()
            ->with('answers')
            ->when($respondentType, fn ($query) => $query->where('respondent_type', $respondentType))
            ->orderBy('respondent_type')
            ->orderBy('sort_order')
            ->get()
            ->map(function ($question) use ($respondentLabels): array {
                $answers = $question->answers
                    ->map(fn ($answer) => trim((string) $answer->answer))
                    ->filter()
                    ->values();
                $numericAnswers = $answers->filter(fn ($answer) => is_numeric($answer));

                return [
                    'question' => $question->question,
                    'type' => $respondentLabels[$question->respondent_type] ?? ucfirst($question->respondent_type),
                    'question_type' => $question->question_type,
                    'count' => $answers->count(),
                    'average' => $question->question_type === 'rating' && $numericAnswers->isNotEmpty()
                        ? round((float) $numericAnswers->avg(), 2)
                        : null,
                    'counts' => in_array($question->question_type, ['yes_no_maybe', 'multiple_choice'], true)
                        ? $answers->countBy()->sortDesc()->all()
                        : [],
                    'answers' => $question->question_type === 'text'
                        ? $answers->take(30)->all()
                        : [],
                ];
            });

        $suggestions = $responses->pluck('suggestions')
            ->map(fn ($text) => trim((string) $text))
            ->filter()
            ->values();
        $observations = $responses->pluck('observations')
            ->map(fn ($text) => trim((string) $text))
            ->filter()
            ->values();
        $highestRated = $criterionResults
            ->filter(fn (array $criterion) => $criterion['average'] !== null)
            ->sortByDesc('average')
            ->take(3)
            ->values();

        return [
            'announcement' => $activity,
            'evaluation' => $evaluation,
            'responses' => $responses,
            'responseCount' => $responses->count(),
            'responseStats' => $responseStats,
            'responseRows' => $responseRows,
            'criterionResults' => $criterionResults,
            'highestRated' => $highestRated,
            'overallByType' => $overallByType,
            'overallAverage' => $ratings->isEmpty() ? null : round((float) $ratings->avg('score'), 2),
            'distribution' => $distribution,
            'customResults' => $customResults,
            'suggestions' => $suggestions,
            'observations' => $observations,
            'sourceCounts' => $responses->countBy('source')->all(),
            'sourceLabels' => EvaluationResponse::SOURCE_LABELS,
            'status' => $evaluation->status(),
            'statusLabel' => $evaluation->statusLabel(),
            'backQuery' => request()->query(),
        ];
    }

    public function filterOptions(array $filters): array
    {
        $optionFilters = $filters;
        foreach ([
            'q',
            'status',
            'respondent_type',
            'average_rating_min',
            'average_rating_max',
            'response_rate_min',
            'response_rate_max',
            'rating_min',
            'rating_max',
        ] as $key) {
            $optionFilters[$key] = null;
        }

        $query = $this->activityQuery($optionFilters);
        $dates = (clone $query)->reorder()->pluck('event_date');
        $creatorIds = (clone $query)->reorder()->pluck('created_by')->unique()->values();
        $creators = User::query()
            ->whereIn('id', $creatorIds)
            ->orderByRaw('COALESCE(organization_name, name)')
            ->get(['id', 'name', 'organization_name', 'role', 'org_college', 'affiliation']);

        $colleges = $creators
            ->flatMap(fn (User $creator) => [$creator->org_college, $creator->affiliation])
            ->filter()
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return [
            'academicYears' => AcademicPeriod::labelsFrom($dates),
            'initiators' => $creators,
            'colleges' => $colleges,
            'categories' => (clone $query)
                ->whereNotNull('category')
                ->where('category', '<>', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category')
                ->values(),
            'statuses' => Evaluation::STATUS_LABELS,
            'sorts' => self::SORT_LABELS,
            'averageRatingThresholds' => [1, 1.5, 2, 2.5, 3, 3.5, 4, 4.5, 5],
            'responseRateThresholds' => [0, 25, 50, 75, 90, 100],
        ];
    }

    private function applyAverageRatingFilter(Builder $query, array $filters): void
    {
        if ($filters['average_rating_min'] === null && $filters['average_rating_max'] === null) {
            return;
        }

        $averageQuery = DB::table('evaluation_response_ratings as filter_ratings')
            ->join('evaluation_responses as filter_responses', 'filter_responses.id', '=', 'filter_ratings.response_id')
            ->join('evaluations as filter_evaluations', 'filter_evaluations.id', '=', 'filter_responses.evaluation_id')
            ->whereColumn('filter_evaluations.announcement_id', 'announcements.id')
            ->when(
                $filters['respondent_type'],
                fn ($ratings, string $respondentType) => $ratings->where('filter_responses.respondent_type', $respondentType)
            )
            ->select('filter_evaluations.announcement_id')
            ->groupBy('filter_evaluations.announcement_id')
            ->when(
                $filters['average_rating_min'] !== null,
                fn ($ratings) => $ratings->havingRaw('AVG(filter_ratings.score) >= ?', [$filters['average_rating_min']])
            )
            ->when(
                $filters['average_rating_max'] !== null,
                fn ($ratings) => $ratings->havingRaw('AVG(filter_ratings.score) <= ?', [$filters['average_rating_max']])
            );

        $query->whereIn('announcements.id', $averageQuery);
    }

    private function applyResponseRateFilter(Builder $query, array $filters): void
    {
        if ($filters['response_rate_min'] === null && $filters['response_rate_max'] === null) {
            return;
        }

        $rateQuery = DB::table('evaluations as rate_evaluations')
            ->leftJoin('evaluation_responses as rate_responses', function ($join): void {
                $join->on('rate_responses.evaluation_id', '=', 'rate_evaluations.id')
                    ->where('rate_responses.respondent_type', 'beneficiary');
            })
            ->whereColumn('rate_evaluations.announcement_id', 'announcements.id')
            ->whereNotNull('rate_evaluations.expected_beneficiaries')
            ->where('rate_evaluations.expected_beneficiaries', '>', 0)
            ->select('rate_evaluations.announcement_id')
            ->groupBy('rate_evaluations.announcement_id', 'rate_evaluations.expected_beneficiaries')
            ->when(
                $filters['response_rate_min'] !== null,
                fn ($rates) => $rates->havingRaw(
                    '(COUNT(rate_responses.id) * 100.0 / NULLIF(rate_evaluations.expected_beneficiaries, 0)) >= ?',
                    [$filters['response_rate_min']]
                )
            )
            ->when(
                $filters['response_rate_max'] !== null,
                fn ($rates) => $rates->havingRaw(
                    '(COUNT(rate_responses.id) * 100.0 / NULLIF(rate_evaluations.expected_beneficiaries, 0)) <= ?',
                    [$filters['response_rate_max']]
                )
            );

        $query->whereIn('announcements.id', $rateQuery);
    }

    private function applyOrdering(Builder $query, array $filters): void
    {
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $sort = $filters['sort'] ?? 'date';

        switch ($sort) {
            case 'title':
                $query->orderBy('announcements.title', $direction);
                break;
            case 'organization':
                $query->orderByRaw(
                    "(SELECT COALESCE(NULLIF(order_users.organization_name, ''), order_users.name) FROM users AS order_users WHERE order_users.id = announcements.created_by) {$direction}"
                );
                break;
            case 'responses':
                [$responseSql, $responseBindings] = $this->responseCountOrderExpression($filters['respondent_type']);
                $query->orderByRaw($responseSql." {$direction}", $responseBindings);
                break;
            case 'response_rate':
                $query->orderByRaw(
                    "(SELECT COUNT(order_rate_responses.id) * 100.0 / NULLIF(order_rate_evaluations.expected_beneficiaries, 0)
                        FROM evaluations AS order_rate_evaluations
                        LEFT JOIN evaluation_responses AS order_rate_responses
                            ON order_rate_responses.evaluation_id = order_rate_evaluations.id
                            AND order_rate_responses.respondent_type = 'beneficiary'
                        WHERE order_rate_evaluations.announcement_id = announcements.id
                        GROUP BY order_rate_evaluations.expected_beneficiaries) {$direction}"
                );
                break;
            case 'average':
                [$averageSql, $averageBindings] = $this->averageOrderExpression($filters['respondent_type']);
                $query->orderByRaw($averageSql." {$direction}", $averageBindings);
                break;
            case 'status':
                $statusSql = 'CASE
                    WHEN EXISTS (
                        SELECT 1 FROM evaluations AS order_status_evaluations
                        WHERE order_status_evaluations.announcement_id = announcements.id
                            AND order_status_evaluations.submitted_at IS NOT NULL
                    ) THEN 3';
                if ($this->correctionColumnAvailable()) {
                    $statusSql .= '
                    WHEN EXISTS (
                        SELECT 1 FROM evaluations AS order_status_evaluations
                        WHERE order_status_evaluations.announcement_id = announcements.id
                            AND order_status_evaluations.correction_in_progress IS TRUE
                    ) THEN 2';
                }
                $statusSql .= '
                    WHEN EXISTS (
                        SELECT 1
                        FROM evaluations AS order_status_evaluations
                        INNER JOIN evaluation_responses AS order_status_responses
                            ON order_status_responses.evaluation_id = order_status_evaluations.id
                        WHERE order_status_evaluations.announcement_id = announcements.id
                    ) THEN 1
                    ELSE 0
                END';
                $query->orderByRaw($statusSql." {$direction}");
                break;
            case 'date':
            default:
                $query->orderBy('announcements.event_date', $direction);
                break;
        }

        $query->orderByDesc('announcements.id');
    }

    /** @return array{0:string,1:array<int,mixed>} */
    private function responseCountOrderExpression(?string $respondentType): array
    {
        $bindings = [];
        $respondentClause = '';
        if ($respondentType !== null) {
            $respondentClause = ' AND order_responses.respondent_type = ?';
            $bindings[] = $respondentType;
        }

        return [
            "(SELECT COUNT(order_responses.id)
                FROM evaluations AS order_evaluations
                INNER JOIN evaluation_responses AS order_responses
                    ON order_responses.evaluation_id = order_evaluations.id
                WHERE order_evaluations.announcement_id = announcements.id{$respondentClause})",
            $bindings,
        ];
    }

    /** @return array{0:string,1:array<int,mixed>} */
    private function averageOrderExpression(?string $respondentType): array
    {
        $bindings = [];
        $respondentClause = '';
        if ($respondentType !== null) {
            $respondentClause = ' AND order_average_responses.respondent_type = ?';
            $bindings[] = $respondentType;
        }

        return [
            "(SELECT AVG(order_average_ratings.score)
                FROM evaluation_response_ratings AS order_average_ratings
                INNER JOIN evaluation_responses AS order_average_responses
                    ON order_average_responses.id = order_average_ratings.response_id
                INNER JOIN evaluations AS order_average_evaluations
                    ON order_average_evaluations.id = order_average_responses.evaluation_id
                WHERE order_average_evaluations.announcement_id = announcements.id{$respondentClause})",
            $bindings,
        ];
    }

    private function applyStatusFilter(Builder $query, ?string $status): void
    {
        match ($status) {
            'submitted' => $query->whereHas('evaluation', fn (Builder $evaluation) => $evaluation->whereNotNull('submitted_at')),
            'correction' => $this->correctionColumnAvailable()
                ? $query->whereHas('evaluation', fn (Builder $evaluation) => $evaluation
                    ->whereNull('submitted_at')
                    ->where('correction_in_progress', true))
                : $query->whereRaw('1 = 0'),
            'encoding' => $query->whereHas('evaluation', function (Builder $evaluation): void {
                $evaluation->whereNull('submitted_at')->whereHas('responses');
                if ($this->correctionColumnAvailable()) {
                    $evaluation->where('correction_in_progress', false);
                }
            }),
            'not_started' => $query->where(function (Builder $activity): void {
                $activity->whereDoesntHave('evaluation')
                    ->orWhereHas('evaluation', function (Builder $evaluation): void {
                        $evaluation->whereNull('submitted_at')->whereDoesntHave('responses');
                        if ($this->correctionColumnAvailable()) {
                            $evaluation->where('correction_in_progress', false);
                        }
                    });
            }),
            default => null,
        };
    }

    private function completedActivityQuery(): Builder
    {
        return Announcement::query()
            ->whereNotNull('announcements.event_date')
            ->where('announcements.event_date', '<=', Carbon::now('Asia/Manila')->format('Y-m-d H:i:s'))
            ->whereHas('creator', fn (Builder $creator) => $creator->whereIn('role', self::INITIATOR_ROLES))
            ->whereHas('project', fn (Builder $project) => $project->whereIn('status', ['approved', 'csa_cleared']));
    }

    private function evaluationRows(Collection $activityIds): Collection
    {
        if ($activityIds->isEmpty()) {
            return collect();
        }

        return Evaluation::query()
            ->whereIn('announcement_id', $activityIds)
            ->withCount([
                'responses',
                'responses as beneficiary_responses_count' => fn ($responses) => $responses->where('respondent_type', 'beneficiary'),
                'responses as implementer_responses_count' => fn ($responses) => $responses->where('respondent_type', 'implementer'),
            ])
            ->get();
    }

    private function statusCounts(Collection $activityIds, Collection $evaluations): array
    {
        $counts = array_fill_keys(array_keys(Evaluation::STATUS_LABELS), 0);
        $evaluationByActivity = $evaluations->keyBy('announcement_id');

        foreach ($activityIds as $activityId) {
            $counts[$this->statusOf($evaluationByActivity->get($activityId))]++;
        }

        return $counts;
    }

    private function responseCounts(Collection $evaluationIds, ?string $respondentType): array
    {
        $counts = ['beneficiary' => 0, 'implementer' => 0];
        if ($evaluationIds->isEmpty()) {
            return $counts;
        }

        return DB::table('evaluation_responses')
            ->whereIn('evaluation_id', $evaluationIds)
            ->when($respondentType, fn ($query) => $query->where('respondent_type', $respondentType))
            ->select('respondent_type')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('respondent_type')
            ->pluck('total', 'respondent_type')
            ->map(fn ($total) => (int) $total)
            ->all() + $counts;
    }

    private function ratingQuery(Collection $evaluationIds, ?string $respondentType)
    {
        return DB::table('evaluation_response_ratings as ratings')
            ->join('evaluation_responses as responses', 'responses.id', '=', 'ratings.response_id')
            ->whereIn('responses.evaluation_id', $evaluationIds)
            ->when($respondentType, fn ($query) => $query->where('responses.respondent_type', $respondentType));
    }

    private function criterionAverages(Collection $evaluationIds, ?string $respondentType): Collection
    {
        if ($evaluationIds->isEmpty()) {
            return collect();
        }

        return DB::table('evaluation_response_ratings as ratings')
            ->join('evaluation_responses as responses', 'responses.id', '=', 'ratings.response_id')
            ->join('evaluation_criteria as criteria', 'criteria.id', '=', 'ratings.criterion_id')
            ->whereIn('responses.evaluation_id', $evaluationIds)
            ->when($respondentType, fn ($query) => $query->where('responses.respondent_type', $respondentType))
            ->select(['criteria.id', 'criteria.short_label', 'criteria.respondent_type', 'criteria.sort_order'])
            ->selectRaw('AVG(ratings.score) as average, COUNT(ratings.id) as score_count')
            ->groupBy('criteria.id', 'criteria.short_label', 'criteria.respondent_type', 'criteria.sort_order')
            ->orderBy('criteria.respondent_type')
            ->orderBy('criteria.sort_order')
            ->get()
            ->map(fn ($row) => [
                'label' => $row->short_label,
                'respondent_type' => $row->respondent_type,
                'average' => round((float) $row->average, 2),
                'count' => (int) $row->score_count,
            ]);
    }

    private function ratingDistribution($ratingQuery): array
    {
        $distribution = array_fill_keys([1, 2, 3, 4, 5], 0);

        foreach ((clone $ratingQuery)
            ->select('ratings.score')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('ratings.score')
            ->get() as $row) {
            $distribution[(int) $row->score] = (int) $row->total;
        }

        return $distribution;
    }

    private function monthlyTrend(Collection $activityDates, Collection $responseCountsByActivity): Collection
    {
        return $activityDates
            ->reduce(function (Collection $months, $date, $activityId) use ($responseCountsByActivity): Collection {
                $month = Carbon::parse($date)->format('Y-m');
                $current = $months->get($month, ['month' => $month, 'responses' => 0, 'activities' => 0]);
                $current['responses'] += (int) ($responseCountsByActivity->get((int) $activityId) ?? 0);
                $current['activities']++;
                $months->put($month, $current);

                return $months;
            }, collect())
            ->sortKeys()
            ->values()
            ->map(function (array $item): array {
                $item['label'] = Carbon::createFromFormat('Y-m', $item['month'])->format('M Y');

                return $item;
            });
    }

    private function organizationAverages(Collection $activityIds, ?string $respondentType): Collection
    {
        return DB::table('evaluation_response_ratings as ratings')
            ->join('evaluation_responses as responses', 'responses.id', '=', 'ratings.response_id')
            ->join('evaluations', 'evaluations.id', '=', 'responses.evaluation_id')
            ->join('announcements', 'announcements.id', '=', 'evaluations.announcement_id')
            ->join('users', 'users.id', '=', 'announcements.created_by')
            ->whereIn('announcements.id', $activityIds)
            ->when($respondentType, fn ($query) => $query->where('responses.respondent_type', $respondentType))
            ->select('users.id')
            ->selectRaw("COALESCE(NULLIF(users.organization_name, ''), users.name) as organization")
            ->selectRaw('AVG(ratings.score) as average, COUNT(ratings.id) as score_count')
            ->groupBy('users.id', 'users.organization_name', 'users.name')
            ->orderByDesc('average')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                'organization' => $row->organization,
                'average' => round((float) $row->average, 2),
                'count' => (int) $row->score_count,
            ]);
    }

    private function topActivities(Collection $activityIds, ?string $respondentType): Collection
    {
        return DB::table('evaluation_response_ratings as ratings')
            ->join('evaluation_responses as responses', 'responses.id', '=', 'ratings.response_id')
            ->join('evaluations', 'evaluations.id', '=', 'responses.evaluation_id')
            ->join('announcements', 'announcements.id', '=', 'evaluations.announcement_id')
            ->join('users', 'users.id', '=', 'announcements.created_by')
            ->whereIn('announcements.id', $activityIds)
            ->when($respondentType, fn ($query) => $query->where('responses.respondent_type', $respondentType))
            ->select('announcements.id', 'announcements.title')
            ->selectRaw("COALESCE(NULLIF(users.organization_name, ''), users.name) as organization")
            ->selectRaw('AVG(ratings.score) as average, COUNT(DISTINCT responses.id) as responses')
            ->groupBy('announcements.id', 'announcements.title', 'users.organization_name', 'users.name')
            ->orderByDesc('average')
            ->limit(6)
            ->get()
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'title' => $row->title,
                'organization' => $row->organization,
                'average' => round((float) $row->average, 2),
                'responses' => (int) $row->responses,
            ]);
    }

    private function decorateRows(Collection $activities, ?string $respondentType): void
    {
        $evaluationIds = $activities->pluck('evaluation.id')->filter()->values();
        $averages = collect();

        if ($evaluationIds->isNotEmpty()) {
            $averages = DB::table('evaluation_response_ratings as ratings')
                ->join('evaluation_responses as responses', 'responses.id', '=', 'ratings.response_id')
                ->whereIn('responses.evaluation_id', $evaluationIds)
                ->select('responses.evaluation_id', 'responses.respondent_type')
                ->selectRaw('AVG(ratings.score) as average, COUNT(ratings.id) as score_count')
                ->groupBy('responses.evaluation_id', 'responses.respondent_type')
                ->get()
                ->groupBy('evaluation_id')
                ->map(function (Collection $rows): array {
                    $scoreCount = $rows->sum(fn ($row) => (int) $row->score_count);
                    $weightedAverage = $scoreCount > 0
                        ? $rows->sum(fn ($row) => (float) $row->average * (int) $row->score_count) / $scoreCount
                        : null;

                    return [
                        'by_type' => $rows->mapWithKeys(fn ($row) => [
                            $row->respondent_type => round((float) $row->average, 2),
                        ])->all(),
                        'overall' => $weightedAverage === null ? null : round($weightedAverage, 2),
                    ];
                });
        }

        foreach ($activities as $activity) {
            $evaluation = $activity->evaluation;
            $activity->evaluation_status = $this->statusOf($evaluation);
            $averageData = $averages->get($evaluation?->id, ['by_type' => [], 'overall' => null]);
            $activity->beneficiary_average = $averageData['by_type']['beneficiary'] ?? null;
            $activity->implementer_average = $averageData['by_type']['implementer'] ?? null;
            $activity->overall_average = $respondentType === 'beneficiary'
                ? $activity->beneficiary_average
                : ($respondentType === 'implementer'
                    ? $activity->implementer_average
                    : $averageData['overall']);

            $denominator = $respondentType === 'implementer'
                ? null
                : $evaluation?->expected_beneficiaries;
            $numerator = $respondentType === 'implementer'
                ? ($evaluation?->implementer_responses_count ?? 0)
                : ($evaluation?->beneficiary_responses_count ?? 0);
            $activity->response_rate = $denominator !== null && (int) $denominator > 0
                ? round(((int) $numerator / (int) $denominator) * 100, 1)
                : null;
        }
    }

    private function statusOf(?Evaluation $evaluation): string
    {
        return $evaluation?->status() ?? 'not_started';
    }

    private function correctionColumnAvailable(): bool
    {
        return $this->correctionColumnAvailable ??= Schema::hasColumn('evaluations', 'correction_in_progress');
    }

    private function emptyDashboard(): array
    {
        return [
            'totalActivities' => 0,
            'evaluatedActivities' => 0,
            'responseCount' => 0,
            'beneficiaryResponseCount' => 0,
            'implementerResponseCount' => 0,
            'overallAverage' => null,
            'beneficiaryAverage' => null,
            'implementerAverage' => null,
            'eligibleRespondents' => null,
            'responseRate' => null,
            'responseRateLabel' => 'Beneficiary response rate',
            'completedEvaluations' => 0,
            'pendingEvaluations' => 0,
            'statusCounts' => array_fill_keys(array_keys(Evaluation::STATUS_LABELS), 0),
            'criterionAverages' => collect(),
            'ratingDistribution' => array_fill_keys([1, 2, 3, 4, 5], 0),
            'monthlyTrend' => collect(),
            'organizationAverages' => collect(),
            'topActivities' => collect(),
        ];
    }
}
