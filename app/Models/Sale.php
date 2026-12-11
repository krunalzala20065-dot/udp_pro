<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id',
        'sale_number',
        'customer_id',
        'user_id',
        'sale_date',
        'status',
        'fulfillment_status',
        'courier_name',
        'tracking_number',
        'estimated_delivery_date',
        'packed_at',
        'shipped_at',
        'delivered_at',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'gst_type',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'place_of_supply',
        'discount_amount',
        'total_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'estimated_delivery_date' => 'date',
            'packed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function fulfillmentStepIndex(): int
    {
        if ($this->status === 'cancelled' || $this->fulfillment_status === 'cancelled') {
            return 0;
        }

        return match ($this->fulfillment_status ?? 'placed') {
            'packed' => 2,
            'shipped' => 3,
            'delivered' => 4,
            default => 1,
        };
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }
}
