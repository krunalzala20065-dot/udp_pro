<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    use BelongsToBusiness;

    public const CATEGORIES = [
        'sales',
        'consulting',
        'service',
        'commission',
        'interest',
        'other',
    ];

    protected $fillable = [
        'business_id',
        'income_number',
        'category',
        'title',
        'source',
        'amount',
        'income_date',
        'payment_method',
        'status',
        'notes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'income_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
