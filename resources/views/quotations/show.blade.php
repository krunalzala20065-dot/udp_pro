@extends('layouts.app')
@section('title', 'Quotation ' . $quotation->quote_number)

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">{{ $quotation->quote_number }}</h1>
        <p class="bp-page-sub">
            Customer: {{ $quotation->customer?->name }} · Quote Date: {{ $quotation->quote_date?->format('M d, Y') }}
            @if($quotation->valid_until) · Valid Until: {{ $quotation->valid_until->format('M d, Y') }} @endif
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        @if($quotation->status !== 'converted')
            <form method="POST" action="{{ route('quotations.convert', $quotation) }}" onsubmit="return confirm('Convert this quotation into a Sales Order & Invoice now?')">
                @csrf
                <button type="submit" class="bp-btn bp-btn-emerald">Convert to Sale & Invoice →</button>
            </form>
        @elseif($quotation->convertedSale)
            <a href="{{ route('sales.show', $quotation->convertedSale) }}" class="bp-btn bp-btn-primary">View Sale {{ $quotation->convertedSale->sale_number }}</a>
        @endif
        <a href="{{ \App\Services\UpiPaymentService::whatsappQuotationUrl($quotation, $businessProfile, route('quotations.show', $quotation)) }}" target="_blank" rel="noopener" class="bp-btn bp-btn-emerald">Send WhatsApp</a>
        <button type="button" onclick="window.print()" class="bp-btn bp-btn-outline">Print Quote</button>
        <a href="{{ route('quotations.index') }}" class="bp-btn bp-btn-soft">← Back</a>
    </div>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Quoted Items</h2>
            <span class="bp-badge bp-badge-indigo">{{ strtoupper($quotation->status) }}</span>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Description</th><th>Qty</th><th>Unit Price</th><th style="text-align:right;">Total</th></tr></thead>
                <tbody>
                @foreach($quotation->items as $item)
                    <tr>
                        <td style="font-weight:600;">{{ $item->description }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $sym }}{{ number_format((float)$item->unit_price, 2) }}</td>
                        <td style="text-align:right;font-weight:700;">{{ $sym }}{{ number_format((float)$item->total_price, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card" style="height:fit-content;">
        <div class="bp-card-head"><h2 class="bp-card-title">Quote Summary</h2></div>
        <div class="bp-card-body" style="display:flex;flex-direction:column;gap:10px;">
            <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><strong>{{ $sym }}{{ number_format((float)$quotation->subtotal, 2) }}</strong></div>
            <div style="display:flex;justify-content:space-between;"><span>Discount</span><span>-{{ $sym }}{{ number_format((float)$quotation->discount_amount, 2) }}</span></div>
            <div style="display:flex;justify-content:space-between;"><span>Tax ({{ $quotation->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$quotation->tax_amount, 2) }}</span></div>
            <hr style="border:none;border-top:1px solid var(--bp-border);">
            <div style="display:flex;justify-content:space-between;font-size:18px;font-weight:800;">
                <span>Total</span>
                <span style="color:var(--bp-primary);">{{ $sym }}{{ number_format((float)$quotation->total_amount, 2) }}</span>
            </div>

            @if($quotation->notes)
                <div style="font-size:12.5px;color:var(--bp-text-muted);padding:10px;background:var(--bp-surface-alt);border-radius:8px;margin-top:6px;">
                    {{ $quotation->notes }}
                </div>
            @endif

            @if($quotation->status !== 'converted')
                <form method="POST" action="{{ route('quotations.update-status', $quotation) }}" style="margin-top:10px;display:flex;gap:8px;">
                    @csrf @method('PATCH')
                    <select name="status" class="bp-select">
                        @foreach(['draft', 'sent', 'accepted', 'declined'] as $st)
                            <option value="{{ $st }}" @selected($quotation->status === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="bp-btn bp-btn-soft">Update</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
