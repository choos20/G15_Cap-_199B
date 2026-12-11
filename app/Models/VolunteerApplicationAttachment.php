<?php

namespace App\Models;

use App\Casts\BinaryFileData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VolunteerApplicationAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'volunteer_application_id',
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

    public function application()
    {
        return $this->belongsTo(VolunteerApplication::class, 'volunteer_application_id');
    }
}
