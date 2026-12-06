<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    public const CATEGORIES = [
        'operations',
        'payroll',
        'marketing',
        'software',
        'inventory',
        'utilities',
        'rent',
        'other',
    ];

    protected $fillable = [
        'expense_number',
        'category',
        'title',
        'vendor',
        'amount',
        'expense_date',
        'payment_method',
        'status',
        'notes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
