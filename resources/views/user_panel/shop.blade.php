@extends('layouts.user')
@section('title', 'Shop Catalog')

@section('content')
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head" style="margin-bottom:14px;">
    <div>
        <h1 class="bp-page-title">Shop Products &amp; Services</h1>
        <p class="bp-page-sub">Select items, apply any active promo coupon, and place an order directly into your account</p>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <input type="search" id="bpShopLiveSearch" value="{{ request('q') }}" placeholder="Search catalog..." class="bp-input" style="width:190px;">
        <a href="{{ route('user.shop', ['favorites_only' => request()->boolean('favorites_only') ? null : 1]) }}" class="bp-btn bp-btn-sm {{ request()->boolean('favorites_only') ? 'bp-btn-primary' : 'bp-btn-outline' }}">
            {{ request()->boolean('favorites_only') ? '❤️ Saved Only' : '🤍 Saved' }}
        </a>
        <button type="button" data-cart-open class="bp-btn bp-btn-sm bp-btn-soft">
            🛒 Cart (<span id="bpShopCartBadge">0</span>)
        </button>
    </div>
</div>

@foreach($products as $p)
    <form id="bpFavForm-{{ $p->id }}" method="POST" action="{{ route('user.favorites.toggle', $p) }}" style="display:none;">@csrf</form>
@endforeach

<div class="bp-cat-pills" aria-label="Filter by Category">
    <button type="button" class="bp-cat-pill active" data-cat-filter="">All ({{ $products->count() }})</button>
    @foreach($categories as $cat)
        <button type="button" class="bp-cat-pill" data-cat-filter="{{ strtolower($cat) }}">{{ $cat }}</button>
    @endforeach
</div>

@if($activeCoupons->isNotEmpty())
    <div class="bp-card" style="margin-bottom:18px;border-left:4px solid var(--bp-emerald);">
        <div class="bp-card-body" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:12px 18px;">
            <div style="font-size:13.5px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                <strong>Promo Codes:</strong>
                @foreach($activeCoupons as $cp)
                    <button type="button" class="bp-badge bp-badge-emerald bp-coupon-chip" data-code="{{ $cp->code }}" style="border:none;cursor:pointer;">
                        {{ $cp->code }} ({{ $cp->discount_type === 'percent' ? number_format((float)$cp->discount_value, 0).'%' : $sym.number_format((float)$cp->discount_value, 0) }} OFF)
                    </button>
                @endforeach
            </div>
            <span style="font-size:12px;color:var(--bp-text-muted);">Tap a code to apply inside Cart</span>
        </div>
    </div>
@endif

