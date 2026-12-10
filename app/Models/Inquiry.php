<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inquiry extends Model
{
    use BelongsToBusiness;

    public const CATEGORIES = ['product', 'service', 'pricing', 'partnership', 'general'];

    public const STATUSES = ['new', 'in_review', 'responded', 'follow_up', 'converted', 'closed'];

    protected $fillable = [
        'business_id',
        'user_id',
        'customer_id',
        'assigned_to',
        'inquiry_number',
        'name',
        'email',
        'phone',
        'company',
        'category',
        'subject',
        'message',
        'status',
        'admin_response',
        'internal_notes',
        'follow_up_date',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_date' => 'date',
            'responded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
