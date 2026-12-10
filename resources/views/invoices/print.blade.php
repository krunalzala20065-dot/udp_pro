<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 36px; }
        .head { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 16px; margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #0f172a; color: #fff; padding: 10px; text-align: left; font-size: 13px; }
        td { padding: 10px; border-bottom: 1px solid #e2e8f0; font-size: 13px; }
        .right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
@php $sym = $profile->currency_symbol ?? '₹'; @endphp
<div class="no-print" style="margin-bottom:18px;">
    <button onclick="window.print()" style="padding:8px 16px;background:#4f46e5;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:600;">Print / Save as PDF</button>
</div>
<div class="head">
    <div>
        <h2 style="margin:0;">{{ $profile->business_name }}</h2>
        <div style="font-size:13px;color:#475569;">{{ $profile->address }}, {{ $profile->city }}{{ $profile->state ? ', '.$profile->state : '' }}{{ $profile->state_code ? ' ('.$profile->state_code.')' : '' }}</div>
        <div style="font-size:13px;color:#475569;">{{ $profile->email }} · {{ $profile->phone }}</div>
        @if($profile->tax_id)<div style="font-size:12px;font-weight:700;color:#0f172a;">GSTIN: {{ $profile->tax_id }}</div>@endif
    </div>
    <div class="right">
        <h1 style="margin:0;color:#4f46e5;">{{ ($profile->tax_id || $invoice->gst_type) ? 'TAX INVOICE' : 'INVOICE' }}</h1>
        <div><strong>#{{ $invoice->invoice_number }}</strong></div>
        <div style="font-size:13px;">Issued: {{ $invoice->issue_date?->format('M d, Y') }} | Due: {{ $invoice->due_date?->format('M d, Y') }}</div>
    </div>
</div>
<div>
    <strong>Bill To:</strong> {{ $invoice->customer?->name }} ({{ $invoice->customer?->company }}) — {{ $invoice->customer?->email }}
    @if($invoice->customer?->gstin) | <strong>GSTIN:</strong> {{ $invoice->customer->gstin }} @endif
    @if($invoice->place_of_supply || $invoice->customer?->state) | <strong>Place of Supply:</strong> {{ $invoice->place_of_supply ?: $invoice->customer?->state }} @endif
</div>
<table>
    <thead><tr><th>Description</th><th>HSN/SAC</th><th class="right">Qty</th><th class="right">Unit Price</th><th class="right">Total</th></tr></thead>
    <tbody>
    @foreach($invoice->items as $item)
        <tr>
            <td>{{ $item->description }}</td>
            <td>{{ $item->hsn_sac ?: $item->product?->hsn_sac ?: '—' }}</td>
            <td class="right">{{ $item->quantity }}</td>
            <td class="right">{{ $sym }}{{ number_format((float)$item->unit_price, 2) }}</td>
            <td class="right">{{ $sym }}{{ number_format((float)$item->total_price, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<div style="display:flex;justify-content:space-between;align-items:flex-start;margin-top:20px;gap:20px;flex-wrap:wrap;">
    <div style="min-width:180px;">
        @if(($profile->upi_qr_image || !empty($qrSvg)) && $invoice->balanceDue() > 0)
            <div style="display:inline-flex;align-items:center;gap:12px;padding:10px;border:1px solid #cbd5e1;border-radius:8px;">
                <div>
                    @if($profile->upi_qr_image)
                        <img src="{{ asset($profile->upi_qr_image) }}" alt="Scan to pay with any UPI app" style="width:120px;height:120px;object-fit:contain;display:block;border-radius:6px;">
                    @else
                        {!! $qrSvg !!}
                    @endif
                </div>
                <div style="font-size:12px;">
                    <div style="font-weight:700;color:#0f172a;">Scan &amp; Pay via UPI</div>
                    @if($profile->upi_id)<div style="color:#475569;margin-top:2px;">{{ $profile->upi_id }}</div>@endif
                    <div style="font-weight:700;color:#4f46e5;margin-top:4px;">{{ $sym }}{{ number_format($invoice->balanceDue(), 2) }}</div>
                </div>
            </div>
        @endif
    </div>
    <div style="width:280px;margin-left:auto;font-size:14px;">
        <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Subtotal</span><strong>{{ $sym }}{{ number_format((float)$invoice->subtotal, 2) }}</strong></div>
        @if($invoice->gst_type === 'intra_state' || (float)$invoice->cgst_amount > 0 || (float)$invoice->sgst_amount > 0)
            <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>CGST ({{ number_format((float)$invoice->tax_rate / 2, 2) }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->cgst_amount, 2) }}</span></div>
            <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>SGST ({{ number_format((float)$invoice->tax_rate / 2, 2) }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->sgst_amount, 2) }}</span></div>
        @elseif($invoice->gst_type === 'inter_state' || (float)$invoice->igst_amount > 0)
            <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>IGST ({{ $invoice->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->igst_amount, 2) }}</span></div>
        @else
            <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Tax ({{ $invoice->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->tax_amount, 2) }}</span></div>
        @endif
        <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Discount</span><span>-{{ $sym }}{{ number_format((float)$invoice->discount_amount, 2) }}</span></div>
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-top:2px solid #0f172a;font-size:16px;"><strong>Total</strong><strong>{{ $sym }}{{ number_format((float)$invoice->total_amount, 2) }}</strong></div>
        <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Balance Due</span><strong>{{ $sym }}{{ number_format($invoice->balanceDue(), 2) }}</strong></div>
    </div>
</div>
</body>
</html>
