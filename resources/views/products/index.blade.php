@extends('layouts.app')
@section('title', 'Inventory & Stock')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Inventory & Stock Management</h1>
        <p class="bp-page-sub">Track SKUs, profit margins, low-stock thresholds, and stock movements</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="{{ route('data-transfer.export', ['entity' => 'products', 'format' => 'csv']) }}" class="bp-btn bp-btn-outline">Export CSV</a>
        <a href="{{ route('data-transfer.export', ['entity' => 'products', 'format' => 'xlsx']) }}" class="bp-btn bp-btn-outline">Export Excel</a>
        <a href="{{ route('products.create') }}" class="bp-btn bp-btn-primary">+ Add Product</a>
    </div>
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:18px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Total SKUs</div><div class="bp-kpi-val">{{ $stats['total'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Low Stock Alerts</div><div class="bp-kpi-val" style="color:var(--bp-amber);">{{ $stats['low_stock'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Out of Stock</div><div class="bp-kpi-val" style="color:var(--bp-rose);">{{ $stats['out_of_stock'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Inventory Valuation (Cost)</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $sym }}{{ number_format($stats['inventory_value'], 2) }}</div></div></div>
</div>

<div class="bp-card" style="margin-bottom:20px;">
    <form method="GET" action="{{ route('products.index') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search SKU, product name, category..." class="bp-input" style="max-width:260px;">
        <select name="category" class="bp-select" style="max-width:160px;">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <select name="type" class="bp-select" style="max-width:140px;">
            <option value="">All Types</option>
            <option value="product" @selected(request('type') === 'product')>Products</option>
            <option value="service" @selected(request('type') === 'service')>Services</option>
        </select>
        <select name="filter" class="bp-select" style="max-width:160px;">
            <option value="">All Stock Levels</option>
            <option value="low_stock" @selected(request('filter') === 'low_stock')>Low Stock Only</option>
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
        @if(request()->hasAny(['q', 'category', 'type', 'filter', 'status', 'sort']))
            <a href="{{ route('products.index') }}" class="bp-btn bp-btn-outline">Reset</a>
        @endif
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th><x-sort-link column="sku" label="SKU" /></th>
                <th><x-sort-link column="name" label="Product" /></th>
                <th><x-sort-link column="category" label="Category" /></th>
                <th>Cost / Sell</th>
                <th><x-sort-link column="stock_quantity" label="Stock" /></th>
                <th><x-sort-link column="status" label="Status" /></th>
                <th style="text-align:right;">Quick Restock & Edit</th>
            </tr>
            </thead>
            <tbody>
            @forelse($products as $p)
                <tr>
                    <td><code>{{ $p->sku }}</code></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            @if($p->imageUrl())
                                <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" style="width:44px;height:44px;border-radius:10px;object-fit:cover;border:1px solid var(--bp-border);flex-shrink:0;">
                            @else
                                <span style="width:44px;height:44px;border-radius:10px;background:var(--bp-emerald-soft);color:var(--bp-primary);display:inline-flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">{{ $p->type === 'service' ? '⚡' : '📦' }}</span>
                            @endif
                            <div>
                                <div style="font-weight:600;">{{ $p->name }} <span class="bp-badge bp-badge-sky" style="font-size:10px;">{{ ucfirst($p->type ?: 'product') }}</span></div>
                                <div style="font-size:12px;color:var(--bp-text-muted);">Margin: {{ $p->marginPercentage() }}% · Min: {{ $p->low_stock_threshold }} {{ $p->unit }}</div>
                            </div>
                        </div>
                    </td>
                    <td><span class="bp-badge bp-badge-slate">{{ $p->category }}</span></td>
                    <td>
                        <div style="font-weight:600;">{{ $sym }}{{ number_format((float)$p->selling_price, 2) }}</div>
                        <div style="font-size:11.5px;color:var(--bp-text-muted);">Cost: {{ $sym }}{{ number_format((float)$p->cost_price, 2) }}</div>
                    </td>
                    <td>
                        <span class="bp-badge {{ $p->stock_quantity <= 0 ? 'bp-badge-rose' : ($p->isLowStock() ? 'bp-badge-amber' : 'bp-badge-emerald') }}">
                            {{ $p->stock_quantity }} {{ $p->unit }}
                        </span>
                    </td>
                    <td><span class="bp-badge {{ $p->status === 'active' ? 'bp-badge-indigo' : 'bp-badge-slate' }}">{{ $p->status }}</span></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <form method="POST" action="{{ route('products.adjust-stock', $p) }}" style="display:inline-flex;gap:4px;align-items:center;">
                            @csrf
                            <input type="hidden" name="type" value="in">
                            <input type="hidden" name="notes" value="Quick stock replenishment">
                            <input type="number" name="quantity" value="10" min="1" class="bp-input" style="width:62px;padding:4px 6px;font-size:12px;">
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-emerald">+Add</button>
                        </form>
                        <a href="{{ route('products.edit', $p) }}" class="bp-btn bp-btn-sm bp-btn-soft">Edit</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--bp-text-muted);">No products found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</div>

<div class="bp-card">
    <div class="bp-card-head"><h2 class="bp-card-title">Recent Stock Movement Audit Trail</h2></div>
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>Product</th><th>Type</th><th>Qty</th><th>Stock Change</th><th>Reference</th><th>Notes</th><th>When</th></tr></thead>
            <tbody>
            @forelse($recentMovements as $m)
                <tr>
                    <td style="font-weight:600;">{{ $m->product?->name }}</td>
                    <td><span class="bp-badge {{ $m->type === 'in' ? 'bp-badge-emerald' : ($m->type === 'out' ? 'bp-badge-rose' : 'bp-badge-sky') }}">{{ strtoupper($m->type) }}</span></td>
                    <td>{{ $m->quantity }}</td>
                    <td>{{ $m->previous_stock }} → <strong>{{ $m->new_stock }}</strong></td>
                    <td><code>{{ $m->reference }}</code></td>
                    <td style="color:var(--bp-text-muted);">{{ $m->notes }}</td>
                    <td style="font-size:12px;color:var(--bp-text-muted);">{{ $m->created_at?->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:20px;color:var(--bp-text-muted);">No stock movements yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
