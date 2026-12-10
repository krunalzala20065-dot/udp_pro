<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    use BelongsToBusiness;

    protected $table = 'feedbacks';

    public const CATEGORIES = ['website', 'feature', 'bug', 'service', 'improvement'];

    public const STATUSES = ['new', 'reviewed', 'approved', 'in_development', 'implemented', 'declined'];

    protected $fillable = [
        'business_id',
        'user_id',
        'category',
        'service_name',
        'rating',
        'subject',
        'message',
        'status',
        'admin_response',
        'linked_task_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function linkedTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'linked_task_id');
    }
}
