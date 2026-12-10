@extends('layouts.user')
@section('title', 'My Orders & Invoices')

@section('content')
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">My Orders & Billing Invoices</h1>
        <p class="bp-page-sub">Track order status, inspect line items, and download PDF invoices anytime</p>
    </div>
    <a href="{{ route('user.shop') }}" class="bp-btn bp-btn-emerald">+ Place New Order</a>
</div>

<div class="bp-card">
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th>Invoice #</th>
                <th>Order #</th>
                <th>Issue Date</th>
                <th>Order Status</th>
                <th>Invoice Status</th>
                <th>Total</th>
                <th>Balance Due</th>
                <th style="text-align:right;">Documents</th>
            </tr>
            </thead>
            <tbody>
            @forelse($invoices as $inv)
                <tr>
                    <td style="font-weight:700;">{{ $inv->invoice_number }}</td>
                    <td>{{ $inv->sale?->sale_number ?? '-' }}</td>
                    <td>{{ $inv->issue_date?->format('M d, Y') }}</td>
                    <td><span class="bp-badge bp-badge-indigo">{{ strtoupper($inv->sale?->status ?? 'confirmed') }}</span></td>
                    <td><span class="bp-badge {{ $inv->status === 'paid' ? 'bp-badge-emerald' : ($inv->status === 'overdue' ? 'bp-badge-rose' : 'bp-badge-amber') }}">{{ strtoupper($inv->status) }}</span></td>
                    <td style="font-weight:700;">{{ $sym }}{{ number_format((float)$inv->total_amount, 2) }}</td>
                    <td>{{ $sym }}{{ number_format($inv->balanceDue(), 2) }}</td>
                    <td style="text-align:right;white-space:nowrap;">
                        @if($inv->balanceDue() > 0 && $inv->status !== 'cancelled')
                            <a href="{{ route('pay.show', $inv->ensurePaymentToken()) }}" class="bp-btn bp-btn-sm bp-btn-primary">Pay / UPI QR</a>
                        @endif
                        <a href="{{ route('portal.lookup', ['invoice_number' => $inv->invoice_number, 'email' => $user->email]) }}" class="bp-btn bp-btn-sm bp-btn-soft">View</a>
                        <a href="{{ route('portal.invoice.pdf', ['invoice' => $inv->id, 'email' => $user->email]) }}" class="bp-btn bp-btn-sm bp-btn-emerald">Download PDF</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:28px;color:var(--bp-text-muted);">No orders placed yet. <a href="{{ route('user.shop') }}">Visit Shop Catalog →</a></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($invoices instanceof \Illuminate\Pagination\AbstractPaginator)
        {{ $invoices->links() }}
    @endif
</div>
@endsection
