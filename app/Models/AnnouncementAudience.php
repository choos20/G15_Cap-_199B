<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnnouncementAudience extends Model
{
    protected $fillable = [
        'announcement_id',
        'audience_key',
        'target_id',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }
}
