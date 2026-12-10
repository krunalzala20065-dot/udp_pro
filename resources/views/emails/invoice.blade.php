<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
</head>
<body style="font-family:Arial,Helvetica,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:24px;">
@php $sym = $profile->currency_symbol ?: '₹'; @endphp
<div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
    <div style="background:#0f172a;color:#ffffff;padding:20px 24px;">
        <div style="font-size:18px;font-weight:700;">{{ $profile->business_name }}</div>
        @if($profile->tax_id)
            <div style="font-size:12px;color:#cbd5e1;margin-top:4px;">GSTIN: {{ $profile->tax_id }}</div>
        @endif
    </div>
    <div style="padding:24px;">
        <p style="margin-top:0;">Hello <strong>{{ $invoice->customer?->name ?? 'Customer' }}</strong>,</p>
        <p>Please find attached your PDF invoice <strong>#{{ $invoice->invoice_number }}</strong>.</p>

        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin:18px 0;">
            <div><strong>Issue Date:</strong> {{ $invoice->issue_date?->format('d M Y') }}</div>
            <div><strong>Due Date:</strong> {{ $invoice->due_date?->format('d M Y') }}</div>
            <div><strong>Total Amount:</strong> {{ $sym }}{{ number_format((float) $invoice->total_amount, 2) }}</div>
            <div style="font-size:16px;margin-top:6px;"><strong>Balance Due:</strong> {{ $sym }}{{ number_format($invoice->balanceDue(), 2) }}</div>
            @if($profile->upi_id)
                <div style="margin-top:6px;"><strong>Pay via UPI ID:</strong> {{ $profile->upi_id }}</div>
            @endif
        </div>

        <p style="text-align:center;margin:24px 0;">
            <a href="{{ $payUrl }}" style="display:inline-block;background:#4f46e5;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:8px;">
                View Invoice &amp; Pay via UPI QR
            </a>
        </p>

        <p style="font-size:12px;color:#64748b;">Or copy this link: <a href="{{ $payUrl }}">{{ $payUrl }}</a></p>
    </div>
</div>
</body>
</html>
