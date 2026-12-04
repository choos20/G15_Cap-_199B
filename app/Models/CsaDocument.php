<?php

namespace App\Models;

use App\Casts\BinaryFileData;
use Illuminate\Database\Eloquent\Model;

class CsaDocument extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['file_data'];

    protected $casts = ['file_data' => BinaryFileData::class, 'reviewed_at' => 'datetime', 'replaced_at' => 'datetime'];

    public function submission()
    {
        return $this->belongsTo(CsaSubmission::class);
    }

    public function requirement()
    {
        return $this->belongsTo(CsaRequirement::class);
    }

    public function label(): string
    {
        return match ($this->review_status) {
            'accepted' => 'Accepted',
            'needs_correction' => 'Needs correction',
            default => $this->submission?->status === 'draft' ? 'Attached' : 'Awaiting review',
        };
    }
}
