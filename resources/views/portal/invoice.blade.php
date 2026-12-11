<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }} · {{ $profile->business_name }}</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}?v={{ @filemtime(public_path('css/bizpilot.css')) }}">
</head>
<body>
@php $sym = $profile->currency_symbol ?? '₹'; @endphp
<header style="background:#0f172a;color:#fff;border-bottom:3px solid var(--bp-primary);">
    <div style="max-width:960px;margin:0 auto;padding:14px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:12px;">
            <div class="bp-brand-logo">BP</div>
            <div>
                <div style="font-weight:800;">{{ $profile->business_name }}</div>
                <div style="font-size:12px;color:#94a3b8;">Client Invoice Portal</div>
            </div>
        </div>
        <a href="{{ route('portal.index') }}" class="bp-btn bp-btn-sm bp-btn-outline" style="background:transparent;color:#fff;border-color:#334155;">← Back to Storefront</a>
    </div>
</header>

<main style="max-width:960px;margin:0 auto;padding:20px 14px 40px;">
    @if(session('success'))
        <div class="bp-alert bp-alert-success">{{ session('success') }}</div>
    @endif

    <div class="bp-page-head">
        <div>
            <h1 class="bp-page-title">{{ ($profile->tax_id || $invoice->gst_type) ? 'TAX INVOICE' : 'Invoice' }} {{ $invoice->invoice_number }}</h1>
            <p class="bp-page-sub">Order {{ $invoice->sale?->sale_number }} · Status: {{ strtoupper($invoice->status) }}</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            @if($invoice->balanceDue() > 0 && $invoice->status !== 'cancelled')
                <a href="{{ route('pay.show', $invoice->ensurePaymentToken()) }}" class="bp-btn bp-btn-emerald">Pay Now (UPI QR)</a>
            @endif
            <a href="{{ route('portal.invoice.pdf', ['invoice' => $invoice->id, 'email' => $email]) }}" class="bp-btn bp-btn-primary">Download PDF Invoice</a>
        </div>
    </div>

    @if($invoice->sale)
        <div class="bp-card" style="margin-bottom:18px;">
            <div class="bp-card-head">
                <h2 class="bp-card-title">Order &amp; Delivery Tracking ({{ $invoice->sale->sale_number }})</h2>
                <span class="bp-badge bp-badge-indigo">{{ ucfirst($invoice->sale->fulfillment_status ?? 'placed') }}</span>
            </div>
            <div class="bp-card-body">
                @include('partials.order-tracking-timeline', ['sale' => $invoice->sale])
            </div>
        </div>
    @endif

    <div class="bp-card">
        <div class="bp-card-body">
            <div class="bp-grid bp-grid-2" style="margin-bottom:18px;">
                <div style="padding:14px;background:var(--bp-surface-alt);border-radius:10px;min-width:0;overflow-wrap:anywhere;">
                    <div style="font-size:11px;font-weight:700;color:var(--bp-text-muted);text-transform:uppercase;">Billed To</div>
                    <div style="font-weight:700;margin-top:4px;">{{ $invoice->customer?->name }}</div>
                    <div style="font-size:13px;color:var(--bp-text-muted);">{{ $invoice->customer?->email }} · {{ $invoice->customer?->phone }}</div>
                    @if($invoice->customer?->gstin)<div style="font-size:12px;margin-top:3px;">GSTIN: {{ $invoice->customer->gstin }}</div>@endif
                    @if($invoice->place_of_supply)<div style="font-size:12px;color:var(--bp-text-muted);">Place of Supply: {{ $invoice->place_of_supply }}</div>@endif
                </div>
                <div style="padding:14px;background:var(--bp-surface-alt);border-radius:10px;min-width:0;overflow-wrap:anywhere;">
                    <div style="font-size:11px;font-weight:700;color:var(--bp-text-muted);text-transform:uppercase;">Payment Summary</div>
                    <div style="font-size:13px;margin-top:4px;">Total: <strong>{{ $sym }}{{ number_format((float)$invoice->total_amount, 2) }}</strong></div>
                    <div style="font-size:13px;">Paid: <strong style="color:var(--bp-emerald);">{{ $sym }}{{ number_format((float)$invoice->paid_amount, 2) }}</strong></div>
                    <div style="font-size:13px;">Balance Due: <strong style="color:var(--bp-rose);">{{ $sym }}{{ number_format($invoice->balanceDue(), 2) }}</strong></div>
                    @if($profile->tax_id)<div style="font-size:12px;color:var(--bp-text-muted);margin-top:3px;">Seller GSTIN: {{ $profile->tax_id }}</div>@endif
                </div>
            </div>

            <div class="bp-table-wrap">
                <table class="bp-table">
                    <thead><tr><th>Description</th><th>HSN/SAC</th><th>Qty</th><th>Unit Price</th><th style="text-align:right;">Total</th></tr></thead>
                    <tbody>
                    @foreach($invoice->items as $item)
                        <tr>
                            <td style="font-weight:600;">{{ $item->description }}</td>
                            <td style="color:var(--bp-text-muted);">{{ $item->hsn_sac ?: $item->product?->hsn_sac ?: '—' }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $sym }}{{ number_format((float)$item->unit_price, 2) }}</td>
                            <td style="text-align:right;font-weight:700;">{{ $sym }}{{ number_format((float)$item->total_price, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div style="display:flex;justify-content:flex-end;margin-top:16px;">
                <div style="width:100%;max-width:290px;display:flex;flex-direction:column;gap:6px;font-size:13.5px;">
                    <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><strong>{{ $sym }}{{ number_format((float)$invoice->subtotal, 2) }}</strong></div>
                    @if($invoice->gst_type === 'intra_state' || (float)$invoice->cgst_amount > 0 || (float)$invoice->sgst_amount > 0)
                        <div style="display:flex;justify-content:space-between;"><span>CGST ({{ number_format((float)$invoice->tax_rate / 2, 2) }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->cgst_amount, 2) }}</span></div>
                        <div style="display:flex;justify-content:space-between;"><span>SGST ({{ number_format((float)$invoice->tax_rate / 2, 2) }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->sgst_amount, 2) }}</span></div>
                    @elseif($invoice->gst_type === 'inter_state' || (float)$invoice->igst_amount > 0)
                        <div style="display:flex;justify-content:space-between;"><span>IGST ({{ $invoice->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->igst_amount, 2) }}</span></div>
                    @else
                        <div style="display:flex;justify-content:space-between;"><span>Tax ({{ $invoice->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->tax_amount, 2) }}</span></div>
                    @endif
                    <div style="display:flex;justify-content:space-between;font-size:16px;font-weight:800;border-top:1px solid var(--bp-border);padding-top:8px;">
                        <span>Balance Due</span><span style="color:var(--bp-primary);">{{ $sym }}{{ number_format($invoice->balanceDue(), 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
