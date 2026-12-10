<?php

namespace App\Models;

use App\Services\PermissionService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
        'is_super_admin',
        'current_business_id',
        'status',
        'is_verified',
        'preferred_theme',
        'preferred_language',
        'notification_preferences',
        'privacy_settings',
        'phone',
        'job_title',
        'avatar_color',
        'avatar_path',
        'last_login_at',
        'deactivated_at',
        'suspended_at',
        'last_login_ip',
        'last_login_user_agent',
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
            'deactivated_at' => 'datetime',
            'suspended_at' => 'datetime',
            'is_super_admin' => 'boolean',
            'is_verified' => 'boolean',
            'notification_preferences' => 'array',
            'privacy_settings' => 'array',
            'password' => 'hashed',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || $this->isSuperAdmin();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        return PermissionService::userHasPermission($this->role, $this->isSuperAdmin(), $permissionSlug);
    }

    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(BusinessProfile::class, 'business_user', 'user_id', 'business_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function currentBusiness(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class, 'current_business_id');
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
        return $this->status === 'active' && $this->suspended_at === null && $this->deactivated_at === null;
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function deletionRequests(): HasMany
    {
        return $this->hasMany(AccountDeletionRequest::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(UserFavorite::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class);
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
