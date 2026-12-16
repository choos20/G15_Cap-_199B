<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property int $created_by
 * @property string $status
 * @property string|null $csa_state
 * @property int $csa_review_cycle
 * @property string|null $csa_location
 * @property bool|int|null $csa_overnight_physical
 * @property bool|int|null $csa_has_speaker
 * @property bool|int|null $csa_budget_applicable
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $archived_at
 * @property int $volunteers_count
 * @property int $hours_rendered
 * @property string|null $review_comments
 * @property Carbon|null $notification_seen_at
 * @property-read int|null $attachments_count
 */
class Project extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const DELETED_AT = 'archived_at';

    public const ACTIVITY_READY_STATUS = 'csa_cleared';

    public function canConductActivity(): bool
    {
        return ! $this->trashed() && $this->status === self::ACTIVITY_READY_STATUS;
    }

    public function scopeClearedForActivity(Builder $query): Builder
    {
        return $query->where('status', self::ACTIVITY_READY_STATUS);
    }

    public function csaStatusLabel(): string
    {
        return match ($this->csa_state) {
            'submitted' => 'Submitted to CSA',
            'changes_requested' => 'Additional documents requested',
            'awaiting_signed_loi' => 'Documents reviewed · Awaiting signed LOI',
            'signed_loi_correction' => 'Corrected signed LOI requested',
            'signed_loi_submitted' => 'Signed LOI submitted · Awaiting CSA verification',
            'cleared' => 'CSA cleared',
            'amendment_required' => 'Proposal amendment requested',
            default => 'Awaiting PI compliance',
        };
    }

    /**
     * Every status a project can hold, in pipeline order. Drives the browse
     * filter and any status label shown to a reviewer.
     */
    public const STATUS_LABELS = [
        'submitted' => 'Submitted to CELP Secretary',
        'endorsed_by_secretary' => 'Endorsed by CELP Secretary',
        'endorsed_by_coordinator' => 'Endorsed by CELP Coordinator',
        'approved' => 'Approved by CELP Head',
        'csa_cleared' => 'CSA Cleared',
        'returned_by_secretary' => 'Returned by CELP Secretary',
        'returned_by_coordinator' => 'Returned by CELP Coordinator',
        'returned_by_celp_head' => 'Returned by CELP Head',
        // Key is 'returned_by_csa', not '..._csa_director' — that is the value
        // csaDirectorReview() actually writes.
        'returned_by_csa' => 'Returned by CSA Director',
    ];

    public static function statusLabel(?string $status): string
    {
        return self::STATUS_LABELS[$status] ?? ucwords(str_replace('_', ' ', (string) $status));
    }

    public const REVIEW_STAGES = [
        'celp_secretary' => 'submitted',
        'coordinator' => 'endorsed_by_secretary',
        'celp_head' => 'endorsed_by_coordinator',
        'csa_director' => 'approved',
    ];

    public function reference(): string
    {
        return 'PRP-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function trackingStatusLabel(): string
    {
        return match ($this->status) {
            'approved' => $this->csa_state ? 'CELP endorsed — '.$this->csaStatusLabel() : 'CELP Head approved — awaiting CSA clearance',
            'csa_cleared' => 'CSA cleared — fully approved',
            default => self::statusLabel($this->status),
        };
    }

    public function awaitingRole(): ?string
    {
        if ($this->trashed()) {
            return null;
        }

        if ($this->status === 'approved' && ! in_array($this->csa_state, ['submitted', 'signed_loi_submitted'], true)) {
            return null;
        }

        return array_search($this->status, self::REVIEW_STAGES, true) ?: null;
    }

    public function nextOffice(): string
    {
        if ($this->trashed()) {
            return 'Proposal initiator';
        }

        return match ($this->awaitingRole()) {
            'celp_secretary' => 'CELP Secretary',
            'coordinator' => 'CELP Coordinator',
            'celp_head' => 'CELP Head',
            'csa_director' => 'CSA Director',
            default => match (true) {
                $this->status === 'approved' => 'Project initiator',
                str_starts_with($this->status, 'returned_by_') => 'Proposal initiator',
                $this->status === 'csa_cleared' => 'None — fully approved',
                default => 'CELP Secretary — confirmation needed',
            },
        };
    }

    public function nextAction(): string
    {
        if ($this->trashed()) {
            return 'Review is paused. The initiator can restore this proposal to continue from its saved review stage.';
        }

        return match ($this->status) {
            'submitted' => 'Secretary reviews the requirements and endorses or returns the proposal.',
            'endorsed_by_secretary' => 'CELP Coordinator reviews the proposal and endorses or returns it.',
            'endorsed_by_coordinator' => 'CELP Head reviews the proposal and approves or returns it.',
            'approved' => match ($this->csa_state) {
                'submitted' => 'CSA reviews the submitted documents before granting final clearance.',
                'changes_requested' => 'Complete the requested documents and resubmit them directly to CSA. CELP endorsements remain valid.',
                'awaiting_signed_loi' => 'Obtain the requested signature and upload the signed Letter of Intent.',
                'signed_loi_correction' => 'Correct and resubmit the signed Letter of Intent to CSA.',
                'signed_loi_submitted' => 'CSA verifies the signed Letter of Intent and printed copies before final clearance.',
                default => 'Complete the CSA requirements checklist and submit it for final clearance.',
            },
            'csa_cleared' => 'The activity is fully approved and may proceed.',
            default => str_starts_with($this->status, 'returned_by_')
                ? 'The initiator revises and resubmits the proposal to the CELP Secretary.'
                : 'Contact the CELP Secretary to confirm the next step.',
        };
    }

    public function trackingTone(): string
    {
        return match (true) {
            $this->trashed() => 'archived',
            str_starts_with($this->status, 'returned_by_') => 'returned',
            $this->status === 'csa_cleared' => 'cleared',
            $this->status === 'approved' => 'clearance',
            default => 'pending',
        };
    }

    public function workflowHistory()
    {
        return $this->hasMany(AuditLog::class, 'subject_id')
            ->where('subject_type', self::class)
            ->whereIn('action', ['project.submitted', 'project.resubmitted', 'project.advanced', 'project.returned', 'project.archived', 'project.restored',
                'project.csa_submitted', 'project.csa_documents_requested', 'project.csa_requirement_requested', 'project.csa_requirement_updated', 'project.csa_review_saved', 'project.csa_loi_template_updated',
                'project.csa_signed_loi_submitted', 'project.csa_signed_loi_replaced', 'project.csa_signed_loi_correction']);
    }

    protected $fillable = [
        'title', 'description', 'created_by', 'status', 'volunteers_count', 'hours_rendered', 'review_comments', 'notification_seen_at',
        'csa_location', 'csa_overnight_physical', 'csa_has_speaker', 'csa_budget_applicable',
    ];

    protected $casts = [
        'notification_seen_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments()
    {
        return $this->hasMany(ProjectAttachment::class);
    }

    public function attendanceSessions()
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function activityParticipants()
    {
        return $this->hasMany(ActivityParticipant::class);
    }
}
