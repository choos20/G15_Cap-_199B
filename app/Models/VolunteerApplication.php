<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $announcement_id
 * @property int $user_id
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class VolunteerApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'announcement_id',
        'user_id',
        'status',
        'decision_notes',
        'decided_by',
        'decided_at',
        'queued_at',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
        'queued_at' => 'datetime',
    ];

    public function scopeInQueueOrder(Builder $query): Builder
    {
        return $query->orderByRaw('COALESCE(queued_at, created_at)')->orderBy('id');
    }

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function applicant()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function decidedBy()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function attachments()
    {
        return $this->hasMany(VolunteerApplicationAttachment::class);
    }
}
