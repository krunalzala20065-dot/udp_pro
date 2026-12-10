<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicket extends Model
{
    use BelongsToBusiness;

    public const CATEGORIES = ['general', 'technical', 'billing', 'payment', 'account', 'feature', 'bug', 'order', 'product', 'refund'];

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    public const STATUSES = ['open', 'in_progress', 'waiting_for_user', 'resolved', 'closed'];

    protected $fillable = [
        'business_id',
        'ticket_number',
        'customer_id',
        'customer_name',
        'customer_email',
        'subject',
        'category',
        'priority',
        'status',
        'message',
        'attachment_path',
        'admin_reply',
        'replied_by',
        'assigned_to',
        'replied_at',
        'first_responded_at',
        'resolved_at',
        'closed_at',
        'rating',
        'rating_comment',
        'escalated_at',
    ];

    protected function casts(): array
    {
        return [
            'replied_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'escalated_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function replies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SupportTicketReply::class, 'ticket_id')->orderBy('created_at');
    }
}
