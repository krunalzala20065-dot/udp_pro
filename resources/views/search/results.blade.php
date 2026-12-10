@extends('layouts.app')
@section('title', 'Universal Search Results')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Universal Search Results</h1>
        <p class="bp-page-sub">{{ $q ? 'Showing results for "'.$q.'"' : 'Enter at least 2 characters to search across the entire platform' }}</p>
    </div>
</div>

<div class="bp-card" style="margin-bottom:20px;">
    <form method="GET" action="{{ route('search.results') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ $q }}" placeholder="Search customers, users, products, invoices, payments, tickets, inquiries..." class="bp-input" style="max-width:360px;">
        <select name="type" class="bp-select" style="max-width:170px;">
            <option value="">All Categories</option>
            @foreach(['Customer','User','Product','Sale','Invoice','Payment','Quotation','Purchase','Supplier','Task','Expense','Income','Ticket','Inquiry','Feedback','Audit Log'] as $tp)
                <option value="{{ $tp }}" @selected($typeFilter === $tp)>{{ $tp }}</option>
            @endforeach
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Search</button>
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>Category</th><th>Record</th><th>Details</th><th style="text-align:right;">Open</th></tr></thead>
            <tbody>
            @forelse($results as $res)
                <tr>
                    <td><span class="bp-badge bp-badge-emerald">{{ $res['type'] }}</span></td>
                    <td style="font-weight:700;">{{ $res['title'] }}</td>
                    <td style="font-size:13px;color:var(--bp-text-muted);">{{ $res['subtitle'] }}</td>
                    <td style="text-align:right;"><a href="{{ $res['url'] }}" class="bp-btn bp-btn-sm bp-btn-soft">View →</a></td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="bp-empty"><div class="bp-empty-icon">🔍</div><div>No matching records found across BizPilot.</div></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
