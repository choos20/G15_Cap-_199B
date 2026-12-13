<?php

namespace App\Models;

use App\Casts\BinaryFileData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NarrativeReportAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'narrative_report_id',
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

    public function report()
    {
        return $this->belongsTo(NarrativeReport::class, 'narrative_report_id');
    }
}
