@extends('layouts.user')
@section('title', 'Shop Catalog')

@section('content')
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Shop Products & Services</h1>
        <p class="bp-page-sub">Select items, apply any active promo coupon, and place an order directly into your account</p>
    </div>
    <form method="GET" action="{{ route('user.shop') }}" style="display:flex;gap:8px;flex-wrap:wrap;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search catalog..." class="bp-input" style="width:200px;">
        <select name="category" class="bp-select" style="width:150px;">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
            @endforeach
        </select>
        <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;padding:0 6px;">
            <input type="checkbox" name="favorites_only" value="1" @checked(request()->boolean('favorites_only'))> Saved Only
        </label>
        <button type="submit" class="bp-btn bp-btn-outline">Filter</button>
    </form>

@foreach($products as $p)
    <form id="bpFavForm-{{ $p->id }}" method="POST" action="{{ route('user.favorites.toggle', $p) }}" style="display:none;">@csrf</form>
@endforeach
</div>

@if($activeCoupons->isNotEmpty())
    <div class="bp-card" style="margin-bottom:20px;border-left:4px solid var(--bp-emerald);">
        <div class="bp-card-body" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 18px;">
            <div style="font-size:13.5px;">
                <strong>Promo Codes:</strong>
                @foreach($activeCoupons as $cp)
                    <button type="button" class="bp-badge bp-badge-emerald bp-coupon-chip" data-code="{{ $cp->code }}" style="border:none;cursor:pointer;margin-left:6px;">
                        {{ $cp->code }} ({{ $cp->discount_type === 'percent' ? number_format((float)$cp->discount_value, 0).'%' : $sym.number_format((float)$cp->discount_value, 0) }} OFF)
                    </button>
                @endforeach
            </div>
            <span style="font-size:12px;color:var(--bp-text-muted);">Click to apply</span>
        </div>
    </div>
@endif

<form method="POST" action="{{ route('portal.order') }}">
    @csrf
    <input type="hidden" name="from_user_panel" value="1">
    <div class="bp-grid bp-grid-sidebar">
        <div class="bp-card">
            <div class="bp-card-head">
                <h2 class="bp-card-title">Catalog ({{ $products->count() }})</h2>
                <span class="bp-badge bp-badge-emerald">Tax: {{ number_format((float)($profile->default_tax_rate ?? 18), 1) }}%</span>
            </div>
            <div class="bp-table-wrap">
                <table class="bp-table">
                    <thead><tr><th>Product / Service</th><th>Category</th><th>Stock</th><th>Unit Price</th><th style="width:105px;">Qty</th></tr></thead>
                    <tbody>
                    @forelse($products as $p)
                        @php $isFav = in_array($p->id, $favoriteIds ?? [], true); @endphp
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <button type="submit" form="bpFavForm-{{ $p->id }}" class="bp-btn bp-btn-sm bp-btn-outline" style="padding:3px 8px;" title="{{ $isFav ? 'Remove from Saved' : 'Save Favorite' }}">{{ $isFav ? '❤️' : '🤍' }}</button>
                                    @if($p->imageUrl())
                                        <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" style="width:52px;height:52px;border-radius:12px;object-fit:cover;border:1px solid var(--bp-border);flex-shrink:0;">
                                    @else
                                        <span style="width:52px;height:52px;border-radius:12px;background:var(--bp-emerald-soft);color:var(--bp-primary);display:inline-flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">{{ $p->type === 'service' ? '⚡' : '📦' }}</span>
                                    @endif
                                    <div>
                                        <div style="font-weight:700;">{{ $p->name }}</div>
                                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $p->sku }} · {{ $p->description }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="bp-badge bp-badge-slate">{{ $p->category }}</span></td>
                            <td><span class="bp-badge bp-badge-emerald">{{ $p->stock_quantity }} {{ $p->unit }}</span></td>
                            <td style="font-weight:700;">{{ $sym }}{{ number_format((float)$p->selling_price, 2) }}</td>
                            <td>
                                <input type="number" name="quantities[{{ $p->id }}]" value="0" min="0" max="{{ $p->stock_quantity }}" data-price="{{ $p->selling_price }}" class="bp-input bp-portal-qty" style="padding:6px 8px;">
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No in-stock items match your filter.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bp-card" style="height:fit-content;">
            <div class="bp-card-head"><h2 class="bp-card-title">Checkout Summary</h2></div>
            <div class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
                <input type="hidden" name="name" value="{{ $user->name }}">
                <input type="hidden" name="email" value="{{ $user->email }}">
                <div class="bp-field">
                    <label class="bp-label">Ordering As</label>
                    <div style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);">
                        <x-user-avatar :user="$user" :size="32" />
                        <div style="font-size:12.5px;">
                            <div style="font-weight:700;">{{ $user->name }}</div>
                            <div style="color:var(--bp-text-muted);">{{ $user->email }}</div>
                        </div>
                    </div>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Phone Number *</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone ?: $customer?->phone) }}" class="bp-input" required>
                </div>
                <div class="bp-form-grid">
                    <div class="bp-field">
                        <label class="bp-label">City</label>
                        <input type="text" name="city" value="{{ old('city', $customer?->city) }}" class="bp-input">
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Address</label>
                        <input type="text" name="address" value="{{ old('address', $customer?->address) }}" class="bp-input">
                    </div>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Promo / Coupon Code</label>
                    <div style="display:flex;gap:6px;">
                        <input type="text" name="coupon_code" id="bpCouponInput" placeholder="e.g. SAVE10" class="bp-input" style="text-transform:uppercase;">
                        <button type="button" id="bpApplyCouponBtn" class="bp-btn bp-btn-sm bp-btn-outline">Apply</button>
                    </div>
                    <div id="bpCouponFeedback" style="font-size:12px;"></div>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Notes</label>
                    <textarea name="notes" rows="2" class="bp-textarea"></textarea>
                </div>
                <div style="padding:12px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);border-radius:10px;display:flex;flex-direction:column;gap:6px;">
                    <div style="display:flex;justify-content:space-between;font-size:13px;"><span>Subtotal</span><strong id="bpPortalSubtotal">{{ $sym }}0.00</strong></div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--bp-emerald);"><span>Discount</span><strong id="bpPortalDiscount">-{{ $sym }}0.00</strong></div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;"><span>Tax</span><span id="bpPortalTax">{{ $sym }}0.00</span></div>
                    <div style="display:flex;justify-content:space-between;font-size:16px;font-weight:800;border-top:1px solid var(--bp-border);padding-top:6px;">
                        <span>Total</span><span style="color:var(--bp-teal);" id="bpPortalTotal">{{ $sym }}0.00</span>
                    </div>
                </div>
                <button type="submit" class="bp-btn bp-btn-emerald" style="width:100%;padding:11px;">Place Order Now</button>
            </div>
        </div>
    </div>
