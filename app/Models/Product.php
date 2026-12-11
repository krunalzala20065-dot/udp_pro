<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id',
        'sku',
        'type',
        'name',
        'category',
        'brand',
        'hsn_sac',
        'description',
        'highlights',
        'image_path',
        'unit',
        'cost_price',
        'selling_price',
        'gst_rate',
        'warranty_months',
        'stock_quantity',
        'low_stock_threshold',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'gst_rate' => 'decimal:2',
            'warranty_months' => 'integer',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    /**
     * Parse structured product highlight bullets for modal & spec display.
     *
     * @return array<int, string>
     */
    public function highlightList(): array
    {
        if (! $this->highlights) {
            return [];
        }

        $items = preg_split('/[\r\n|]+/', (string) $this->highlights) ?: [];

        return array_values(array_filter(array_map('trim', $items)));
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? asset($this->image_path) : null;
    }

    public function isLowStock(): bool
    {
        return $this->status === 'active' && $this->stock_quantity <= $this->low_stock_threshold;
    }

    public function marginPercentage(): float
    {
        if ((float) $this->selling_price <= 0) {
            return 0.0;
        }

        return round((((float) $this->selling_price - (float) $this->cost_price) / (float) $this->selling_price) * 100, 1);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->where('is_approved', true)->latest();
    }
}
