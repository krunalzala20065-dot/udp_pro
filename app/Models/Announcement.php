<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use BelongsToBusiness;

    public const TARGETS = ['portal', 'workspace', 'both'];
    public const TYPES = ['info', 'success', 'warning'];

    protected $fillable = [
        'business_id',
        'title',
        'message',
        'target',
        'type',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
