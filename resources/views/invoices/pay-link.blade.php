<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Invoice {{ $invoice->invoice_number }} · {{ $profile->business_name }}</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}?v={{ @filemtime(public_path('css/bizpilot.css')) }}">
</head>
<body style="background:var(--bp-bg);margin:0;padding:16px 12px 36px;">
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<div style="max-width:920px;margin:0 auto;">
    @if(session('success'))
        <div class="bp-alert bp-alert-success" style="margin-bottom:16px;">{{ session('success') }}</div>
    @endif
    @if(session('error') || $errors->any())
        <div class="bp-alert bp-alert-danger" style="margin-bottom:16px;">{{ session('error') ?? $errors->first() }}</div>
    @endif

    <div class="bp-grid bp-grid-sidebar" style="align-items:start;">
        <!-- Invoice Summary Card -->
        <div class="bp-card">
            <div class="bp-card-body">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;padding-bottom:18px;border-bottom:1px solid var(--bp-border);">
                    <div>
                        <div style="font-size:20px;font-weight:800;">{{ $profile->business_name }}</div>
                        <div style="font-size:13px;color:var(--bp-text-muted);">{{ $profile->address }}{{ $profile->city ? ', '.$profile->city : '' }}{{ $profile->state ? ', '.$profile->state : '' }}</div>
                        @if($profile->tax_id)<div style="font-size:12px;font-weight:700;margin-top:3px;">GSTIN: {{ $profile->tax_id }}</div>@endif
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:20px;font-weight:800;color:var(--bp-primary);">TAX INVOICE</div>
                        <div style="font-weight:700;">#{{ $invoice->invoice_number }}</div>
                        <span class="bp-badge {{ $invoice->status === 'paid' ? 'bp-badge-emerald' : 'bp-badge-amber' }}" style="margin-top:4px;">{{ strtoupper($invoice->status) }}</span>
                    </div>
                </div>

                <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;margin:16px 0;font-size:13px;">
                    <div>
                        <div style="font-size:11px;font-weight:700;color:var(--bp-text-muted);text-transform:uppercase;">Billed To</div>
                        <div style="font-weight:700;">{{ $invoice->customer?->name }}</div>
                        @if($invoice->customer?->company)<div style="color:var(--bp-text-muted);">{{ $invoice->customer->company }}</div>@endif
                        @if($invoice->customer?->gstin)<div>GSTIN: {{ $invoice->customer->gstin }}</div>@endif
                        @if($invoice->place_of_supply)<div>Place of Supply: {{ $invoice->place_of_supply }}</div>@endif
                    </div>
                    <div style="text-align:right;">
                        <div>Issued: <strong>{{ $invoice->issue_date?->format('d M Y') }}</strong></div>
                        <div>Due Date: <strong>{{ $invoice->due_date?->format('d M Y') }}</strong></div>
                        <div style="margin-top:6px;"><a href="{{ route('pay.pdf', $invoice->payment_token) }}" class="bp-btn bp-btn-sm bp-btn-outline">Download PDF Invoice</a></div>
                    </div>
                </div>

                <div class="bp-table-wrap">
                    <table class="bp-table">
                        <thead><tr><th>Description</th><th>HSN/SAC</th><th>Qty</th><th>Rate</th><th style="text-align:right;">Total</th></tr></thead>
                        <tbody>
                        @foreach($invoice->items as $item)
                            <tr>
                                <td style="font-weight:600;">{{ $item->description }}</td>
                                <td>{{ $item->hsn_sac ?: '—' }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ $sym }}{{ number_format((float)$item->unit_price, 2) }}</td>
                                <td style="text-align:right;font-weight:600;">{{ $sym }}{{ number_format((float)$item->total_price, 2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;justify-content:flex-end;margin-top:16px;">
                    <div style="width:100%;max-width:290px;display:flex;flex-direction:column;gap:6px;font-size:14px;">
                        <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><strong>{{ $sym }}{{ number_format((float)$invoice->subtotal, 2) }}</strong></div>
                        @if($invoice->gst_type === 'intra_state' || (float)$invoice->cgst_amount > 0 || (float)$invoice->sgst_amount > 0)
                            <div style="display:flex;justify-content:space-between;"><span>CGST ({{ number_format((float)$invoice->tax_rate / 2, 2) }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->cgst_amount, 2) }}</span></div>
                            <div style="display:flex;justify-content:space-between;"><span>SGST ({{ number_format((float)$invoice->tax_rate / 2, 2) }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->sgst_amount, 2) }}</span></div>
                        @elseif($invoice->gst_type === 'inter_state' || (float)$invoice->igst_amount > 0)
                            <div style="display:flex;justify-content:space-between;"><span>IGST ({{ $invoice->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->igst_amount, 2) }}</span></div>
                        @else
                            <div style="display:flex;justify-content:space-between;"><span>Tax ({{ $invoice->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->tax_amount, 2) }}</span></div>
                        @endif
                        <div style="display:flex;justify-content:space-between;font-size:17px;font-weight:800;border-top:1px solid var(--bp-border);padding-top:8px;">
                            <span>Balance Due</span><span style="color:var(--bp-primary);">{{ $sym }}{{ number_format($invoice->balanceDue(), 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- UPI Scan & Confirm Payment Card -->
        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Pay Now via UPI</h2></div>
            <div class="bp-card-body" style="text-align:center;">
                @if($invoice->balanceDue() <= 0)
                    <div class="bp-alert bp-alert-success">This invoice is fully paid. Thank you!</div>
                    @if($invoice->upi_utr_submitted)
                        <p style="font-size:12px;color:var(--bp-text-muted);margin-top:8px;">Latest UTR: <strong>{{ $invoice->upi_utr_submitted }}</strong></p>
                    @endif
                @else
                    <div style="display:inline-block;padding:10px;background:#fff;border:1px solid var(--bp-border);border-radius:12px;">
                        @if($profile->upi_qr_image)
                            <img src="{{ asset($profile->upi_qr_image) }}" alt="Scan to pay with any UPI app" style="width:210px;height:210px;object-fit:contain;display:block;border-radius:8px;">
                        @else
                            {!! $qrSvg !!}
                        @endif
                    </div>
                    <div style="margin-top:10px;font-size:13px;">
                        <strong>Amount Due: {{ $sym }}{{ number_format($invoice->balanceDue(), 2) }}</strong>
                        @if($profile->upi_id)
                            <div style="color:var(--bp-text-muted);margin-top:4px;">UPI ID: <strong>{{ $profile->upi_id }}</strong></div>
                        @endif
                    </div>
                    @if($upiUri)
                        <a href="{{ $upiUri }}" class="bp-btn bp-btn-primary" style="width:100%;margin-top:12px;">Pay Now with UPI App</a>
                    @endif

                    <form method="POST" action="{{ route('pay.confirm', $invoice->payment_token) }}" style="margin-top:18px;padding-top:16px;border-top:1px solid var(--bp-border);text-align:left;display:flex;flex-direction:column;gap:10px;">
                        @csrf
                        <div style="font-size:13px;font-weight:700;">Already Paid via UPI? Submit UTR</div>
                        <div>
                            <label class="bp-label">Amount Paid ({{ $sym }}) *</label>
                            <input type="number" step="0.01" min="0.01" max="{{ $invoice->balanceDue() }}" name="amount" value="{{ number_format($invoice->balanceDue(), 2, '.', '') }}" class="bp-input" required>
                        </div>
                        <div>
                            <label class="bp-label">UPI Reference / UTR Number *</label>
                            <input type="text" name="upi_reference" placeholder="e.g. 432198765432" class="bp-input" required>
                        </div>
                        <button type="submit" class="bp-btn bp-btn-emerald" style="width:100%;">Confirm Payment</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
</body>
</html>
