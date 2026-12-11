<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The evaluation batch for one completed activity.
 *
 * @property int         $id
 * @property int         $announcement_id
 * @property int|null    $expected_beneficiaries
 * @property \Carbon\Carbon|null $submitted_at
 * @property int|null    $submitted_by Last user who submitted the batch; retained while correction is open.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read int|null $responses_count
 */
class Evaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'announcement_id',
        'expected_beneficiaries',
        'submitted_at',
        'submitted_by',
        'paper_beneficiary_count',
        'paper_implementer_count',
        'correction_in_progress',
        'completed_at',
        'completed_by',
    ];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'completed_at' => 'datetime', 'correction_in_progress' => 'boolean'];
    }

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function responses()
    {
        return $this->hasMany(EvaluationResponse::class);
    }

    public function customQuestions()
    {
        return $this->hasMany(EvaluationCustomQuestion::class);
    }

    public function criterionSelections()
    {
        return $this->hasMany(EvaluationCriterionSelection::class);
    }

    /**
     * Return the rating criteria selected for this activity and respondent
     * group. Older batches fall back to the five active defaults so existing
     * responses keep rendering exactly as before.
     */
    public function criteriaFor(string $respondentType): Collection
    {
        $selected = $this->criterionSelections()
            ->with('criterion')
            ->where('respondent_type', $respondentType)
            ->orderBy('sort_order')
            ->get()
            ->pluck('criterion')
            ->filter();

        return $selected->isNotEmpty()
            ? $selected->values()
            : EvaluationCriterion::active($respondentType);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function history()
    {
        return $this->hasMany(EvaluationHistory::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /** Requests and decisions share the existing immutable review history. */
    public function pendingReopenRequest(): ?EvaluationHistory
    {
        if (! $this->isSubmitted() || $this->isCompleted()) {
            return null;
        }

        $event = $this->history()->whereIn('action', [
            'reopen_requested', 'reopen_approved', 'reopen_declined',
            'returned_for_correction', 'completed', 'submitted', 'resubmitted',
        ])->latest('id')->first();

        return $event?->action === 'reopen_requested' ? $event : null;
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /**
     * Status shown on the list. Derived rather than stored so it can never
     * drift out of step with the responses actually on file.
     */
    public function status(): string
    {
        if ($this->isCompleted()) {
            return 'completed';
        }
        if ($this->isSubmitted()) {
            return 'submitted';
        }

        if ($this->correction_in_progress) {
            return 'correction';
        }

        return ($this->responses_count ?? $this->responses()->count()) > 0
            ? 'encoding'
            : 'not_started';
    }

    public const STATUS_LABELS = [
        'not_started' => 'Not started',
        'encoding' => 'Encoding in progress',
        'correction' => 'For revision',
        'submitted' => 'Submitted — awaiting review',
        'completed' => 'Completed',
    ];

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status()];
    }

    /**
     * Mean score across every criterion on every form in this batch, or null
     * when nothing has been encoded yet.
     */
    public function overallAverage(?string $respondentType = null): ?float
    {
        $avg = EvaluationResponseRating::query()
            ->whereIn('response_id', $this->responses()
                ->when($respondentType, fn ($query) => $query->where('respondent_type', $respondentType))
                ->select('id'))
            ->avg('score');

        return $avg === null ? null : round((float) $avg, 2);
    }

    /**
     * Mean score per criterion, keyed by criterion id. Covers every criterion
     * that has been scored here, including ones since retired.
     *
     * @return array<int, float>
     */
    public function averagesByCriterion(?string $respondentType = null): array
    {
        return EvaluationResponseRating::query()
            ->whereIn('response_id', $this->responses()
                ->when($respondentType, fn ($query) => $query->where('respondent_type', $respondentType))
                ->select('id'))
            ->selectRaw('criterion_id, AVG(score) as avg_score')
            ->groupBy('criterion_id')
            ->pluck('avg_score', 'criterion_id')
            ->map(fn ($v) => round((float) $v, 2))
            ->all();
    }

    /** Response counts split by how the form arrived. */
    public function countsBySource(): array
    {
        return $this->responses()
            ->selectRaw('source, COUNT(*) as total')
            ->groupBy('source')
            ->pluck('total', 'source')
            ->all();
    }
}
