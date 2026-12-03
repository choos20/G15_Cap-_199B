<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarImport extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'user_id', 'source_name', 'rows', 'expires_at', 'consumed_at'];

    protected function casts(): array
    {
        return ['rows' => 'array', 'expires_at' => 'immutable_datetime', 'consumed_at' => 'immutable_datetime'];
    }
}
