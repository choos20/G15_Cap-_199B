<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityCertificate extends Model
{
    use HasFactory;

    protected $fillable = [
        'announcement_id',
        'participant_id',
        'issued_by',
        'certificate_number',
        'status',
        'current_version',
        'participant_name',
        'activity_title',
        'organizer_name',
        'event_date',
        'issued_at',
    ];

    protected $casts = [
        'current_version' => 'integer',
        'event_date' => 'date',
        'issued_at' => 'datetime',
    ];

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function participant()
    {
        return $this->belongsTo(User::class, 'participant_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function versions()
    {
        return $this->hasMany(ActivityCertificateVersion::class, 'certificate_id')->orderByDesc('version');
    }

    public function currentVersion()
    {
        return $this->hasOne(ActivityCertificateVersion::class, 'certificate_id')->latestOfMany('version');
    }

    public function correctionRequests()
    {
        return $this->hasMany(ActivityCertificateCorrectionRequest::class, 'certificate_id');
    }

    public function pendingCorrection()
    {
        return $this->hasOne(ActivityCertificateCorrectionRequest::class, 'certificate_id')->where('status', 'pending');
    }
}
