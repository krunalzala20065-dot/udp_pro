@extends('layouts.app')
@section('title', $customer->name)

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">{{ $customer->name }}</h1>
        <p class="bp-page-sub">{{ $customer->company ?: 'Individual Account' }} · Segment: <strong>{{ strtoupper($customer->segment) }}</strong> · Loyalty: <strong>{{ $loyaltyPoints ?? 0 }} pts</strong>{{ $customer->gstin ? ' · GSTIN: '.$customer->gstin : '' }}</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="{{ route('customers.statement-pdf', $customer) }}" class="bp-btn bp-btn-emerald">📄 Statement PDF</a>
        <a href="{{ route('sales.create') }}" class="bp-btn bp-btn-primary">+ New Sale</a>
        <a href="{{ route('customers.edit', $customer) }}" class="bp-btn bp-btn-soft">Edit Profile</a>
        <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete this customer?')">
            @csrf @method('DELETE')
            <button type="submit" class="bp-btn bp-btn-outline" style="color:var(--bp-rose);">Delete</button>
        </form>
    </div>
</div>

<div class="bp-grid bp-grid-3" style="margin-bottom:20px;">
    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">Lifetime Spend</div>
            <div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $sym }}{{ number_format($lifetimeSpend, 2) }}</div>
        </div>
    </div>
    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">Outstanding Balance</div>
            <div class="bp-kpi-val" style="color:{{ $outstandingBalance > 0 ? 'var(--bp-rose)' : 'var(--bp-text)' }};">{{ $sym }}{{ number_format($outstandingBalance, 2) }}</div>
        </div>
    </div>
    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">Credit Limit</div>
            <div class="bp-kpi-val">{{ $sym }}{{ number_format((float)$customer->credit_limit, 2) }}</div>
        </div>
    </div>
</div>

<div class="bp-grid bp-grid-2">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Recent Sales Orders</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Order #</th><th>Date</th><th>Status</th><th style="text-align:right;">Total</th></tr></thead>
                <tbody>
                @forelse($customer->sales as $s)
                    <tr>
                        <td><a href="{{ route('sales.show', $s) }}" style="font-weight:600;">{{ $s->sale_number }}</a></td>
                        <td>{{ $s->sale_date?->format('M d, Y') }}</td>
                        <td><span class="bp-badge bp-badge-indigo">{{ $s->status }}</span></td>
                        <td style="text-align:right;font-weight:600;">{{ $sym }}{{ number_format((float)$s->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;color:var(--bp-text-muted);padding:20px;">No sales yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Invoices & Contact Info</h2></div>
        <div class="bp-card-body" style="border-bottom:1px solid var(--bp-border);font-size:13px;">
            <div><strong>Email:</strong> {{ $customer->email ?: '—' }} · <strong>Phone:</strong> {{ $customer->phone ?: '—' }}</div>
            <div style="margin-top:4px;"><strong>Location:</strong> {{ collect([$customer->address, $customer->city, $customer->state, $customer->country])->filter()->implode(', ') ?: '—' }}{{ $customer->gstin ? ' · GSTIN: '.$customer->gstin : '' }}</div>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Invoice #</th><th>Due</th><th>Status</th><th style="text-align:right;">Balance</th></tr></thead>
                <tbody>
                @forelse($customer->invoices as $inv)
                    <tr>
                        <td><a href="{{ route('invoices.show', $inv) }}" style="font-weight:600;">{{ $inv->invoice_number }}</a></td>
                        <td>{{ $inv->due_date?->format('M d, Y') }}</td>
                        <td><span class="bp-badge bp-badge-amber">{{ $inv->status }}</span></td>
                        <td style="text-align:right;font-weight:600;">{{ $sym }}{{ number_format($inv->balanceDue(), 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;color:var(--bp-text-muted);padding:20px;">No invoices yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Complete 360-Degree History: Payments, Quotations, Support Tickets, Inquiries & Follow-Ups -->
<div class="bp-grid bp-grid-2" style="margin-top:20px;">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Payments &amp; Quotations</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Reference</th><th>Date</th><th>Method / Status</th><th style="text-align:right;">Amount</th></tr></thead>
                <tbody>
                @foreach($customer->payments as $p)
                    <tr>
                        <td style="font-weight:600;">{{ $p->payment_number }}</td>
                        <td>{{ $p->payment_date?->format('M d, Y') }}</td>
                        <td><span class="bp-badge bp-badge-emerald">{{ strtoupper($p->payment_method) }}</span></td>
                        <td style="text-align:right;font-weight:600;">{{ $sym }}{{ number_format((float)$p->amount, 2) }}</td>
                    </tr>
                @endforeach
                @foreach($customer->quotations as $qt)
                    <tr>
                        <td><a href="{{ route('quotations.show', $qt) }}" style="font-weight:600;">{{ $qt->quote_number }}</a></td>
                        <td>{{ $qt->quote_date?->format('M d, Y') }}</td>
                        <td><span class="bp-badge bp-badge-slate">QUOTE · {{ strtoupper($qt->status) }}</span></td>
                        <td style="text-align:right;">{{ $sym }}{{ number_format((float)$qt->total_amount, 2) }}</td>
                    </tr>
                @endforeach
                @if($customer->payments->isEmpty() && $customer->quotations->isEmpty())
                    <tr><td colspan="4" style="text-align:center;padding:20px;color:var(--bp-text-muted);">No payments or quotations recorded.</td></tr>
                @endif
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Support Tickets, Inquiries &amp; Tasks</h2></div>
        <div class="bp-card-body">
            @foreach($customer->supportTickets as $st)
                <div style="padding:8px 0;border-bottom:1px solid var(--bp-border);font-size:13px;">
                    <span class="bp-badge bp-badge-amber">TICKET</span>
                    <strong>{{ $st->ticket_number }}</strong> — {{ $st->subject }} ({{ strtoupper($st->status) }})
                </div>
            @endforeach
            @foreach($customer->inquiries as $inq)
                <div style="padding:8px 0;border-bottom:1px solid var(--bp-border);font-size:13px;">
                    <span class="bp-badge bp-badge-sky">INQUIRY</span>
                    <strong>{{ $inq->inquiry_number }}</strong> — {{ $inq->subject }} ({{ strtoupper($inq->status) }})
                </div>
            @endforeach
            @foreach($customer->tasks as $tsk)
                <div style="padding:8px 0;border-bottom:1px solid var(--bp-border);font-size:13px;">
                    <span class="bp-badge bp-badge-emerald">TASK</span>
                    {{ $tsk->title }} ({{ strtoupper($tsk->status) }})
                </div>
            @endforeach
            @if($customer->supportTickets->isEmpty() && $customer->inquiries->isEmpty() && $customer->tasks->isEmpty())
                <div style="text-align:center;color:var(--bp-text-muted);padding:16px;">No support, inquiry, or task activity yet.</div>
            @endif
        </div>
    </div>
</div>
@endsection
