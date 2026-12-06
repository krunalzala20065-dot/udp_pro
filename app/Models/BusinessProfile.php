<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessProfile extends Model
{
    protected $fillable = [
        'user_id',
        'business_name',
        'tagline',
        'industry',
        'email',
        'phone',
        'website',
        'address',
        'city',
        'country',
        'tax_id',
        'currency',
        'currency_symbol',
        'default_tax_rate',
        'invoice_prefix',
        'fiscal_year_start',
        'invoice_footer_notes',
    ];

    protected function casts(): array
    {
        return [
            'default_tax_rate' => 'decimal:2',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Retrieve the primary active business profile or build a sensible fallback.
     */
    public static function current(): self
    {
        return static::first() ?? new self([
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
