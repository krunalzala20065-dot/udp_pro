<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationLog extends Model
{
    protected $fillable = [
        'rule_id',
        'status',
        'summary',
        'affected_count',
        'details',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'executed_at' => 'datetime',
            'affected_count' => 'integer',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(AutomationRule::class, 'rule_id');
    }
}