<form method="POST" action="{{ route('portal.order') }}" id="bpShopOrderForm">
    @csrf
    <input type="hidden" name="from_user_panel" value="1">

    <div class="bp-catalog-grid" id="bpShopCatalogGrid">
        @forelse($products as $p)
            @php
                $isFav = in_array($p->id, $favoriteIds ?? [], true);
                $initQty = max(0, (int) old('quantities.'.$p->id, 0));
                $hasImg = (bool) $p->imageUrl();
                $revCount = (int) ($p->approved_reviews_count ?? 0);
                $revAvg = $revCount > 0 ? round((float) ($p->approved_rating_avg ?? 0), 1) : 0;
            @endphp
            <div class="bp-item-card {{ $initQty > 0 ? 'in-cart' : '' }}"
                 data-product-open="{{ $p->id }}"
                 style="cursor:pointer;"
                 data-cat="{{ strtolower($p->category ?? '') }}"
                 data-search="{{ strtolower($p->name.' '.$p->sku.' '.$p->category.' '.$p->brand.' '.$p->description) }}">
                <div class="bp-item-media {{ $hasImg ? '' : 'is-placeholder' }}">
                    @if($hasImg)
                        <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}">
                    @else
                        <span style="font-size:32px;opacity:0.85;">{{ $p->type === 'service' ? '⚡' : '📦' }}</span>
                    @endif
                    <div class="bp-item-pills">
                        <span class="bp-pill-overlay">{{ $p->category ?: 'Catalog' }}</span>
                        <span class="bp-pill-dark">{{ $p->stock_quantity <= ($p->low_stock_threshold ?? 5) ? "Only {$p->stock_quantity} left" : 'In Stock' }}</span>
                    </div>
                    <button type="submit" form="bpFavForm-{{ $p->id }}" style="position:absolute;bottom:8px;right:8px;width:30px;height:30px;border-radius:999px;background:rgba(15,23,42,0.82);color:#fff;border:1px solid rgba(255,255,255,0.22);cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:13px;" title="{{ $isFav ? 'Remove from Saved' : 'Save Favorite' }}">{{ $isFav ? '❤️' : '🤍' }}</button>
                </div>

                <div style="flex:1;display:flex;flex-direction:column;gap:4px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;">
                        <span style="font-size:10.5px;font-weight:700;color:var(--bp-text-muted);">{{ $p->brand ? $p->brand.' · ' : '' }}{{ $p->sku }}</span>
                        <span style="font-size:11px;font-weight:700;color:var(--bp-amber);">
                            {{ $revCount > 0 ? "★ {$revAvg} ({$revCount})" : '★ New' }}
                        </span>
                    </div>
                    <h3 style="margin:0;font-size:15.5px;font-weight:700;color:var(--bp-text);line-height:1.3;">{{ $p->name }}</h3>
                    @if($p->description)
                        <p class="bp-item-desc-mobile-hide" style="margin:2px 0 0;font-size:12px;color:var(--bp-text-muted);">{{ \Illuminate\Support\Str::limit($p->description, 75) }}</p>
                    @endif
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:4px;">
                        @if(($p->warranty_months ?? 0) > 0)
                            <span class="bp-badge bp-badge-indigo" style="font-size:10px;padding:2px 7px;">🛡️ {{ $p->warranty_months }}M Warranty</span>
                        @endif
                        <button type="button" data-product-btn="{{ $p->id }}" style="background:none;border:none;padding:0;font-size:11px;font-weight:700;color:var(--bp-primary);cursor:pointer;">Specs &amp; Reviews →</button>
                    </div>
                </div>

                <div class="bp-item-card-footer" style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:8px;border-top:1px solid var(--bp-border);">
                    <div style="font-size:17.5px;font-weight:800;color:var(--bp-primary);">{{ $sym }}{{ number_format((float)$p->selling_price, 2) }}</div>

                    <button type="button"
                            class="bp-btn bp-btn-sm bp-btn-emerald bp-add-one-btn"
                            style="{{ $initQty > 0 ? 'display:none;' : '' }}padding:7px 13px;">
                        + Add
                    </button>

                    <div class="bp-stepper-inline bp-qty-controls" style="{{ $initQty > 0 ? '' : 'display:none;' }}">
                        <button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-qty-minus" style="padding:3px 9px;border:none;">−</button>
                        <input type="number" name="quantities[{{ $p->id }}]" value="{{ $initQty }}" min="0" max="{{ $p->stock_quantity }}" data-price="{{ $p->selling_price }}" data-name="{{ $p->name }}" class="bp-input bp-portal-qty" style="width:40px;text-align:center;padding:3px 2px;border:none;background:transparent;font-weight:700;">
                        <button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-qty-plus" style="padding:3px 9px;border:none;">+</button>
                    </div>
                </div>
            </div>
        @empty
            <div class="bp-card" style="grid-column:1 / -1;">
                <div class="bp-empty">No in-stock items match your filter.</div>
            </div>
        @endforelse
    </div>

    <!-- Slide-Over Checkout Drawer -->
    <div id="bpCartBackdrop" class="bp-drawer-backdrop" style="z-index:1085;"></div>
    <aside id="bpCartDrawer" class="bp-cart-drawer" aria-label="Cart and Checkout Summary">
        <div class="bp-cart-drawer-head">
            <div>
                <div class="bp-card-title" style="font-size:16.5px;">Checkout Summary</div>
                <div style="font-size:11.5px;color:var(--bp-text-muted);">Ordering as {{ $user->name }}</div>
            </div>
            <button type="button" data-cart-close class="bp-btn bp-btn-sm bp-btn-outline">✕</button>
        </div>
        <div class="bp-cart-drawer-body">
            <div id="bpCartLines" style="display:flex;flex-direction:column;gap:7px;">
                <div style="padding:14px;text-align:center;border-radius:10px;background:var(--bp-surface-alt);border:1px dashed var(--bp-border);color:var(--bp-text-muted);font-size:12.5px;">
                    Tap <strong>+ Add</strong> on products to fill your cart.
                </div>
            </div>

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
            <div class="bp-field">
                <label class="bp-label">City</label>
                <input type="text" name="city" value="{{ old('city', $customer?->city) }}" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Address</label>
                <input type="text" name="address" value="{{ old('address', $customer?->address) }}" class="bp-input">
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
            <div style="padding:12px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);border-radius:12px;display:flex;flex-direction:column;gap:6px;">
                <div style="display:flex;justify-content:space-between;font-size:13px;"><span>Subtotal</span><strong id="bpPortalSubtotal">{{ $sym }}0.00</strong></div>
                <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--bp-emerald);"><span>Discount</span><strong id="bpPortalDiscount">-{{ $sym }}0.00</strong></div>
                <div style="display:flex;justify-content:space-between;font-size:13px;"><span>Tax</span><span id="bpPortalTax">{{ $sym }}0.00</span></div>
                <div style="display:flex;justify-content:space-between;font-size:16px;font-weight:800;border-top:1px solid var(--bp-border);padding-top:6px;">
                    <span>Total</span><span style="color:var(--bp-teal);" id="bpPortalTotal">{{ $sym }}0.00</span>
                </div>
            </div>
            <button type="submit" class="bp-btn bp-btn-emerald" style="width:100%;padding:12px;">Place Order Now</button>
        </div>
    </aside>
