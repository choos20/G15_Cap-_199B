<?php

namespace App\Models;

use App\Casts\BinaryFileData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityCertificateVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'certificate_id',
        'issued_by',
        'version',
        'participant_name',
        'original_name',
        'file_data',
        'file_path',
        'file_mime',
        'file_size',
        'file_sha256',
        'file_disk',
        'change_reason',
        'issued_at',
    ];

    protected $hidden = ['file_data'];

    protected $casts = [
        'file_data' => BinaryFileData::class,
        'version' => 'integer',
        'file_size' => 'integer',
        'issued_at' => 'datetime',
    ];

    public function certificate()
    {
        return $this->belongsTo(ActivityCertificate::class, 'certificate_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