</form>

@foreach($products as $p)
    <form id="bpFavForm-{{ $p->id }}" method="POST" action="{{ route('user.favorites.toggle', $p) }}" style="display:none;">@csrf</form>
@endforeach

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sym = @json($sym);
    const taxRate = {{ (float)($profile->default_tax_rate ?? 18) }};
    const checkCouponUrl = @json(route('portal.check-coupon'));
    const inputs = document.querySelectorAll('.bp-portal-qty');
    const couponInput = document.getElementById('bpCouponInput');
    const applyBtn = document.getElementById('bpApplyCouponBtn');
    const feedback = document.getElementById('bpCouponFeedback');
    let activeDiscount = 0;

    function getSubtotal() {
        let sub = 0;
        inputs.forEach(inp => {
            sub += Math.max(0, parseInt(inp.value || 0, 10)) * parseFloat(inp.dataset.price || 0);
        });
        return sub;
    }

    function updateTotals() {
        const sub = getSubtotal();
        const disc = Math.min(activeDiscount, sub);
        const taxable = Math.max(0, sub - disc);
        const tax = taxable * (taxRate / 100);
        document.getElementById('bpPortalSubtotal').textContent = sym + sub.toFixed(2);
        document.getElementById('bpPortalDiscount').textContent = '-' + sym + disc.toFixed(2);
        document.getElementById('bpPortalTax').textContent = sym + tax.toFixed(2);
        document.getElementById('bpPortalTotal').textContent = sym + (taxable + tax).toFixed(2);
    }

    async function validateCoupon() {
        const code = (couponInput?.value || '').trim();
        if (!code) { activeDiscount = 0; feedback.textContent = ''; updateTotals(); return; }
        try {
            const res = await fetch(`${checkCouponUrl}?code=${encodeURIComponent(code)}&subtotal=${getSubtotal()}`);
            const data = await res.json();
            activeDiscount = data.valid ? parseFloat(data.discount || 0) : 0;
            feedback.style.color = data.valid ? 'var(--bp-emerald)' : 'var(--bp-rose)';
            feedback.textContent = data.message;
        } catch { activeDiscount = 0; }
        updateTotals();
    }

    inputs.forEach(inp => inp.addEventListener('input', () => (couponInput?.value || '').trim() ? validateCoupon() : updateTotals()));
    applyBtn?.addEventListener('click', validateCoupon);
    document.querySelectorAll('.bp-coupon-chip').forEach(c => c.addEventListener('click', () => {
        couponInput.value = c.dataset.code || '';
        validateCoupon();
    }));
});
</script>
@endsection
