<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['admin', 'manager', 'staff', 'user'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'phone',
        'job_title',
        'avatar_color',
        'avatar_path',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isPortalUser(): bool
    {
        return $this->role === 'user';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        if (str_starts_with($this->avatar_path, 'preset:')) {
            return null;
        }

        return asset($this->avatar_path);
    }

    public function avatarPresetEmoji(): ?string
    {
        if (! $this->avatar_path || ! str_starts_with($this->avatar_path, 'preset:')) {
            return null;
        }

        return match ($this->avatar_path) {
            'preset:rocket' => '🚀',
            'preset:briefcase' => '💼',
            'preset:crown' => '👑',
            'preset:fox' => '🦊',
            'preset:owl' => '🦉',
            'preset:star' => '⭐',
            'preset:gem' => '💎',
            'preset:spark' => '⚡',
            default => '👤',
        };
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = array_map(fn ($p) => strtoupper(substr($p, 0, 1)), array_slice($parts, 0, 2));

        return implode('', $letters) ?: 'U';
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function aiConversations(): HasMany
    {
        return $this->hasMany(AiConversation::class);
    }
}
