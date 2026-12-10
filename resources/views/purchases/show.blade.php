@extends('layouts.app')
@section('title', $purchase->purchase_number)

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Purchase Order {{ $purchase->purchase_number }}</h1>
        <p class="bp-page-sub">{{ $purchase->purchase_date?->format('M d, Y') }} · Supplier: {{ $purchase->supplier?->name }}</p>
    </div>
    <a href="{{ route('purchases.index') }}" class="bp-btn bp-btn-outline">← All Purchases</a>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Purchased Items</h2>
            <span class="bp-badge bp-badge-indigo">{{ strtoupper($purchase->status) }}</span>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Product</th><th>Qty</th><th>Unit Cost</th><th style="text-align:right;">Total</th></tr></thead>
                <tbody>
                @foreach($purchase->items as $item)
                    <tr>
                        <td style="font-weight:600;">{{ $item->product_name }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $sym }}{{ number_format((float)$item->unit_cost, 2) }}</td>
                        <td style="text-align:right;font-weight:600;">{{ $sym }}{{ number_format((float)$item->total_cost, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="bp-card-body" style="display:flex;justify-content:flex-end;">
            <div style="width:260px;display:flex;flex-direction:column;gap:8px;">
                <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><strong>{{ $sym }}{{ number_format((float)$purchase->subtotal, 2) }}</strong></div>
                <div style="display:flex;justify-content:space-between;"><span>Tax ({{ $purchase->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$purchase->tax_amount, 2) }}</span></div>
                <div style="display:flex;justify-content:space-between;font-size:17px;font-weight:800;border-top:1px solid var(--bp-border);padding-top:8px;">
                    <span>Total</span><span>{{ $sym }}{{ number_format((float)$purchase->total_amount, 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Receiving & Stock Sync</h2></div>
        <div class="bp-card-body">
            <p style="font-size:13px;color:var(--bp-text-muted);margin-top:0;">
                Marking an order <strong>Received</strong> adds items into inventory. Cancelling a received order reverses stock.
            </p>
            <form method="POST" action="{{ route('purchases.update-status', $purchase) }}" style="display:flex;flex-direction:column;gap:10px;">
                @csrf @method('PATCH')
                <select name="status" class="bp-select">
                    @foreach(['ordered', 'received', 'cancelled'] as $st)
                        <option value="{{ $st }}" @selected($purchase->status === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="bp-btn bp-btn-primary">Update Status</button>
            </form>
        </div>
    </div>
</div>
@endsection
