@extends('layouts.user')
@section('title', 'User Dashboard')

@section('content')
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<div class="bp-user-hero">
    <div style="display:flex;align-items:center;gap:16px;">
        <x-user-avatar :user="$user" :size="60" :font-size="20" />
        <div>
            <div style="font-size:12px;text-transform:uppercase;letter-spacing:0.08em;opacity:0.8;font-weight:700;">{{ __('Personal User Panel') }}</div>
            <h1 style="margin:2px 0 4px;font-size:24px;font-weight:800;">Welcome back, {{ $user->name }}!</h1>
            <div style="font-size:13px;opacity:0.9;">
                {{ $user->email }} ·
                {{ $customer?->segment ? strtoupper($customer->segment).' Member' : 'Customer Member' }} ·
                {!! $user->is_verified ? '<span style="background:rgba(255,255,255,0.22);padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;">✓ Verified Account</span>' : '<span style="background:rgba(255,255,255,0.16);padding:2px 8px;border-radius:999px;font-size:11px;">Unverified</span>' !!}
            </div>
        </div>
    </div>
    <div class="bp-mobile-action-row">
        <a href="{{ route('user.shop') }}" class="bp-btn bp-btn-sm bp-btn-outline" style="background:#ffffff;color:#312E81;border-color:#ffffff;">{{ __('+ Place New Order') }}</a>
        <a href="{{ route('user.inquiries') }}" class="bp-btn bp-btn-sm bp-btn-outline" style="background:rgba(255,255,255,0.14);border-color:rgba(255,255,255,0.28);color:#fff;">{{ __('Submit Inquiry') }}</a>
        <a href="{{ route('user.profile') }}" class="bp-btn bp-btn-sm bp-btn-outline" style="background:rgba(255,255,255,0.14);border-color:rgba(255,255,255,0.28);color:#fff;">{{ __('Account & Security') }}</a>
    </div>
</div>

@if($announcements->isNotEmpty())
    <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:20px;">
        @foreach($announcements as $ann)
            <div class="bp-alert {{ $ann->type === 'success' ? 'bp-alert-success' : ($ann->type === 'warning' ? 'bp-alert-error' : '') }}" style="{{ $ann->type === 'info' ? 'background:var(--bp-primary-soft);color:var(--bp-text);border:1px solid var(--bp-border);' : '' }}margin-bottom:0;">
                <span><strong>{{ $ann->title }}:</strong> {{ $ann->message }}</span>
            </div>
        @endforeach
    </div>
@endif

<div class="bp-grid bp-grid-4" style="margin-bottom:22px;">
    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">My Orders</div>
            <div class="bp-kpi-val">{{ $ordersCount }}</div>
            <div class="bp-kpi-sub">Active & completed orders</div>
        </div>
        <div class="bp-kpi-icon" style="background:var(--bp-teal-soft);color:var(--bp-teal);">🛍️</div>
    </div>
    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">Total Spent</div>
            <div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $sym }}{{ number_format($totalSpent, 2) }}</div>
            <div class="bp-kpi-sub">Lifetime order value</div>
        </div>
        <div class="bp-kpi-icon" style="background:var(--bp-emerald-soft);color:var(--bp-emerald);">💳</div>
    </div>
    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">Balance Due</div>
            <div class="bp-kpi-val" style="color:{{ $pendingDue > 0 ? 'var(--bp-rose)' : 'var(--bp-text)' }};">{{ $sym }}{{ number_format($pendingDue, 2) }}</div>
            <div class="bp-kpi-sub">Unpaid / pending invoices</div>
        </div>
        <div class="bp-kpi-icon" style="background:var(--bp-amber-soft);color:var(--bp-amber);">🧾</div>
    </div>
    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">Open Tickets</div>
            <div class="bp-kpi-val">{{ $openTicketsCount }}</div>
            <div class="bp-kpi-sub">Customer support requests</div>
        </div>
        <div class="bp-kpi-icon" style="background:var(--bp-sky-soft);color:var(--bp-sky);">💬</div>
    </div>
</div>

@if($activeCoupons->isNotEmpty())
    <div class="bp-card" style="margin-bottom:22px;border-left:4px solid var(--bp-emerald);">
        <div class="bp-card-body" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:14px 20px;">
            <div style="font-size:13.5px;">
                <strong>Active Promo Codes for You:</strong>
                @foreach($activeCoupons as $cp)
                    <span class="bp-badge bp-badge-emerald" style="margin-left:6px;">
                        {{ $cp->code }} ({{ $cp->discount_type === 'percent' ? number_format((float)$cp->discount_value, 0).'%' : $sym.number_format((float)$cp->discount_value, 0) }} OFF)
                    </span>
                @endforeach
            </div>
            <a href="{{ route('user.shop') }}" class="bp-btn bp-btn-sm bp-btn-emerald">Use in Shop →</a>
        </div>
    </div>
