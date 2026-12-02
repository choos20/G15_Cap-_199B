<?php

namespace App\Models;

use App\Casts\BinaryFileData;
use Illuminate\Database\Eloquent\Model;

class TemplateVersion extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['file_data'];

    protected $casts = ['file_data' => BinaryFileData::class, 'uploaded_at' => 'datetime'];
}
