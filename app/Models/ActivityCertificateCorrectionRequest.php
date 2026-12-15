<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityCertificateCorrectionRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'certificate_id',
        'participant_id',
        'requested_name',
        'reason',
        'note',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function certificate()
    {
        return $this->belongsTo(ActivityCertificate::class, 'certificate_id');
    }

    public function participant()
    {
        return $this->belongsTo(User::class, 'participant_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
