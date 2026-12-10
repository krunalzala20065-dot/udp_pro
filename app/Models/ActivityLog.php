<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id',
        'user_id',
        'module',
        'action',
        'description',
        'ip_address',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $module, string $action, string $description, array $metadata = []): void
    {
        try {
            static::create([
                'user_id' => auth()->id(),
                'module' => $module,
                'action' => $action,
                'description' => $description,
                'ip_address' => request()?->ip(),
                'metadata' => $metadata ?: null,
            ]);
        } catch (\Throwable) {
            // Avoid breaking core business workflows if audit log insert fails during early boot/CLI.
        }
    }
}
