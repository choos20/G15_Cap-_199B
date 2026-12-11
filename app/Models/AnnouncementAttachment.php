<?php

namespace App\Models;

use App\Casts\BinaryFileData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Announcement;

class AnnouncementAttachment extends Model
{
    use HasFactory;

    public function scopeVisible($query)
    {
        return $query->when(\Illuminate\Support\Facades\Schema::hasColumn('announcement_attachments', 'archived_at'),
            fn ($query) => $query->whereNull('announcement_attachments.archived_at'));
    }

    protected $fillable = [
        'announcement_id',
        'original_name',
        'file_path',
        'mime_type',
        'size',
        'file_data',
        'file_mime',
        'file_sha256',
        'file_disk',
    ];

    protected $hidden = ['file_data'];

    protected $casts = ['file_data' => BinaryFileData::class];

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }
}
