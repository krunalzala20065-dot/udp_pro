@extends('layouts.app')
@section('title', 'Sales Management')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Sales Management</h1>
        <p class="bp-page-sub">Create orders, auto-deduct inventory, and generate smart invoices</p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="{{ route('data-transfer.export', ['entity' => 'sales', 'format' => 'csv']) }}" class="bp-btn bp-btn-outline">Export CSV</a>
        <a href="{{ route('sales.create') }}" class="bp-btn bp-btn-primary">+ New Sales Order</a>
    </div>
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:18px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Total Orders</div><div class="bp-kpi-val">{{ $summary['total_orders'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Active Sales Revenue</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $sym }}{{ number_format($summary['completed_revenue'], 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Pending Orders</div><div class="bp-kpi-val" style="color:var(--bp-amber);">{{ $summary['pending_orders'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Average Order Value</div><div class="bp-kpi-val">{{ $sym }}{{ number_format($summary['avg_order'], 2) }}</div></div></div>
</div>

<div class="bp-card">
    <form method="GET" action="{{ route('sales.index') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search order # or customer..." class="bp-input" style="max-width:240px;">
        <select name="status" class="bp-select" style="max-width:150px;">
            <option value="">All Statuses</option>
            @foreach(['pending', 'confirmed', 'completed', 'cancelled'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="bp-input" style="max-width:150px;">
        <input type="date" name="to" value="{{ request('to') }}" class="bp-input" style="max-width:150px;">
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
        @if(request()->hasAny(['q', 'status', 'from', 'to', 'sort']))
            <a href="{{ route('sales.index') }}" class="bp-btn bp-btn-outline">Reset</a>
        @endif
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th><x-sort-link column="sale_number" label="Sale #" /></th>
                <th>Customer</th>
                <th><x-sort-link column="sale_date" label="Date" /></th>
                <th><x-sort-link column="status" label="Status" /></th>
                <th>Delivery</th>
                <th>Invoice</th>
                <th style="text-align:right;"><x-sort-link column="total_amount" label="Total" /></th>
                <th style="text-align:right;">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($sales as $sale)
                <tr>
                    <td><a href="{{ route('sales.show', $sale) }}" style="font-weight:700;">{{ $sale->sale_number }}</a></td>
                    <td>
                        <div style="font-weight:600;">{{ $sale->customer?->name }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $sale->customer?->company }}</div>
                    </td>
                    <td>{{ $sale->sale_date?->format('M d, Y') }}</td>
                    <td>
                        @php
                            $b = match($sale->status) {
                                'completed' => 'bp-badge-emerald',
                                'confirmed' => 'bp-badge-indigo',
                                'cancelled' => 'bp-badge-rose',
                                default => 'bp-badge-amber',
                            };
                        @endphp
                        <span class="bp-badge {{ $b }}">{{ $sale->status }}</span>
                    </td>
                    <td>
                        @php
                            $fs = $sale->fulfillment_status ?? 'placed';
                            $fb = match($fs) {
                                'delivered' => 'bp-badge-emerald',
                                'shipped' => 'bp-badge-sky',
                                'packed' => 'bp-badge-indigo',
                                'cancelled' => 'bp-badge-rose',
                                default => 'bp-badge-slate',
                            };
                        @endphp
                        <span class="bp-badge {{ $fb }}">{{ ucfirst($fs) }}</span>
                        @if($sale->tracking_number)
                            <div style="font-size:11px;color:var(--bp-text-muted);margin-top:2px;">{{ $sale->courier_name ?: 'AWB' }}: {{ $sale->tracking_number }}</div>
                        @endif
                    </td>
                    <td>
                        @if($sale->invoice)
                            <a href="{{ route('invoices.show', $sale->invoice) }}" class="bp-badge bp-badge-sky">{{ $sale->invoice->invoice_number }}</a>
                        @elseif($sale->status !== 'cancelled')
                            <form method="POST" action="{{ route('sales.generate-invoice', $sale) }}">
                                @csrf
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-soft">Generate Invoice</button>
                            </form>
                        @else
                            <span style="color:var(--bp-text-muted);">—</span>
                        @endif
                    </td>
                    <td style="text-align:right;font-weight:700;">{{ $sym }}{{ number_format((float)$sale->total_amount, 2) }}</td>
                    <td style="text-align:right;">
                        <a href="{{ route('sales.show', $sale) }}" class="bp-btn bp-btn-sm bp-btn-outline">Manage</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--bp-text-muted);">No sales orders found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $sales->links() }}
</div>
@endsection
