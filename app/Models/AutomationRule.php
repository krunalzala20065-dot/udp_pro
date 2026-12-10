<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationRule extends Model
{
    use BelongsToBusiness;

    public const TRIGGERS = [
        'low_stock' => 'Low Stock Monitor',
        'overdue_invoice' => 'Overdue Invoice Escalator',
        'payment_reminder' => 'Automated Payment Reminder',
        'vip_upgrade' => 'Auto-VIP Customer Upgrade',
        'inactive_customer' => 'Dormant Customer Detector',
        'overdue_ticket' => 'Overdue Support Ticket Escalator',
        'unresolved_inquiry' => 'Unresolved Inquiry Follow-Up',
        'followup_reminder' => 'Task & CRM Follow-Up Reminder',
        'daily_digest' => 'Daily Operations Digest',
        'weekly_summary' => 'Weekly Business Performance Summary',
    ];

    protected $fillable = [
        'business_id',
        'name',
        'trigger_type',
        'action_type',
        'description',
        'condition_config',
        'is_active',
        'last_run_at',
        'run_count',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'condition_config' => 'array',
            'is_active' => 'boolean',
            'last_run_at' => 'datetime',
            'run_count' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AutomationLog::class, 'rule_id')->latest('executed_at');
    }
}
