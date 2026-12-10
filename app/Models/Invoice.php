<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Invoice extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id',
        'invoice_number',
        'sale_id',
        'customer_id',
        'user_id',
        'issue_date',
        'due_date',
        'status',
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
        'paid_amount',
        'notes',
        'payment_token',
        'payment_link_viewed_at',
        'upi_utr_submitted',
        'emailed_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $invoice) {
            if (empty($invoice->payment_token)) {
                $invoice->payment_token = Str::random(32);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'payment_link_viewed_at' => 'datetime',
            'emailed_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function ensurePaymentToken(): string
    {
        if (empty($this->payment_token)) {
            $this->payment_token = Str::random(32);
            $this->save();
        }

        return $this->payment_token;
    }

    public function balanceDue(): float
    {
        return max(0, round((float) $this->total_amount - (float) $this->paid_amount, 2));
    }

    public function refreshPaymentStatus(): void
    {
        $paid = (float) $this->payments()->where('status', 'completed')->sum('amount');
        $this->paid_amount = min($paid, (float) $this->total_amount);

        if ($this->status !== 'cancelled') {
            if ($this->paid_amount >= (float) $this->total_amount && (float) $this->total_amount > 0) {
                $this->status = 'paid';
            } elseif ($this->paid_amount > 0) {
                $this->status = 'partial';
            } elseif ($this->due_date && $this->due_date->isPast()) {
                $this->status = 'overdue';
            } else {
                $this->status = 'unpaid';
            }
        }

        $this->save();
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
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
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
