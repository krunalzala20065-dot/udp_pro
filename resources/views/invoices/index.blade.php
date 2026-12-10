@extends('layouts.app')
@section('title', 'Billing & Invoices')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Smart Billing & PDF Invoices</h1>
        <p class="bp-page-sub">Issue invoices, download real PDF documents, and monitor payment status</p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="{{ route('data-transfer.export', ['entity' => 'invoices', 'format' => 'csv']) }}" class="bp-btn bp-btn-outline">Export CSV</a>
        <a href="{{ route('invoices.create') }}" class="bp-btn bp-btn-primary">+ Create Invoice</a>
    </div>
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:18px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Total Billed</div><div class="bp-kpi-val">{{ $sym }}{{ number_format($summary['total_billed'], 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Total Collected</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $sym }}{{ number_format($summary['total_paid'], 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Outstanding Balance</div><div class="bp-kpi-val" style="color:var(--bp-amber);">{{ $sym }}{{ number_format($summary['outstanding'], 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Overdue Invoices</div><div class="bp-kpi-val" style="color:var(--bp-rose);">{{ $summary['overdue_count'] }}</div></div></div>
</div>

<div class="bp-card">
    <form method="GET" action="{{ route('invoices.index') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search invoice # or customer..." class="bp-input" style="max-width:260px;">
        <select name="status" class="bp-select" style="max-width:160px;">
            <option value="">All Statuses</option>
            @foreach(['paid', 'partial', 'unpaid', 'overdue', 'draft', 'cancelled'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
        @if(request()->hasAny(['q', 'status', 'sort']))
            <a href="{{ route('invoices.index') }}" class="bp-btn bp-btn-outline">Reset</a>
        @endif
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th><x-sort-link column="invoice_number" label="Invoice #" /></th>
                <th>Customer</th>
                <th><x-sort-link column="issue_date" label="Issued" /></th>
                <th><x-sort-link column="due_date" label="Due Date" /></th>
                <th><x-sort-link column="status" label="Status" /></th>
                <th style="text-align:right;"><x-sort-link column="total_amount" label="Total" /></th>
                <th style="text-align:right;">Balance Due</th>
                <th style="text-align:right;">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($invoices as $inv)
                <tr>
                    <td><a href="{{ route('invoices.show', $inv) }}" style="font-weight:700;">{{ $inv->invoice_number }}</a></td>
                    <td>{{ $inv->customer?->name }}</td>
                    <td>{{ $inv->issue_date?->format('M d, Y') }}</td>
                    <td>{{ $inv->due_date?->format('M d, Y') }}</td>
                    <td>
                        @php
                            $badge = match($inv->status) {
                                'paid' => 'bp-badge-emerald',
                                'partial' => 'bp-badge-sky',
                                'overdue' => 'bp-badge-rose',
                                'unpaid' => 'bp-badge-amber',
                                default => 'bp-badge-slate',
                            };
                        @endphp
                        <span class="bp-badge {{ $badge }}">{{ $inv->status }}</span>
                    </td>
                    <td style="text-align:right;font-weight:600;">{{ $sym }}{{ number_format((float)$inv->total_amount, 2) }}</td>
                    <td style="text-align:right;font-weight:700;color:{{ $inv->balanceDue() > 0 ? 'var(--bp-rose)' : 'var(--bp-emerald)' }};">
                        {{ $sym }}{{ number_format($inv->balanceDue(), 2) }}
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        @php
                            $invToken = $inv->ensurePaymentToken();
                            $invPayUrl = route('pay.show', $invToken);
                            $invWaUrl = \App\Services\UpiPaymentService::whatsappInvoiceUrl($inv, $businessProfile, $invPayUrl);
                        @endphp
                        <a href="{{ route('invoices.show', $inv) }}" class="bp-btn bp-btn-sm bp-btn-outline">View</a>
                        <a href="{{ route('invoices.pdf', $inv) }}" class="bp-btn bp-btn-sm bp-btn-soft">PDF</a>
                        <a href="{{ $invPayUrl }}" target="_blank" rel="noopener" class="bp-btn bp-btn-sm bp-btn-outline">QR / Pay</a>
                        <a href="{{ $invWaUrl }}" target="_blank" rel="noopener" class="bp-btn bp-btn-sm bp-btn-emerald">WhatsApp</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:28px;color:var(--bp-text-muted);">No invoices found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $invoices->links() }}
</div>
@endsection
