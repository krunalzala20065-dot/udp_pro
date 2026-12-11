@extends('layouts.app')
@section('title', 'Customers (CRM)')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Customer Management (CRM)</h1>
        <p class="bp-page-sub">Manage accounts, segments, credit limits, and lifetime revenue</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="{{ route('data-transfer.export', ['entity' => 'customers', 'format' => 'csv']) }}" class="bp-btn bp-btn-outline">Export CSV</a>
        <a href="{{ route('data-transfer.export', ['entity' => 'customers', 'format' => 'xlsx']) }}" class="bp-btn bp-btn-outline">Export Excel</a>
        <a href="{{ route('customers.create') }}" class="bp-btn bp-btn-primary">+ Add Customer</a>
    </div>
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:18px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Total Customers</div><div class="bp-kpi-val">{{ $summary['total'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Active Accounts</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $summary['active'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">VIP Segment</div><div class="bp-kpi-val" style="color:var(--bp-primary);">{{ $summary['vip'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Enterprise Segment</div><div class="bp-kpi-val" style="color:var(--bp-sky);">{{ $summary['enterprise'] }}</div></div></div>
</div>

<div class="bp-card">
    <form method="GET" action="{{ route('customers.index') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, company, email, city..." class="bp-input" style="max-width:280px;">
        <select name="segment" class="bp-select" style="max-width:160px;">
            <option value="">All Segments</option>
            @foreach(\App\Models\Customer::SEGMENTS as $seg)
                <option value="{{ $seg }}" @selected(request('segment') === $seg)>{{ strtoupper($seg) }}</option>
            @endforeach
        </select>
        <select name="status" class="bp-select" style="max-width:150px;">
            <option value="">All Statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
        @if(request()->hasAny(['q', 'segment', 'status', 'sort']))
            <a href="{{ route('customers.index') }}" class="bp-btn bp-btn-outline">Reset</a>
        @endif
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th><x-sort-link column="name" label="Customer" /></th>
                <th><x-sort-link column="company" label="Company" /></th>
                <th>Contact</th>
                <th><x-sort-link column="segment" label="Segment" /></th>
                <th>Orders</th>
                <th>Total Spend</th>
                <th><x-sort-link column="status" label="Status" /></th>
                <th style="text-align:right;">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($customers as $c)
                <tr>
                    <td>
                        <a href="{{ route('customers.show', $c) }}" style="font-weight:600;color:var(--bp-text);">{{ $c->name }}</a>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $c->city }}{{ $c->country ? ', '.$c->country : '' }}</div>
                    </td>
                    <td>{{ $c->company ?: '—' }}</td>
                    <td>
                        <div style="font-size:13px;">{{ $c->email ?: '—' }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $c->phone ?: '' }}</div>
                    </td>
                    <td>
                        @php
                            $segClass = match($c->segment) {
                                'vip' => 'bp-badge-indigo',
                                'enterprise' => 'bp-badge-sky',
                                'lead' => 'bp-badge-amber',
                                default => 'bp-badge-slate',
                            };
                        @endphp
                        <span class="bp-badge {{ $segClass }}">{{ strtoupper($c->segment) }}</span>
                    </td>
                    <td>{{ $c->sales_count }}</td>
                    <td style="font-weight:600;">{{ $sym }}{{ number_format((float)($c->total_spent ?? 0), 2) }}</td>
                    <td>
                        <span class="bp-badge {{ $c->status === 'active' ? 'bp-badge-emerald' : 'bp-badge-rose' }}">{{ $c->status }}</span>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a href="{{ route('customers.statement-pdf', $c) }}" class="bp-btn bp-btn-sm bp-btn-emerald" title="Download Customer Statement PDF">Statement PDF</a>
                        <a href="{{ route('customers.show', $c) }}" class="bp-btn bp-btn-sm bp-btn-outline">View</a>
                        <a href="{{ route('customers.edit', $c) }}" class="bp-btn bp-btn-sm bp-btn-soft">Edit</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:28px;color:var(--bp-text-muted);">No customers matched your search.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
</div>
@endsection
