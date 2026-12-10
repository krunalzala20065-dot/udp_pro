<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class LoginHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'email',
        'role',
        'event',
        'ip_address',
        'user_agent',
        'device_label',
        'succeeded',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'succeeded' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        ?User $user,
        string $email,
        string $event = 'login',
        bool $succeeded = true,
        ?Request $request = null
    ): void {
        try {
            $req = $request ?? (app()->bound('request') ? request() : null);
            $ua = substr((string) ($req?->userAgent() ?? ''), 0, 255);
            static::create([
                'user_id' => $user?->id,
                'email' => $email,
                'role' => $user?->role,
                'event' => $event,
                'ip_address' => $req?->ip(),
                'user_agent' => $ua,
                'device_label' => self::parseDeviceLabel($ua),
                'succeeded' => $succeeded,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Do not break auth flows if logging encounters transient DB issues.
        }
    }

    public static function parseDeviceLabel(string $ua): string
    {
        if ($ua === '') {
            return 'Unknown Device';
        }
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome') => 'Safari',
            str_contains($ua, 'Symfony') || str_contains($ua, 'PHPUnit') => 'Test Client',
            default => 'Web Browser',
        };
        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'OS',
        };

        return "{$browser} on {$os}";
    }
}
