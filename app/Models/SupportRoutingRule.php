<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportRoutingRule extends Model
{
    protected $fillable = [
        'category',
        'label',
        'office_label',
        'primary_role',
        'primary_user_id',
        'escalation_role',
        'escalation_user_id',
        'reopen_window_days',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'reopen_window_days' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function primaryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'primary_user_id');
    }

    public function escalationUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escalation_user_id');
    }
}
