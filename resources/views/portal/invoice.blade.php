<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }} · {{ $profile->business_name }}</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}">
</head>
<body>
@php $sym = $profile->currency_symbol ?? '₹'; @endphp
<header style="background:#0f172a;color:#fff;border-bottom:3px solid var(--bp-primary);">
    <div style="max-width:960px;margin:0 auto;padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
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

<main style="max-width:960px;margin:0 auto;padding:28px 24px;">
    @if(session('success'))
        <div class="bp-alert bp-alert-success">{{ session('success') }}</div>
    @endif

    <div class="bp-page-head">
        <div>
            <h1 class="bp-page-title">Invoice {{ $invoice->invoice_number }}</h1>
            <p class="bp-page-sub">Order {{ $invoice->sale?->sale_number }} · Status: {{ strtoupper($invoice->status) }}</p>
        </div>
        <div style="display:flex;gap:10px;">
            <a href="{{ route('portal.invoice.pdf', ['invoice' => $invoice->id, 'email' => $email]) }}" class="bp-btn bp-btn-primary">Download PDF Invoice</a>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:18px;">
                <div style="padding:14px;background:var(--bp-surface-alt);border-radius:10px;">
                    <div style="font-size:11px;font-weight:700;color:var(--bp-text-muted);text-transform:uppercase;">Billed To</div>
                    <div style="font-weight:700;margin-top:4px;">{{ $invoice->customer?->name }}</div>
                    <div style="font-size:13px;color:var(--bp-text-muted);">{{ $invoice->customer?->email }} · {{ $invoice->customer?->phone }}</div>
                </div>
                <div style="padding:14px;background:var(--bp-surface-alt);border-radius:10px;">
                    <div style="font-size:11px;font-weight:700;color:var(--bp-text-muted);text-transform:uppercase;">Payment Summary</div>
                    <div style="font-size:13px;margin-top:4px;">Total: <strong>{{ $sym }}{{ number_format((float)$invoice->total_amount, 2) }}</strong></div>
                    <div style="font-size:13px;">Paid: <strong style="color:var(--bp-emerald);">{{ $sym }}{{ number_format((float)$invoice->paid_amount, 2) }}</strong></div>
                    <div style="font-size:13px;">Balance Due: <strong style="color:var(--bp-rose);">{{ $sym }}{{ number_format($invoice->balanceDue(), 2) }}</strong></div>
                </div>
            </div>

            <div class="bp-table-wrap">
                <table class="bp-table">
                    <thead><tr><th>Description</th><th>Qty</th><th>Unit Price</th><th style="text-align:right;">Total</th></tr></thead>
                    <tbody>
                    @foreach($invoice->items as $item)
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
    </div>
</main>
</body>
</html>
