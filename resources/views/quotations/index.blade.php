@extends('layouts.app')
@section('title', 'Quotations & Estimates')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Quotations & Price Estimates</h1>
        <p class="bp-page-sub">Prepare customer proposals and convert accepted quotes into Sales Orders & Invoices in one click</p>
    </div>
    <a href="{{ route('quotations.create') }}" class="bp-btn bp-btn-primary">+ New Quotation</a>
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Total Quotations</div><div class="bp-kpi-val">{{ $summary['total'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Open Pipeline Value</div><div class="bp-kpi-val" style="color:var(--bp-primary);">{{ $sym }}{{ number_format($summary['open_value'], 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Accepted</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $summary['accepted'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Converted to Sales</div><div class="bp-kpi-val">{{ $summary['converted'] }}</div></div></div>
</div>

<div class="bp-card">
    <form method="GET" action="{{ route('quotations.index') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search quote # or customer..." class="bp-input" style="max-width:260px;">
        <select name="status" class="bp-select" style="max-width:170px;">
            <option value="">All Statuses</option>
            @foreach(\App\Models\Quotation::STATUSES as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th><x-sort-link column="quote_number" label="Quote #" /></th>
                <th>Customer</th>
                <th><x-sort-link column="quote_date" label="Quote Date" /></th>
                <th><x-sort-link column="valid_until" label="Valid Until" /></th>
                <th><x-sort-link column="status" label="Status" /></th>
                <th><x-sort-link column="total_amount" label="Total" /></th>
                <th style="text-align:right;">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($quotations as $qt)
                <tr>
                    <td><a href="{{ route('quotations.show', $qt) }}" style="font-weight:700;">{{ $qt->quote_number }}</a></td>
                    <td>{{ $qt->customer?->name }}</td>
                    <td>{{ $qt->quote_date?->format('M d, Y') }}</td>
                    <td>{{ $qt->valid_until?->format('M d, Y') ?? '-' }}</td>
                    <td>
                        @php
                            $badge = match($qt->status) {
                                'converted', 'accepted' => 'bp-badge-emerald',
                                'declined' => 'bp-badge-rose',
                                'sent' => 'bp-badge-indigo',
                                default => 'bp-badge-slate',
                            };
                        @endphp
                        <span class="bp-badge {{ $badge }}">{{ strtoupper($qt->status) }}</span>
                    </td>
                    <td style="font-weight:700;">{{ $sym }}{{ number_format((float)$qt->total_amount, 2) }}</td>
                    <td style="text-align:right;">
                        <a href="{{ route('quotations.show', $qt) }}" class="bp-btn bp-btn-sm bp-btn-soft">View</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No quotations found. Create your first customer quote!</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $quotations->links() }}
</div>
@endsection
