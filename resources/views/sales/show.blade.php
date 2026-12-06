@extends('layouts.app')
@section('title', $sale->sale_number)

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Sales Order {{ $sale->sale_number }}</h1>
        <p class="bp-page-sub">{{ $sale->sale_date?->format('M d, Y') }} · Customer: {{ $sale->customer?->name }}</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        @if($sale->invoice)
            <a href="{{ route('invoices.show', $sale->invoice) }}" class="bp-btn bp-btn-emerald">View Invoice ({{ $sale->invoice->invoice_number }})</a>
        @elseif($sale->status !== 'cancelled')
            <form method="POST" action="{{ route('sales.generate-invoice', $sale) }}">
                @csrf
                <button type="submit" class="bp-btn bp-btn-primary">Generate Invoice</button>
            </form>
        @endif
        <a href="{{ route('sales.index') }}" class="bp-btn bp-btn-outline">← All Sales</a>
    </div>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Order Line Items</h2>
            <span class="bp-badge bp-badge-indigo">{{ strtoupper($sale->status) }}</span>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th style="text-align:right;">Total</th></tr></thead>
                <tbody>
                @foreach($sale->items as $item)
                    <tr>
                        <td style="font-weight:600;">{{ $item->product_name }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $sym }}{{ number_format((float)$item->unit_price, 2) }}</td>
                        <td style="text-align:right;font-weight:600;">{{ $sym }}{{ number_format((float)$item->total_price, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="bp-card-body" style="display:flex;justify-content:flex-end;">
            <div style="width:260px;display:flex;flex-direction:column;gap:8px;">
                <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><strong>{{ $sym }}{{ number_format((float)$sale->subtotal, 2) }}</strong></div>
                <div style="display:flex;justify-content:space-between;"><span>Discount</span><span>-{{ $sym }}{{ number_format((float)$sale->discount_amount, 2) }}</span></div>
                <div style="display:flex;justify-content:space-between;"><span>Tax ({{ $sale->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$sale->tax_amount, 2) }}</span></div>
                <div style="display:flex;justify-content:space-between;font-size:17px;font-weight:800;border-top:1px solid var(--bp-border);padding-top:8px;">
                    <span>Total</span><span>{{ $sym }}{{ number_format((float)$sale->total_amount, 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Order Lifecycle</h2></div>
        <div class="bp-card-body">
            <p style="font-size:13px;color:var(--bp-text-muted);margin-top:0;">
                Updating status to <strong>Cancelled</strong> automatically restores product stock back into inventory.
            </p>
            <form method="POST" action="{{ route('sales.update-status', $sale) }}" style="display:flex;flex-direction:column;gap:10px;">
                @csrf @method('PATCH')
                <select name="status" class="bp-select">
                    @foreach(['pending', 'confirmed', 'completed', 'cancelled'] as $st)
                        <option value="{{ $st }}" @selected($sale->status === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="bp-btn bp-btn-primary">Update Status</button>
            </form>
        </div>
    </div>
</div>
@endsection
