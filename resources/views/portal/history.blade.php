<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders & Support History · {{ $profile->business_name }}</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}?v={{ @filemtime(public_path('css/bizpilot.css')) }}">
</head>
<body>
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<header style="background:#0f172a;color:#fff;border-bottom:3px solid var(--bp-primary);">
    <div style="max-width:1200px;margin:0 auto;padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:12px;">
            <div class="bp-brand-logo">BP</div>
            <div>
                <div style="font-weight:800;">{{ $profile->business_name }}</div>
                <div style="font-size:12px;color:#94a3b8;">Customer Account: Orders, Invoices & Support Tickets</div>
            </div>
        </div>
        <a href="{{ route('portal.index') }}" class="bp-btn bp-btn-sm bp-btn-outline" style="background:transparent;color:#fff;border-color:#334155;">← Back to Storefront</a>
    </div>
</header>

<main style="max-width:1200px;margin:0 auto;padding:26px 24px 48px;">
    @if(session('success'))
        <div class="bp-alert bp-alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bp-alert bp-alert-error">{{ session('error') }}</div>
    @endif

    <div class="bp-card" style="margin-bottom:22px;">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Find Your Orders, Invoices & Support Tickets</h2>
            <span class="bp-badge bp-badge-indigo">Email Lookup</span>
        </div>
        <form method="GET" action="{{ route('portal.history') }}" class="bp-filter-bar">
            <input type="email" name="email" value="{{ $email }}" placeholder="Enter your email address..." class="bp-input" style="max-width:340px;" required>
            <button type="submit" class="bp-btn bp-btn-primary">Load My History</button>
        </form>
    </div>

    @if($email !== '')
        <div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
            <div class="bp-kpi"><div><div class="bp-kpi-label">Customer</div><div class="bp-kpi-val" style="font-size:16px;">{{ $customer?->name ?? 'Guest' }}</div><div class="bp-kpi-sub">{{ $email }}</div></div></div>
            <div class="bp-kpi"><div><div class="bp-kpi-label">Total Orders</div><div class="bp-kpi-val">{{ $sales->count() }}</div></div></div>
            <div class="bp-kpi"><div><div class="bp-kpi-label">Total Billed</div><div class="bp-kpi-val" style="color:var(--bp-primary);">{{ $sym }}{{ number_format((float)$invoices->sum('total_amount'), 2) }}</div></div></div>
            <div class="bp-kpi"><div><div class="bp-kpi-label">Support Tickets</div><div class="bp-kpi-val">{{ $tickets->count() }}</div></div></div>
        </div>

        <div class="bp-card" style="margin-bottom:22px;">
            <div class="bp-card-head"><h2 class="bp-card-title">My Invoices & Orders</h2></div>
            <div class="bp-table-wrap">
                <table class="bp-table">
                    <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Delivery</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Balance Due</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($invoices as $inv)
                        <tr>
                            <td style="font-weight:700;">{{ $inv->invoice_number }}</td>
                            <td>{{ $inv->sale?->sale_number ?? '-' }}</td>
                            <td>{{ $inv->issue_date?->format('M d, Y') }}</td>
                            <td>
                                @php $fs = $inv->sale?->fulfillment_status ?? 'placed'; @endphp
                                <span class="bp-badge {{ $fs === 'delivered' ? 'bp-badge-emerald' : ($fs === 'shipped' ? 'bp-badge-sky' : 'bp-badge-indigo') }}">{{ ucfirst($fs) }}</span>
                                @if($inv->sale?->tracking_number)
                                    <div style="font-size:11px;color:var(--bp-text-muted);margin-top:2px;">{{ $inv->sale->tracking_number }}</div>
                                @endif
                            </td>
                            <td><span class="bp-badge {{ $inv->status === 'paid' ? 'bp-badge-emerald' : ($inv->status === 'overdue' ? 'bp-badge-rose' : 'bp-badge-amber') }}">{{ strtoupper($inv->status) }}</span></td>
                            <td style="font-weight:700;">{{ $sym }}{{ number_format((float)$inv->total_amount, 2) }}</td>
                            <td>{{ $sym }}{{ number_format($inv->balanceDue(), 2) }}</td>
                            <td style="text-align:right;">
                                <a href="{{ route('portal.lookup', ['invoice_number' => $inv->invoice_number, 'email' => $email]) }}" class="bp-btn bp-btn-sm bp-btn-soft">View</a>
                                <a href="{{ route('portal.invoice.pdf', ['invoice' => $inv->id, 'email' => $email]) }}" class="bp-btn bp-btn-sm bp-btn-primary">PDF</a>
                            </td>
                        </tr>
                        @if($inv->sale)
                            <tr>
                                <td colspan="8" style="background:var(--bp-surface-alt);padding:12px 16px;">
                                    @include('partials.order-tracking-timeline', ['sale' => $inv->sale])
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="8" style="text-align:center;padding:20px;color:var(--bp-text-muted);">No orders or invoices found for {{ $email }}.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">My Support Tickets & Replies</h2></div>
            <div class="bp-table-wrap">
                <table class="bp-table">
                    <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Subject</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Admin Reply</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($tickets as $t)
                        <tr>
                            <td style="font-weight:700;">{{ $t->ticket_number }}</td>
                            <td>
                                <div style="font-weight:600;">{{ $t->subject }}</div>
                                <div style="font-size:12px;color:var(--bp-text-muted);">{{ $t->message }}</div>
                            </td>
                            <td><span class="bp-badge bp-badge-slate">{{ strtoupper($t->category) }}</span></td>
                            <td><span class="bp-badge bp-badge-amber">{{ strtoupper($t->priority) }}</span></td>
                            <td><span class="bp-badge {{ $t->status === 'resolved' || $t->status === 'closed' ? 'bp-badge-emerald' : 'bp-badge-indigo' }}">{{ strtoupper($t->status) }}</span></td>
                            <td style="font-size:13px;">
                                @if($t->admin_reply)
                                    <div style="padding:8px 10px;background:var(--bp-emerald-soft);border-radius:8px;color:var(--bp-text);">
                                        {{ $t->admin_reply }}
                                        <div style="font-size:11px;margin-top:4px;opacity:0.8;">{{ $t->replied_at?->diffForHumans() }}</div>
                                    </div>
                                @else
                                    <span style="color:var(--bp-text-muted);">Awaiting team response...</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;padding:20px;color:var(--bp-text-muted);">No support tickets found for {{ $email }}.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</main>
</body>
</html>