</form>

<!-- Floating Quick Cart Bar -->
<div id="bpFloatingCart" class="bp-floating-cart" role="region" aria-label="Quick Cart Bar">
    <div>
        <div id="bpFloatingCartCount" style="font-size:11.5px;opacity:0.9;font-weight:700;">0 items selected</div>
        <div id="bpFloatingCartTotal" style="font-size:18px;font-weight:800;line-height:1.15;">{{ $sym }}0.00</div>
    </div>
    <button type="button" data-cart-open class="bp-btn bp-btn-sm" style="background:#ffffff;color:#312E81;font-weight:800;border-radius:10px;padding:9px 16px;">
        Checkout →
    </button>
</div>

@include('partials.product-detail-modal', ['products' => $products, 'profile' => $profile])

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sym = @json($sym);
    const taxRate = {{ (float)($profile->default_tax_rate ?? 18) }};
    const checkCouponUrl = @json(route('portal.check-coupon'));
    const inputs = document.querySelectorAll('.bp-portal-qty');
    const couponInput = document.getElementById('bpCouponInput');
    const applyBtn = document.getElementById('bpApplyCouponBtn');
    const feedback = document.getElementById('bpCouponFeedback');
    const cartDrawer = document.getElementById('bpCartDrawer');
    const cartBackdrop = document.getElementById('bpCartBackdrop');
    const floatingCart = document.getElementById('bpFloatingCart');
    const cartLinesEl = document.getElementById('bpCartLines');
    const cartBadge = document.getElementById('bpShopCartBadge');
    let activeDiscount = 0;

    function openCart() { cartDrawer?.classList.add('open'); cartBackdrop?.classList.add('open'); }
    function closeCart() { cartDrawer?.classList.remove('open'); cartBackdrop?.classList.remove('open'); }
    document.querySelectorAll('[data-cart-open]').forEach(b => b.addEventListener('click', openCart));
    document.querySelectorAll('[data-cart-close]').forEach(b => b.addEventListener('click', closeCart));
    cartBackdrop?.addEventListener('click', closeCart);

    let currentCat = '';
    const liveSearch = document.getElementById('bpShopLiveSearch');
    function filterShop() {
        const q = (liveSearch?.value || '').trim().toLowerCase();
        document.querySelectorAll('#bpShopCatalogGrid .bp-item-card').forEach(card => {
            const matchesCat = !currentCat || (card.dataset.cat || '') === currentCat;
            const matchesQ = !q || (card.dataset.search || '').includes(q);
            card.style.display = (matchesCat && matchesQ) ? '' : 'none';
        });
    }
    document.querySelectorAll('[data-cat-filter]').forEach(pill => {
        pill.addEventListener('click', () => {
            currentCat = pill.dataset.catFilter || '';
            document.querySelectorAll('[data-cat-filter]').forEach(p => p.classList.toggle('active', p === pill));
            filterShop();
        });
    });
    liveSearch?.addEventListener('input', filterShop);

    function getSubtotal() {
        let sub = 0;
        inputs.forEach(inp => { sub += Math.max(0, parseInt(inp.value || 0, 10)) * parseFloat(inp.dataset.price || 0); });
        return sub;
    }

    function updateTotals() {
        let count = 0;
        const lines = [];
        inputs.forEach(inp => {
            const card = inp.closest('.bp-item-card');
            const q = Math.max(0, parseInt(inp.value || 0, 10));
            const price = parseFloat(inp.dataset.price || 0);
            if (card) {
                card.classList.toggle('in-cart', q > 0);
                const addBtn = card.querySelector('.bp-add-one-btn');
                const stepper = card.querySelector('.bp-qty-controls');
                if (addBtn) addBtn.style.display = q > 0 ? 'none' : '';
                if (stepper) stepper.style.display = q > 0 ? 'inline-flex' : 'none';
            }
            if (q > 0) {
                count += q;
                lines.push({ name: inp.dataset.name || 'Item', qty: q, lineTotal: q * price, input: inp });
            }
        });

        const sub = getSubtotal();
        const disc = Math.min(activeDiscount, sub);
        const taxable = Math.max(0, sub - disc);
        const tax = taxable * (taxRate / 100);
        const total = taxable + tax;

        document.getElementById('bpPortalSubtotal').textContent = sym + sub.toFixed(2);
        document.getElementById('bpPortalDiscount').textContent = '-' + sym + disc.toFixed(2);
        document.getElementById('bpPortalTax').textContent = sym + tax.toFixed(2);
        document.getElementById('bpPortalTotal').textContent = sym + total.toFixed(2);
        if (cartBadge) cartBadge.textContent = String(count);

        if (floatingCart) {
            floatingCart.classList.toggle('visible', count > 0);
            document.getElementById('bpFloatingCartCount').textContent = count === 1 ? '1 item in cart' : `${count} items in cart`;
            document.getElementById('bpFloatingCartTotal').textContent = sym + total.toFixed(2);
        }
        if (cartLinesEl) {
            if (lines.length === 0) {
                cartLinesEl.innerHTML = '<div style="padding:14px;text-align:center;border-radius:10px;background:var(--bp-surface-alt);border:1px dashed var(--bp-border);color:var(--bp-text-muted);font-size:12.5px;">Tap <strong>+ Add</strong> on products to fill your cart.</div>';
            } else {
                cartLinesEl.innerHTML = '';
                lines.forEach(item => {
                    const row = document.createElement('div');
                    row.className = 'bp-cart-line';
                    row.innerHTML = `
                        <div style="min-width:0;">
                            <div style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${item.name.replace(/</g, '&lt;')}</div>
                            <div style="font-size:11.5px;color:var(--bp-text-muted);">Qty: ${item.qty}</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                            <strong>${sym}${item.lineTotal.toFixed(2)}</strong>
                            <button type="button" class="bp-btn bp-btn-sm bp-btn-outline" style="padding:2px 7px;font-size:11px;">✕</button>
                        </div>
                    `;
                    row.querySelector('button').addEventListener('click', () => { item.input.value = 0; item.input.dispatchEvent(new Event('input')); });
                    cartLinesEl.appendChild(row);
                });
            }
        }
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
    document.querySelectorAll('.bp-add-one-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const inp = btn.closest('.bp-item-card')?.querySelector('.bp-portal-qty');
            if (!inp) return;
            inp.value = 1;
            inp.dispatchEvent(new Event('input'));
        });
    });
    document.querySelectorAll('.bp-qty-plus').forEach(btn => {
        btn.addEventListener('click', () => {
            const inp = btn.parentElement.querySelector('.bp-portal-qty');
            if (!inp) return;
            const max = parseInt(inp.getAttribute('max') || '9999', 10);
            inp.value = Math.min(max, (parseInt(inp.value || '0', 10) || 0) + 1);
            inp.dispatchEvent(new Event('input'));
        });
    });
    document.querySelectorAll('.bp-qty-minus').forEach(btn => {
        btn.addEventListener('click', () => {
            const inp = btn.parentElement.querySelector('.bp-portal-qty');
            if (!inp) return;
            inp.value = Math.max(0, (parseInt(inp.value || '0', 10) || 0) - 1);
            inp.dispatchEvent(new Event('input'));
        });
    });
    applyBtn?.addEventListener('click', validateCoupon);
    document.querySelectorAll('.bp-coupon-chip').forEach(c => c.addEventListener('click', () => {
        couponInput.value = c.dataset.code || '';
        validateCoupon();
        openCart();
    }));
    updateTotals();
});
</script>
@endsection
