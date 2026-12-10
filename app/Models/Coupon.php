<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Coupon extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id',
        'code',
        'description',
        'discount_type',
        'discount_value',
        'min_order_amount',
        'max_uses',
        'used_count',
        'expires_at',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Validate if the coupon can be applied to a given order subtotal.
     *
     * @return array{valid: bool, message: string}
     */
    public function validateForSubtotal(float $subtotal): array
    {
        if (! $this->is_active) {
            return ['valid' => false, 'message' => 'This coupon code is currently inactive.'];
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return ['valid' => false, 'message' => 'This coupon code has expired.'];
        }

        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return ['valid' => false, 'message' => 'This coupon has reached its maximum usage limit.'];
        }

        if ($subtotal < (float) $this->min_order_amount) {
            return [
                'valid' => false,
                'message' => 'Minimum order subtotal of '.number_format((float) $this->min_order_amount, 2).' is required for this coupon.',
            ];
        }

        return ['valid' => true, 'message' => 'Coupon applied successfully.'];
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        $discount = $this->discount_type === 'percent'
            ? round($subtotal * ((float) $this->discount_value / 100), 2)
            : round((float) $this->discount_value, 2);

        return min($discount, $subtotal);
    }
}
