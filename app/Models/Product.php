<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'sku',
        'name',
        'category',
        'description',
        'unit',
        'cost_price',
        'selling_price',
        'stock_quantity',
        'low_stock_threshold',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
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
}