@endif

<div class="bp-grid bp-grid-2">
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Recent Orders & Invoices</h2>
            <a href="{{ route('user.orders') }}" class="bp-btn bp-btn-sm bp-btn-soft">View All</a>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Invoice #</th><th>Date</th><th>Status</th><th style="text-align:right;">Total</th><th style="text-align:right;">Action</th></tr></thead>
                <tbody>
                @forelse($recentInvoices as $inv)
                    <tr>
                        <td style="font-weight:700;">{{ $inv->invoice_number }}</td>
                        <td>{{ $inv->issue_date?->format('M d, Y') }}</td>
                        <td><span class="bp-badge {{ $inv->status === 'paid' ? 'bp-badge-emerald' : 'bp-badge-amber' }}">{{ strtoupper($inv->status) }}</span></td>
                        <td style="text-align:right;font-weight:700;">{{ $sym }}{{ number_format((float)$inv->total_amount, 2) }}</td>
                        <td style="text-align:right;white-space:nowrap;">
                            @if($inv->balanceDue() > 0 && $inv->status !== 'cancelled')
                                <a href="{{ route('pay.show', $inv->ensurePaymentToken()) }}" class="bp-btn bp-btn-sm bp-btn-primary">Pay UPI</a>
                            @else
                                <a href="{{ route('portal.invoice.pdf', ['invoice' => $inv->id, 'email' => $user->email]) }}" class="bp-btn bp-btn-sm bp-btn-soft">PDF</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No orders placed yet. <a href="{{ route('user.shop') }}">Browse Catalog →</a></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">My Recent Support Tickets</h2>
            <a href="{{ route('user.tickets') }}" class="bp-btn bp-btn-sm bp-btn-soft">Support Desk</a>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Ticket #</th><th>Subject</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($tickets as $t)
                    <tr>
                        <td style="font-weight:700;"><a href="{{ route('user.tickets.show', $t) }}">{{ $t->ticket_number }}</a></td>
                        <td>{{ $t->subject }}</td>
                        <td><span class="bp-badge {{ in_array($t->status, ['resolved','closed']) ? 'bp-badge-emerald' : 'bp-badge-indigo' }}">{{ strtoupper($t->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No support tickets submitted.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="bp-grid bp-grid-4" style="margin-top:20px;">
    <a href="{{ route('user.inquiries') }}" class="bp-kpi" style="text-decoration:none;">
        <div><div class="bp-kpi-label">Inquiries</div><div style="font-weight:800;font-size:16px;">{{ $inquiriesCount ?? 0 }} Total</div><div class="bp-kpi-sub">Product &amp; pricing inquiries</div></div>
        <div class="bp-kpi-icon" style="background:var(--bp-emerald-soft);color:var(--bp-primary);">📩</div>
    </a>
    <a href="{{ route('user.downloads') }}" class="bp-kpi" style="text-decoration:none;">
        <div><div class="bp-kpi-label">Download Center</div><div style="font-weight:800;font-size:16px;">PDFs &amp; Data</div><div class="bp-kpi-sub">Invoices, guides &amp; JSON</div></div>
        <div class="bp-kpi-icon" style="background:var(--bp-sky-soft);color:var(--bp-sky);">📥</div>
    </a>
    <a href="{{ route('user.shop', ['favorites_only' => 1]) }}" class="bp-kpi" style="text-decoration:none;">
        <div><div class="bp-kpi-label">Saved Favorites</div><div style="font-weight:800;font-size:16px;">{{ $favoritesCount ?? 0 }} Items</div><div class="bp-kpi-sub">Saved products in shop</div></div>
        <div class="bp-kpi-icon" style="background:var(--bp-amber-soft);color:var(--bp-amber);">❤️</div>
    </a>
    <a href="{{ route('user.whats-new') }}" class="bp-kpi" style="text-decoration:none;">
        <div><div class="bp-kpi-label">What's New</div><div style="font-weight:800;font-size:16px;">v{{ $profile->app_version ?? '2.0.0' }}</div><div class="bp-kpi-sub">Release notes &amp; updates</div></div>
        <div class="bp-kpi-icon" style="background:var(--bp-emerald-soft);color:var(--bp-primary);">✨</div>
    </a>
</div>
@endsection
