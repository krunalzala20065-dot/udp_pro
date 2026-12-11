@extends('layouts.app')
@section('title', 'Promo Coupons Manager')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Promo Codes & Discount Coupons</h1>
        <p class="bp-page-sub">Create promotional discount codes that customers can apply on the User Storefront Portal</p>
    </div>
    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.index') }}" class="bp-btn bp-btn-outline">← Admin Console</a>
    @endif
</div>

@include('partials.admin-subnav')

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Configured Coupons ({{ $coupons->count() }})</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Discount</th>
                    <th>Min Order</th>
                    <th>Usage</th>
                    <th>Expires</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse($coupons as $cp)
                    <tr>
                        <td>
                            <div style="font-weight:800;letter-spacing:0.03em;"><code>{{ $cp->code }}</code></div>
                            @if($cp->description)
                                <div style="font-size:12px;color:var(--bp-text-muted);">{{ $cp->description }}</div>
                            @endif
                        </td>
                        <td style="font-weight:700;">
                            {{ $cp->discount_type === 'percent' ? number_format((float)$cp->discount_value, 1).'%' : $sym.number_format((float)$cp->discount_value, 2) }}
                        </td>
                        <td>{{ $sym }}{{ number_format((float)$cp->min_order_amount, 2) }}</td>
                        <td>{{ $cp->used_count }} / {{ $cp->max_uses ?? '∞' }}</td>
                        <td style="font-size:12.5px;">{{ $cp->expires_at?->format('M d, Y') ?? 'No expiry' }}</td>
                        <td><span class="bp-badge {{ $cp->is_active ? 'bp-badge-emerald' : 'bp-badge-rose' }}">{{ $cp->is_active ? 'ACTIVE' : 'PAUSED' }}</span></td>
                        <td style="text-align:right;">
                            <form method="POST" action="{{ route('admin.coupons.toggle', $cp) }}" style="display:inline;">
                                @csrf @method('PATCH')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-soft">{{ $cp->is_active ? 'Pause' : 'Activate' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.coupons.destroy', $cp) }}" style="display:inline;" onsubmit="return confirm('Delete coupon {{ $cp->code }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="color:var(--bp-rose);">×</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No coupons created yet. Add one on the right!</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card" style="height:fit-content;">
        <div class="bp-card-head"><h2 class="bp-card-title">Create Promo Coupon</h2></div>
        <form method="POST" action="{{ route('admin.coupons.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field">
                <label class="bp-label">Coupon Code *</label>
                <input type="text" name="code" placeholder="e.g. WELCOME10" class="bp-input" style="text-transform:uppercase;" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Description</label>
                <input type="text" name="description" placeholder="New customer welcome offer" class="bp-input">
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Type *</label>
                    <select name="discount_type" class="bp-select">
                        <option value="percent">Percentage (%)</option>
                        <option value="fixed">Fixed Amount ({{ $sym }})</option>
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Discount Value *</label>
                    <input type="number" step="0.01" min="0.01" name="discount_value" placeholder="10" class="bp-input" required>
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Min Order ({{ $sym }})</label>
                    <input type="number" step="0.01" min="0" name="min_order_amount" value="0" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">Max Uses</label>
                    <input type="number" min="1" name="max_uses" placeholder="Unlimited" class="bp-input">
                </div>
            </div>
            <div class="bp-field">
                <label class="bp-label">Expiry Date</label>
                <input type="date" name="expires_at" class="bp-input">
            </div>
            <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;">Create Coupon</button>
        </form>
    </div>
</div>
@endsection
