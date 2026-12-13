<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class NarrativeReport extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_RETURNED = 'returned_by_secretary';
    public const STATUS_ENDORSED = 'endorsed_by_secretary';
    public const STATUS_RETURNED_BY_COORDINATOR = 'returned_by_coordinator';
    public const STATUS_ENDORSED_BY_COORDINATOR = 'endorsed_by_coordinator';

    protected $fillable = [
        'announcement_id',
        'initiator_id',
        'academic_year',
        'term',
        'status',
        'narrative',
        'outcomes',
        'beneficiaries_count',
        'challenges',
        'recommendations',
        'submitted_at',
        'submitted_by',
        'review_comments',
    ];

    protected $casts = [
        'beneficiaries_count' => 'integer',
        'submitted_at' => 'datetime',
    ];

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function initiator()
    {
        return $this->belongsTo(User::class, 'initiator_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function attachments()
    {
        return $this->hasMany(NarrativeReportAttachment::class);
    }

    public function isSubmitted(): bool
    {
        return in_array($this->status, [
            self::STATUS_SUBMITTED,
            self::STATUS_ENDORSED,
            self::STATUS_ENDORSED_BY_COORDINATOR,
            'approved_by_celp_head',
            'certificate_eligible',
            'certificate_issued',
        ], true);
    }

    public function canEdit(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_RETURNED, self::STATUS_RETURNED_BY_COORDINATOR, 'returned_by_celp_head'], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SUBMITTED => 'Submitted to CELP Secretary',
            self::STATUS_RETURNED => 'Returned for correction by CELP Secretary',
            self::STATUS_ENDORSED => 'Endorsed by CELP Secretary',
            self::STATUS_RETURNED_BY_COORDINATOR => 'Returned for correction by CELP Coordinator',
            self::STATUS_ENDORSED_BY_COORDINATOR => 'Endorsed by CELP Coordinator',
            'returned_by_celp_head' => 'Returned for correction by CELP Head',
            'approved_by_celp_head' => 'Approved by CELP Head',
            'certificate_eligible' => 'Certificate eligible',
            'certificate_issued' => 'Certificate issued',
            default => 'Draft',
        };
    }
}
