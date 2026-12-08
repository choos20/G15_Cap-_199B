<?php

namespace App\Models;

use App\Casts\BinaryFileData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationResponseEvidence extends Model
{
    use HasFactory;

    protected $fillable = [
        'evaluation_response_id',
        'original_name',
        'file_mime',
        'file_size',
        'file_sha256',
        'file_data',
        'uploaded_by',
    ];

    protected $hidden = ['file_data'];

    protected function casts(): array
    {
        return [
            'file_data' => BinaryFileData::class,
            'file_size' => 'integer',
        ];
    }

    public function response()
    {
        return $this->belongsTo(EvaluationResponse::class, 'evaluation_response_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
