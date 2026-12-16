<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $project_id
 * @property int $review_cycle
 * @property int $version
 * @property string $status
 * @property string $edit_token
 * @property array|null $endorsement_snapshot
 * @property array|null $checklist_snapshot
 * @property int|null $submitted_by
 * @property Carbon|null $submitted_at
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $review_comments
 * @property int|null $sample_loi_document_id
 */
class CsaSubmission extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['endorsement_snapshot' => 'array', 'checklist_snapshot' => 'array', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function project()
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function documents()
    {
        return $this->hasMany(CsaDocument::class, 'submission_id');
    }

    public function currentDocuments()
    {
        return $this->documents()->whereNull('replaced_at')->whereNotNull('requirement_id');
    }

    public function sampleLoiDocument()
    {
        return $this->belongsTo(CsaDocument::class, 'sample_loi_document_id');
    }

    public function label(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'submitted' => 'Submitted to CSA',
            'changes_requested' => 'Additional documents requested',
            'awaiting_signed_loi' => 'Awaiting signed LOI',
            'signed_loi_correction' => 'Corrected signed LOI requested',
            'signed_loi_submitted' => 'Awaiting CSA verification',
            'cleared' => 'CSA cleared',
            'amendment_required' => 'Proposal amendment requested',
            default => 'Previous submission',
        };
    }
}
