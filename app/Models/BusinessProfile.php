<?php

namespace App\Models;

use App\Services\BusinessContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class BusinessProfile extends Model
{
    protected $fillable = [
        'user_id',
        'business_name',
        'slug',
        'tagline',
        'industry',
        'email',
        'phone',
        'website',
        'logo_path',
        'favicon_path',
        'brand_primary_color',
        'address',
        'city',
        'state',
        'state_code',
        'country',
        'tax_id',
        'upi_id',
        'upi_name',
        'upi_qr_image',
        'currency',
        'currency_symbol',
        'default_tax_rate',
        'invoice_prefix',
        'fiscal_year_start',
        'invoice_footer_notes',
        'support_categories_config',
        'inquiry_categories_config',
        'security_settings',
        'mail_settings',
        'whatsapp_settings',
        'ai_settings',
        'status',
        'maintenance_mode',
        'app_version',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $profile) {
            if (empty($profile->slug)) {
                $base = Str::slug($profile->business_name) ?: 'business';
                $profile->slug = $base.'-'.strtolower(Str::random(4));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'default_tax_rate' => 'decimal:2',
            'maintenance_mode' => 'boolean',
            'support_categories_config' => 'array',
            'inquiry_categories_config' => 'array',
            'security_settings' => 'array',
            'mail_settings' => 'array',
            'whatsapp_settings' => 'array',
            'ai_settings' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'business_user', 'business_id', 'user_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Retrieve the active business profile for the current context or build a sensible fallback.
     */
    public static function current(): self
    {
        return BusinessContext::activeBusiness() ?? static::first() ?? new self([
            'business_name' => 'BizPilot Technologies',
            'tagline' => 'AI-Powered Business Operations',
            'currency' => 'INR',
            'currency_symbol' => '₹',
            'default_tax_rate' => 10.00,
            'invoice_prefix' => 'INV-',
            'fiscal_year_start' => 'January',
        ]);
    }
}
