<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpContent extends Model
{
    use BelongsToBusiness;

    public const TYPES = ['faq', 'kb', 'guide', 'tutorial', 'changelog'];

    protected $fillable = [
        'business_id',
        'type',
        'category',
        'version',
        'title',
        'slug',
        'summary',
        'body',
        'is_published',
        'sort_order',
        'created_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
