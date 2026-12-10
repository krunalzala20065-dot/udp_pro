@extends('layouts.app')
@section('title', 'Purchases & Suppliers')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Purchase & Supplier Management</h1>
        <p class="bp-page-sub">Manage supplier directory, procurement orders, and automatic stock replenishment</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button type="button" data-modal-open="bpSupplierModal" class="bp-btn bp-btn-outline">+ Add Supplier</button>
        <a href="{{ route('purchases.create') }}" class="bp-btn bp-btn-primary">+ New Purchase Order</a>
    </div>
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:18px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Total Purchases</div><div class="bp-kpi-val">{{ $summary['total_orders'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Procurement Spend</div><div class="bp-kpi-val" style="color:var(--bp-rose);">{{ $sym }}{{ number_format($summary['total_spend'], 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Received Orders</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $summary['received_orders'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Active Suppliers</div><div class="bp-kpi-val">{{ $summary['suppliers_count'] }}</div></div></div>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <form method="GET" action="{{ route('purchases.index') }}" class="bp-filter-bar">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search purchase # or supplier..." class="bp-input" style="max-width:240px;">
            <select name="status" class="bp-select" style="max-width:150px;">
                <option value="">All Statuses</option>
                @foreach(['ordered', 'received', 'cancelled'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
        </form>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead>
                <tr>
                    <th><x-sort-link column="purchase_number" label="PO #" /></th>
                    <th>Supplier</th>
                    <th><x-sort-link column="purchase_date" label="Date" /></th>
                    <th><x-sort-link column="status" label="Status" /></th>
                    <th style="text-align:right;"><x-sort-link column="total_amount" label="Total" /></th>
                    <th style="text-align:right;">Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse($purchases as $p)
                    <tr>
                        <td><a href="{{ route('purchases.show', $p) }}" style="font-weight:700;">{{ $p->purchase_number }}</a></td>
                        <td>
                            <div style="font-weight:600;">{{ $p->supplier?->name }}</div>
                            <div style="font-size:12px;color:var(--bp-text-muted);">{{ $p->supplier?->company }}</div>
                        </td>
                        <td>{{ $p->purchase_date?->format('M d, Y') }}</td>
                        <td><span class="bp-badge {{ $p->status === 'received' ? 'bp-badge-emerald' : ($p->status === 'cancelled' ? 'bp-badge-rose' : 'bp-badge-amber') }}">{{ $p->status }}</span></td>
                        <td style="text-align:right;font-weight:700;">{{ $sym }}{{ number_format((float)$p->total_amount, 2) }}</td>
                        <td style="text-align:right;"><a href="{{ route('purchases.show', $p) }}" class="bp-btn bp-btn-sm bp-btn-outline">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:26px;color:var(--bp-text-muted);">No purchase orders recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $purchases->links() }}
    </div>

    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Suppliers Directory</h2></div>
        <div class="bp-card-body" style="padding:12px 18px;">
            @forelse($suppliers as $sup)
                <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--bp-border);">
                    <div>
                        <div style="font-weight:700;font-size:13.5px;">{{ $sup->name }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $sup->company ?: 'Direct Supplier' }} · {{ $sup->phone ?: $sup->email }}</div>
                    </div>
                    <form method="POST" action="{{ route('suppliers.destroy', $sup) }}" onsubmit="return confirm('Delete supplier?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="color:var(--bp-rose);">×</button>
                    </form>
                </div>
            @empty
                <div style="padding:18px;text-align:center;color:var(--bp-text-muted);">Add a supplier to start creating purchase orders.</div>
            @endforelse
        </div>
    </div>
</div>

<!-- Add Supplier Modal -->
<div id="bpSupplierModal" class="bp-modal-backdrop">
    <div class="bp-modal">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Add New Supplier</h2>
            <button type="button" data-modal-close style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" action="{{ route('suppliers.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-form-grid">
                <div class="bp-field"><label class="bp-label">Contact Name *</label><input type="text" name="name" class="bp-input" required></div>
                <div class="bp-field"><label class="bp-label">Company Name</label><input type="text" name="company" class="bp-input"></div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field"><label class="bp-label">Email</label><input type="email" name="email" class="bp-input"></div>
                <div class="bp-field"><label class="bp-label">Phone</label><input type="text" name="phone" class="bp-input"></div>
            </div>
            <div class="bp-field"><label class="bp-label">GST / Tax ID</label><input type="text" name="gst_number" class="bp-input"></div>
            <div class="bp-field"><label class="bp-label">Address</label><input type="text" name="address" class="bp-input"></div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
                <button type="button" data-modal-close class="bp-btn bp-btn-outline">Cancel</button>
                <button type="submit" class="bp-btn bp-btn-primary">Save Supplier</button>
            </div>
        </form>
    </div>
</div>
@endsection
