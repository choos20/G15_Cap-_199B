<?php

namespace App\Models;

use App\Casts\BinaryFileData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NarrativeCertificate extends Model
{
    use HasFactory;

    protected $table = 'narrative_certificates';

    protected $fillable = [
        'initiator_id',
        'academic_year',
        'certificate_number',
        'status',
        'issued_by',
        'issued_at',
        'original_name',
        'file_data',
        'file_path',
        'file_mime',
        'file_size',
        'file_sha256',
        'file_disk',
    ];

    protected $hidden = ['file_data'];

    protected $casts = [
        'issued_at' => 'datetime',
        'file_data' => BinaryFileData::class,
    ];

    public function initiator()
    {
        return $this->belongsTo(User::class, 'initiator_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function activities()
    {
        return $this->belongsToMany(Announcement::class, 'narrative_certificate_activities', 'certificate_id', 'announcement_id')->withTimestamps();
    }
}
