<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEntry extends Model
{
    public const CATEGORIES = [
        'personal' => 'Personal schedule',
        'meeting' => 'Meeting',
        'deadline' => 'Deadline',
        'reminder' => 'Reminder',
    ];

    protected $fillable = [
        'user_id', 'title', 'category', 'starts_at', 'ends_at', 'all_day',
        'location', 'notes', 'completed_at', 'version', 'fingerprint',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
            'all_day' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
