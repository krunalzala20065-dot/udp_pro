@extends('layouts.user')
@section('title', 'Download Center')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Download Center</h1>
        <p class="bp-page-sub">Download formatted GST Invoice PDFs, your Account Statement PDF, or Excel CSV order exports</p>
    </div>
    <div class="bp-mobile-action-row">
        <a href="{{ route('user.downloads.statement-pdf') }}" class="bp-btn bp-btn-sm bp-btn-primary">Account Statement (PDF)</a>
        <a href="{{ route('user.downloads.orders-csv') }}" class="bp-btn bp-btn-sm bp-btn-soft">Export Orders (Excel / CSV)</a>
    </div>
</div>

<div class="bp-grid bp-grid-2">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">My GST Invoice PDFs</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Invoice #</th><th>Date</th><th>Status</th><th style="text-align:right;">Download</th></tr></thead>
                <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td style="font-weight:700;">{{ $inv->invoice_number }}</td>
                        <td>{{ $inv->issue_date?->format('M d, Y') }}</td>
                        <td><span class="bp-badge {{ $inv->status === 'paid' ? 'bp-badge-emerald' : 'bp-badge-amber' }}">{{ strtoupper($inv->status) }}</span></td>
                        <td style="text-align:right;white-space:nowrap;">
                            <a href="{{ route('portal.lookup', ['invoice_number' => $inv->invoice_number, 'email' => $user->email]) }}" class="bp-btn bp-btn-sm bp-btn-outline">View</a>
                            <a href="{{ route('portal.invoice.pdf', ['invoice' => $inv->id, 'email' => $user->email]) }}" class="bp-btn bp-btn-sm bp-btn-emerald">Download PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No invoice PDFs available yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">User Guides &amp; Account Exports</h2></div>
        <div class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @forelse($guides as $guide)
                <div style="padding-bottom:10px;border-bottom:1px solid var(--bp-border);">
                    <div style="font-weight:700;">{{ $guide->title }}</div>
                    <div style="font-size:12.5px;color:var(--bp-text-muted);">{{ $guide->summary ?: \Illuminate\Support\Str::limit($guide->body, 110) }}</div>
                </div>
            @empty
                <div style="font-size:13.5px;color:var(--bp-text-muted);">Visit the <a href="{{ route('user.help') }}">Help Center</a> for interactive FAQs &amp; Tutorials.</div>
            @endforelse

            <div style="padding:12px 14px;border-radius:10px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:4px;">
                <div>
                    <div style="font-weight:700;font-size:13px;">Raw Data Archive (Developer JSON)</div>
                    <div style="font-size:12px;color:var(--bp-text-muted);">Machine-readable GDPR JSON backup of your account</div>
                </div>
                <a href="{{ route('user.profile.export-data') }}" class="bp-btn bp-btn-sm bp-btn-outline">JSON Export</a>
            </div>
        </div>
    </div>
</div>
@endsection
