<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Storefront &amp; Customer Portal · {{ $profile->business_name }}</title>
    @if(!empty($profile->favicon_path))
        <link rel="icon" href="{{ asset($profile->favicon_path) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}?v={{ @filemtime(public_path('css/bizpilot.css')) }}">
    <script>try{var t=localStorage.getItem('bp_theme')||'dark';document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
</head>
<body class="bp-portal-body" id="top">
<div class="bp-live-bg" aria-hidden="true">
    <canvas class="bp-live-canvas"></canvas>
    <span class="bp-live-orb bp-live-orb-a"></span>
    <span class="bp-live-orb bp-live-orb-b"></span>
    <span class="bp-live-orb bp-live-orb-c"></span>
    <div class="bp-live-grid"></div>
</div>
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<header class="bp-portal-header">
    <div class="bp-portal-header-inner">
        <a href="{{ route('portal.index') }}" style="display:flex;align-items:center;gap:10px;text-decoration:none;min-width:0;">
            @if(!empty($profile->logo_path))
                <img src="{{ asset($profile->logo_path) }}" alt="Logo" style="width:36px;height:36px;border-radius:10px;object-fit:cover;flex-shrink:0;">
            @else
                <div class="bp-brand-logo" style="width:36px;height:36px;font-size:14px;">BP</div>
            @endif
            <div class="bp-brand-text-desktop">
                <div class="bp-wordmark" style="font-size:16px;">{{ $profile->business_name }}</div>
                <div style="font-size:11px;color:var(--bp-text-muted);">Storefront · GST Billing &amp; Support</div>
            </div>
        </a>

        <nav class="bp-user-nav-pills" aria-label="Storefront Navigation">
            <a href="#catalog" data-tab-link="catalog" class="bp-user-pill active">Catalog</a>
            <a href="#track" data-tab-link="track" class="bp-user-pill">Track Invoice</a>
            <a href="{{ route('portal.history') }}" class="bp-user-pill">Orders</a>
            <a href="#support" data-tab-link="support" class="bp-user-pill">Support</a>
        </nav>

        <div style="display:flex;gap:7px;align-items:center;flex-shrink:0;">
            <button type="button" data-cart-open class="bp-btn bp-btn-sm bp-btn-outline" title="Open Cart & Checkout">
                🛒 <span class="bp-hide-mobile">Cart</span>
                <span id="bpHeaderCartBadge" class="bp-badge bp-badge-rose" style="display:none;padding:1px 7px;">0</span>
            </button>
            <button type="button" id="bpThemeToggle" class="bp-btn bp-btn-sm bp-btn-outline">☀️ Light</button>
            @auth
                @if(auth()->user()->isPortalUser())
                    <a href="{{ route('user.dashboard') }}" class="bp-btn bp-btn-sm bp-btn-primary">My Panel</a>
                @else
                    <a href="{{ route('dashboard') }}" class="bp-btn bp-btn-sm bp-btn-primary">Dashboard</a>
                @endif
            @else
                <a href="{{ route('user.login') }}" class="bp-btn bp-btn-sm bp-btn-primary">Sign In</a>
            @endauth
            <button type="button" class="bp-mobile-toggle bp-mobile-only-flex" data-drawer-open aria-label="Open Navigation Menu">☰</button>
        </div>
    </div>
</header>

<!-- Mobile Slide-Out Drawer -->
<div id="bpDrawerBackdrop" class="bp-drawer-backdrop"></div>
<aside id="bpMobileDrawer" class="bp-mobile-drawer" aria-label="Portal Navigation">
    <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:14px;border-bottom:1px solid var(--bp-border);margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <div class="bp-brand-logo" style="width:34px;height:34px;font-size:13px;">BP</div>
            <div class="bp-wordmark" style="font-size:15px;">{{ $profile->business_name }}</div>
        </div>
        <button type="button" data-drawer-close class="bp-btn bp-btn-sm bp-btn-outline">✕</button>
    </div>
    <div style="display:flex;flex-direction:column;gap:7px;">
        <button type="button" data-tab-link="catalog" data-drawer-close class="bp-btn bp-btn-outline" style="justify-content:flex-start;">🛍️ Browse Catalog</button>
        <button type="button" data-cart-open data-drawer-close class="bp-btn bp-btn-outline" style="justify-content:flex-start;">🛒 View Cart &amp; Checkout</button>
        <button type="button" data-tab-link="track" data-drawer-close class="bp-btn bp-btn-outline" style="justify-content:flex-start;">🧾 Track Invoice Status</button>
        <a href="{{ route('portal.history') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">📦 Order &amp; Ticket History</a>
        <button type="button" data-tab-link="support" data-drawer-close class="bp-btn bp-btn-outline" style="justify-content:flex-start;">💬 Open Support Ticket</button>
        <hr style="border:none;border-top:1px solid var(--bp-border);margin:6px 0;">
        @auth
            <a href="{{ auth()->user()->isPortalUser() ? route('user.dashboard') : route('dashboard') }}" class="bp-btn bp-btn-primary">Open My Dashboard</a>
        @else
            <a href="{{ route('user.login') }}" class="bp-btn bp-btn-primary">Customer Sign In</a>
            <a href="{{ route('user.register') }}" class="bp-btn bp-btn-soft">Create Customer Account</a>
            <a href="{{ route('login') }}" class="bp-btn bp-btn-outline">Team / Admin Login</a>
        @endauth
    </div>
</aside>

<main class="bp-portal-main">
    @if(session('success'))
        <div class="bp-alert bp-alert-success">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-weight:700;color:inherit;">×</button>
        </div>
    @endif
    @if(session('error'))
        <div class="bp-alert bp-alert-error">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-weight:700;color:inherit;">×</button>
        </div>
    @endif
    @if($errors->any())
        <div class="bp-alert bp-alert-error">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <!-- Cinematic Spotlight Hero Banner (Balanced 2-col on Desktop, Compact on Mobile) -->
    <section class="bp-spotlight" style="padding:32px 30px;margin-bottom:18px;">
        <div class="bp-spotlight-grid">
            <div>
                <div class="bp-eyebrow-pill" style="margin-bottom:12px;">✦ LIVE COMMERCE · GST &amp; UPI</div>
                <h1 class="bp-spotlight-title" style="max-width:540px;">
                    Products, GST invoices &amp; <span class="bp-serif-italic">instant pay</span>
                </h1>
                <p class="bp-spotlight-lead">
                    Browse live stock from {{ $profile->business_name }}, add items in one tap, and get instant PDF GST invoices with UPI QR checkout.
                </p>
                <div class="bp-spotlight-actions">
                    <button type="button" data-tab-link="catalog" class="bp-btn bp-btn-primary" style="padding:11px 22px;border-radius:12px;">Browse Catalog</button>
                    <button type="button" data-tab-link="track" class="bp-btn bp-btn-dark-pill" style="padding:11px 22px;border-radius:12px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        Track Invoice
                    </button>
                </div>
            </div>

            <div class="bp-hero-quickcards">
                <button type="button" data-tab-link="catalog" class="bp-quickcard" style="text-align:left;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div class="bp-quickcard-icon">🛍️</div>
                        <div>
                            <div style="font-weight:700;font-size:14px;">Explore Live Catalog ({{ $products->count() }})</div>
                            <div style="font-size:12px;color:#94A3B8;">Filter by category &amp; build cart in 1 click</div>
                        </div>
                    </div>
                    <span style="color:#FFA8B6;font-weight:700;">→</span>
                </button>
                <button type="button" data-tab-link="track" class="bp-quickcard" style="text-align:left;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div class="bp-quickcard-icon">🧾</div>
                        <div>
                            <div style="font-weight:700;font-size:14px;">Track Order &amp; Download PDF</div>
                            <div style="font-size:12px;color:#94A3B8;">Instant status check &amp; UPI QR pay link</div>
                        </div>
                    </div>
                    <span style="color:#FFA8B6;font-weight:700;">→</span>
                </button>
                <button type="button" data-tab-link="support" class="bp-quickcard" style="text-align:left;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div class="bp-quickcard-icon">💬</div>
                        <div>
                            <div style="font-weight:700;font-size:14px;">24/7 Support Help Desk</div>
                            <div style="font-size:12px;color:#94A3B8;">Raise a ticket &amp; track replies online</div>
                        </div>
                    </div>
                    <span style="color:#FFA8B6;font-weight:700;">→</span>
                </button>
            </div>
        </div>
    </section>

    <!-- Editorial Serif Luxury Stat Bar -->
    <section class="bp-stat-strip" aria-label="Storefront highlights" style="margin-bottom:20px;">
        <div class="bp-stat-cell">
            <div class="bp-stat-num">{{ $products->count() }}+</div>
            <div class="bp-stat-label">LIVE ITEMS</div>
            <div class="bp-stat-sub">Ready to order</div>
        </div>
        <div class="bp-stat-cell">
            <div class="bp-stat-num">{{ number_format((float)($profile->default_tax_rate ?? 18), 0) }}%</div>
            <div class="bp-stat-label">GST COMPLIANT</div>
            <div class="bp-stat-sub">Auto HSN &amp; PDF</div>
        </div>
        <div class="bp-stat-cell">
            @if($activeCoupons->isNotEmpty())
                <div class="bp-stat-num">{{ $activeCoupons->count() }}</div>
                <div class="bp-stat-label">PROMO OFFERS</div>
                <div class="bp-stat-sub">Instant discounts</div>
            @else
                <div class="bp-stat-num">UPI QR</div>
                <div class="bp-stat-label">ZERO-FEE PAY</div>
                <div class="bp-stat-sub">Direct checkout</div>
            @endif
        </div>
        <div class="bp-stat-cell">
            <div class="bp-stat-num">24/7</div>
            <div class="bp-stat-label">SUPPORT DESK</div>
            <div class="bp-stat-sub">Live ticket updates</div>
        </div>
    </section>

    <!-- Active Announcements & Coupons -->
    @if($announcements->isNotEmpty())
        <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
            @foreach($announcements as $ann)
                <div class="bp-alert {{ $ann->type === 'success' ? 'bp-alert-success' : ($ann->type === 'warning' ? 'bp-alert-error' : '') }}" style="{{ $ann->type === 'info' ? 'background:var(--bp-primary-soft);color:var(--bp-text);border:1px solid rgba(248,68,100,0.35);' : '' }}margin-bottom:0;">
                    <span><strong>{{ $ann->title }}:</strong> {{ $ann->message }}</span>
                    <span class="bp-badge bp-badge-indigo">{{ strtoupper($ann->type) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if($activeCoupons->isNotEmpty())
        <div class="bp-card" style="margin-bottom:18px;border-left:4px solid var(--bp-primary);">
            <div class="bp-card-body" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:12px 16px;">
                <div style="font-size:13px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <strong>Promo Codes:</strong>
                    @foreach($activeCoupons as $cp)
                        <button type="button" class="bp-badge bp-badge-indigo bp-coupon-chip" data-code="{{ $cp->code }}" style="border:1px solid rgba(248,68,100,0.35);cursor:pointer;">
                            {{ $cp->code }} ({{ $cp->discount_type === 'percent' ? number_format((float)$cp->discount_value, 0).'%' : $sym.number_format((float)$cp->discount_value, 0) }} OFF)
                        </button>
                    @endforeach
                </div>
                <span style="font-size:12px;color:var(--bp-text-muted);">Tap a code to apply inside Cart</span>
            </div>
        </div>
    @endif

    <!-- Clean Section Switcher Tabs (Eliminates Endless 6000px Scroll) -->
    <div class="bp-section-tabs" role="tablist" aria-label="Portal Sections">
        <button type="button" class="bp-section-tab active" data-tab-btn="catalog" role="tab" aria-selected="true">🛍️ Catalog ({{ $products->count() }})</button>
        <button type="button" class="bp-section-tab" data-tab-btn="track" role="tab" aria-selected="false">🧾 Track Invoice</button>
        <button type="button" class="bp-section-tab" data-tab-btn="support" role="tab" aria-selected="false">💬 Support Desk</button>
        <a href="{{ route('portal.history') }}" class="bp-section-tab" style="text-decoration:none;">📦 Order History ↗</a>
    </div>

    <!-- ============ TAB 1: CATALOG + SLIDE-OVER CHECKOUT DRAWER ============ -->
    <section id="catalog" data-tab-panel="catalog" class="bp-view-panel">
        <form method="POST" action="{{ route('portal.order') }}" id="bpPortalOrderForm">
            @csrf

            <!-- Search & Instant Category Chips -->
            <div class="bp-page-head" style="margin-bottom:14px;">
                <div>
                    <h2 class="bp-page-title">Shop Catalog</h2>
                    <p class="bp-page-sub">Tap <strong>+ Add</strong> on any item, then open Cart to checkout</p>
                </div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;flex:1;max-width:420px;">
                    <input type="search" id="bpPortalLiveSearch" value="{{ request('q') }}" placeholder="Search products or SKU..." class="bp-input" style="flex:1;min-width:180px;">
                    <button type="button" data-cart-open class="bp-btn bp-btn-soft bp-btn-sm">
                        Checkout (<span id="bpCatalogCartCount">0</span>) →
                    </button>
                </div>
            </div>

            <div class="bp-cat-pills" aria-label="Filter by Category">
                <button type="button" class="bp-cat-pill active" data-cat-filter="">All ({{ $products->count() }})</button>
                @foreach($categories as $cat)
                    <button type="button" class="bp-cat-pill" data-cat-filter="{{ strtolower($cat) }}">{{ $cat }}</button>
                @endforeach
            </div>

            <!-- Responsive Product Grid (2-col Compact on Mobile, 3-col on Desktop) -->
            <div class="bp-catalog-grid" id="bpCatalogGrid">
                @forelse($products as $p)
                    @php
                        $initQty = max(0, (int) old('quantities.'.$p->id, 0));
                        $hasImg = (bool) $p->imageUrl();
                    @endphp
                    <div class="bp-item-card {{ $initQty > 0 ? 'in-cart' : '' }}"
                         data-cat="{{ strtolower($p->category ?? '') }}"
                         data-search="{{ strtolower($p->name.' '.$p->sku.' '.$p->category.' '.$p->description) }}">
                        <div class="bp-item-media {{ $hasImg ? '' : 'is-placeholder' }}">
                            @if($hasImg)
                                <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}">
                            @else
                                <span style="font-size:34px;opacity:0.9;">{{ $p->type === 'service' ? '⚡' : '📦' }}</span>
                            @endif
                            <div class="bp-item-pills">
                                <span class="bp-pill-overlay">{{ $p->category ?: 'Item' }}</span>
                                <span class="bp-pill-dark">{{ $p->stock_quantity }} {{ $p->unit }}</span>
                            </div>
                        </div>

                        <div style="flex:1;display:flex;flex-direction:column;gap:3px;">
                            <div style="font-size:10.5px;font-weight:700;color:var(--bp-text-muted);letter-spacing:0.04em;">{{ $p->sku }}</div>
                            <h3 class="bp-serif" style="margin:0;font-size:16.5px;font-weight:700;color:var(--bp-text);line-height:1.25;">{{ $p->name }}</h3>
                            @if($p->description)
                                <p class="bp-item-desc-mobile-hide" style="margin:2px 0 0;font-size:12px;color:var(--bp-text-muted);line-height:1.4;">{{ \Illuminate\Support\Str::limit($p->description, 75) }}</p>
                            @endif
                        </div>

                        <div class="bp-item-card-footer" style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:8px;border-top:1px solid var(--bp-border);">
                            <div class="bp-serif" style="font-size:18.5px;font-weight:700;color:var(--bp-primary);">{{ $sym }}{{ number_format((float)$p->selling_price, 2) }}</div>

                            <button type="button"
                                    class="bp-btn bp-btn-sm bp-btn-primary bp-add-one-btn"
                                    style="{{ $initQty > 0 ? 'display:none;' : '' }}padding:7px 13px;">
                                + Add
                            </button>

                            <div class="bp-stepper-inline bp-qty-controls" style="{{ $initQty > 0 ? '' : 'display:none;' }}">
                                <button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-qty-minus" style="padding:3px 9px;border:none;" aria-label="Decrease quantity">−</button>
                                <input type="number"
                                       name="quantities[{{ $p->id }}]"
                                       value="{{ $initQty }}"
                                       min="0"
                                       max="{{ $p->stock_quantity }}"
                                       data-price="{{ $p->selling_price }}"
                                       data-name="{{ $p->name }}"
                                       class="bp-input bp-portal-qty"
                                       style="width:40px;text-align:center;padding:3px 2px;border:none;background:transparent;font-weight:700;">
                                <button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-qty-plus" style="padding:3px 9px;border:none;" aria-label="Increase quantity">+</button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bp-card" style="grid-column:1 / -1;">
                        <div class="bp-empty">
                            <div class="bp-empty-icon">🛍️</div>
                            <div style="font-weight:700;color:var(--bp-text);">No in-stock products available right now.</div>
                        </div>
                    </div>
                @endforelse
            </div>

            <!-- Slide-Over Express Checkout Cart Drawer (keeps inputs inside #bpPortalOrderForm) -->
            <div id="bpCartBackdrop" class="bp-drawer-backdrop" style="z-index:1085;"></div>
            <aside id="bpCartDrawer" class="bp-cart-drawer" aria-label="Cart and Express Checkout">
                <div class="bp-cart-drawer-head">
                    <div>
                        <div class="bp-card-title" style="font-size:17px;">Your Cart &amp; Checkout</div>
                        <div style="font-size:11.5px;color:var(--bp-text-muted);">GST {{ number_format((float)($profile->default_tax_rate ?? 18), 0) }}% · Instant Invoice &amp; UPI QR</div>
                    </div>
                    <button type="button" data-cart-close class="bp-btn bp-btn-sm bp-btn-outline">✕</button>
                </div>

                <div class="bp-cart-drawer-body">
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        <div style="font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--bp-text-muted);">Selected Items</div>
                        <div id="bpCartLines" style="display:flex;flex-direction:column;gap:7px;">
                            <div style="padding:14px;text-align:center;border-radius:12px;background:var(--bp-bg);border:1px dashed var(--bp-border);color:var(--bp-text-muted);font-size:12.5px;">
                                Tap <strong>+ Add</strong> on products to fill your cart.
                            </div>
                        </div>
                    </div>

                    <div class="bp-field">
                        <label class="bp-label">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" placeholder="Your full name" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Email Address *</label>
                        <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" placeholder="Invoice will be emailed here" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Phone / WhatsApp Number *</label>
                        <input type="text" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" placeholder="+91 98765 43210" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Company (Optional)</label>
                        <input type="text" name="company" value="{{ old('company') }}" class="bp-input">
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">City</label>
                        <input type="text" name="city" value="{{ old('city') }}" class="bp-input">
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Address</label>
                        <input type="text" name="address" value="{{ old('address') }}" class="bp-input">
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Promo / Coupon Code</label>
                        <div style="display:flex;gap:6px;">
                            <input type="text" name="coupon_code" id="bpCouponInput" value="{{ old('coupon_code') }}" placeholder="e.g. SAVE10" class="bp-input" style="text-transform:uppercase;">
                            <button type="button" id="bpApplyCouponBtn" class="bp-btn bp-btn-sm bp-btn-outline">Apply</button>
                        </div>
                        <div id="bpCouponFeedback" style="font-size:12px;margin-top:4px;color:var(--bp-text-muted);"></div>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Delivery / Order Notes</label>
                        <textarea name="notes" rows="2" class="bp-textarea">{{ old('notes') }}</textarea>
                    </div>

                    <div style="padding:14px;background:var(--bp-bg);border:1.5px solid var(--bp-border);border-radius:14px;display:flex;flex-direction:column;gap:7px;">
                        <div style="display:flex;justify-content:space-between;font-size:13px;"><span>Subtotal</span><strong id="bpPortalSubtotal">{{ $sym }}0.00</strong></div>
                        <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--bp-emerald);"><span>Promo Discount</span><strong id="bpPortalDiscount">-{{ $sym }}0.00</strong></div>
                        <div style="display:flex;justify-content:space-between;font-size:13px;"><span>Tax ({{ number_format((float)($profile->default_tax_rate ?? 18), 1) }}%)</span><span id="bpPortalTax">{{ $sym }}0.00</span></div>
                        <div style="display:flex;justify-content:space-between;font-size:17px;font-weight:800;border-top:1px solid var(--bp-border);padding-top:8px;">
                            <span>Total Payable</span><span class="bp-serif" style="color:var(--bp-primary);font-size:20px;" id="bpPortalTotal">{{ $sym }}0.00</span>
                        </div>
                    </div>

                    <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;padding:13px;font-size:14.5px;">Place Self-Service Order</button>
                </div>
            </aside>
        </form>
    </section>

    <!-- ============ TAB 2: TRACK INVOICE ============ -->
    <section id="track" data-tab-panel="track" class="bp-view-panel" hidden>
        <div class="bp-card" style="max-width:680px;margin:0 auto;">
            <div class="bp-card-head">
                <h2 class="bp-card-title">Track Order &amp; Download Invoice (PDF)</h2>
                <a href="{{ route('portal.history') }}" class="bp-badge bp-badge-indigo" style="text-decoration:none;">Full History →</a>
            </div>
            <form method="GET" action="{{ route('portal.lookup') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:14px;">
                <p style="margin:0;font-size:13px;color:var(--bp-text-muted);">Enter your invoice number and email address to view live payment status, pay via UPI QR, or download a GST PDF invoice.</p>
                <div class="bp-field">
                    <label class="bp-label">Invoice Number *</label>
                    <input type="text" name="invoice_number" placeholder="e.g. INV-2026-0001" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Registered Customer Email *</label>
                    <input type="email" name="email" placeholder="you@example.com" class="bp-input" required>
                </div>
                <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;padding:12px;">Check Invoice Status</button>
            </form>
        </div>
    </section>

    <!-- ============ TAB 3: SUPPORT TICKET DESK ============ -->
    <section id="support" data-tab-panel="support" class="bp-view-panel" hidden>
        <div class="bp-card" style="max-width:740px;margin:0 auto;">
            <div class="bp-card-head">
                <h2 class="bp-card-title">Need Assistance? Open a Support Ticket</h2>
                <span class="bp-badge bp-badge-indigo">24h Response Desk</span>
            </div>
            <form method="POST" action="{{ route('portal.support') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:13px;">
                @csrf
                <div class="bp-form-grid">
                    <div class="bp-field">
                        <label class="bp-label">Your Name *</label>
                        <input type="text" name="customer_name" value="{{ old('customer_name', auth()->user()?->name) }}" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Your Email *</label>
                        <input type="email" name="customer_email" value="{{ old('customer_email', auth()->user()?->email) }}" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Category *</label>
                        <select name="category" class="bp-select">
                            <option value="order">Order Inquiry</option>
                            <option value="billing">Billing / Invoice</option>
                            <option value="product">Product Question</option>
                            <option value="refund">Refund / Return</option>
                            <option value="general">General Support</option>
                        </select>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Priority *</label>
                        <select name="priority" class="bp-select">
                            <option value="medium">Medium</option>
                            <option value="low">Low</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Subject *</label>
                    <input type="text" name="subject" value="{{ old('subject') }}" placeholder="Briefly describe your request..." class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Message *</label>
                    <textarea name="message" rows="3" placeholder="Include invoice or order number if applicable..." class="bp-textarea" required>{{ old('message') }}</textarea>
                </div>
                <div style="display:flex;justify-content:flex-end;">
                    <button type="submit" class="bp-btn bp-btn-primary">Submit Support Ticket</button>
                </div>
            </form>
        </div>
    </section>
</main>

<!-- Floating Sticky Cart Bar (Pops up whenever 1+ item is added) -->
<div id="bpFloatingCart" class="bp-floating-cart" role="region" aria-label="Quick Cart Bar">
    <div>
        <div id="bpFloatingCartCount" style="font-size:12px;opacity:0.92;font-weight:700;">0 items selected</div>
        <div id="bpFloatingCartTotal" class="bp-serif" style="font-size:19px;font-weight:700;line-height:1.15;">{{ $sym }}0.00</div>
    </div>
    <button type="button" data-cart-open class="bp-btn bp-btn-sm" style="background:#FFFFFF;color:#D9264B;font-weight:800;border-radius:11px;padding:9px 16px;">
        Checkout →
    </button>
</div>

<!-- Fixed Native Mobile Bottom Navigation Bar -->
<nav class="bp-mobile-bottom-nav" aria-label="Mobile Storefront Navigation">
    <a href="#top" data-tab-link="catalog" class="bp-bottom-tab active">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span>Home</span>
    </a>
    <button type="button" data-tab-link="catalog" class="bp-bottom-tab">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
        <span>Catalog</span>
    </button>
    <button type="button" data-tab-link="track" class="bp-bottom-tab">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        <span>Track</span>
    </button>
    <button type="button" data-tab-link="support" class="bp-bottom-tab">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span>Support</span>
    </button>
    <a href="{{ auth()->check() ? (auth()->user()->isPortalUser() ? route('user.dashboard') : route('dashboard')) : route('user.login') }}" class="bp-bottom-tab">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span>Account</span>
    </a>
</nav>

<script src="{{ asset('js/bizpilot.js') }}?v={{ @filemtime(public_path('js/bizpilot.js')) }}"></script>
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
    const headerCartBadge = document.getElementById('bpHeaderCartBadge');
    const catalogCartCount = document.getElementById('bpCatalogCartCount');
    let activeDiscount = 0;

    // 1. Clean Section Tab Switcher (Catalog / Track / Support)
    function activateTab(tabName) {
        document.querySelectorAll('[data-tab-panel]').forEach(p => {
            p.hidden = p.dataset.tabPanel !== tabName;
        });
        document.querySelectorAll('[data-tab-btn]').forEach(b => {
            const active = b.dataset.tabBtn === tabName;
            b.classList.toggle('active', active);
            b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        document.querySelectorAll('.bp-user-nav-pills [data-tab-link], .bp-mobile-bottom-nav [data-tab-link]').forEach(el => {
            el.classList.toggle('active', el.dataset.tabLink === tabName);
        });
        const target = document.querySelector(`[data-tab-panel="${tabName}"]`);
        if (target && tabName !== 'catalog') {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else if (tabName === 'catalog') {
            const catEl = document.getElementById('catalog');
            if (catEl && window.scrollY > 500) catEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    document.querySelectorAll('[data-tab-btn], [data-tab-link]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const name = btn.dataset.tabBtn || btn.dataset.tabLink;
            if (!name) return;
            e.preventDefault();
            activateTab(name);
        });
    });

    @if(old('subject') || $errors->has('subject') || $errors->has('customer_email'))
        activateTab('support');
    @elseif(request()->hash === 'track')
        activateTab('track');
    @elseif(old('name') || $errors->has('name') || $errors->has('phone') || $errors->has('quantities'))
        setTimeout(() => openCart(), 120);
    @endif
    if (window.location.hash === '#track') activateTab('track');
    if (window.location.hash === '#support') activateTab('support');

    // 2. Cart Drawer Controls
    function openCart() {
        cartDrawer?.classList.add('open');
        cartBackdrop?.classList.add('open');
    }
    function closeCart() {
        cartDrawer?.classList.remove('open');
        cartBackdrop?.classList.remove('open');
    }
    document.querySelectorAll('[data-cart-open]').forEach(b => b.addEventListener('click', openCart));
    document.querySelectorAll('[data-cart-close]').forEach(b => b.addEventListener('click', closeCart));
    cartBackdrop?.addEventListener('click', closeCart);

    // 3. Instant Category Pill + Live Search Filtering
    let currentCat = '';
    const liveSearch = document.getElementById('bpPortalLiveSearch');
    function applyCatalogFilters() {
        const q = (liveSearch?.value || '').trim().toLowerCase();
        document.querySelectorAll('#bpCatalogGrid .bp-item-card').forEach(card => {
            const matchesCat = !currentCat || (card.dataset.cat || '') === currentCat;
            const matchesQ = !q || (card.dataset.search || '').includes(q);
            card.style.display = (matchesCat && matchesQ) ? '' : 'none';
        });
    }
    document.querySelectorAll('[data-cat-filter]').forEach(pill => {
        pill.addEventListener('click', () => {
            currentCat = pill.dataset.catFilter || '';
            document.querySelectorAll('[data-cat-filter]').forEach(p => p.classList.toggle('active', p === pill));
            applyCatalogFilters();
        });
    });
    liveSearch?.addEventListener('input', applyCatalogFilters);

    // 4. Quantity Steppers, Cart Totals & Floating Cart Bar Sync
    function getSubtotal() {
        let sub = 0;
        inputs.forEach(inp => {
            const q = Math.max(0, parseInt(inp.value || 0, 10));
            sub += q * parseFloat(inp.dataset.price || 0);
        });
        return sub;
    }

    function syncCardUI(inp) {
        const card = inp.closest('.bp-item-card');
        if (!card) return;
        const q = Math.max(0, parseInt(inp.value || 0, 10));
        const addBtn = card.querySelector('.bp-add-one-btn');
        const stepper = card.querySelector('.bp-qty-controls');
        card.classList.toggle('in-cart', q > 0);
        if (addBtn) addBtn.style.display = q > 0 ? 'none' : '';
        if (stepper) stepper.style.display = q > 0 ? 'inline-flex' : 'none';
    }

    function updatePortalTotals() {
        let count = 0;
        const lines = [];
        inputs.forEach(inp => {
            syncCardUI(inp);
            const q = Math.max(0, parseInt(inp.value || 0, 10));
            const price = parseFloat(inp.dataset.price || 0);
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

        if (headerCartBadge) {
            headerCartBadge.style.display = count > 0 ? 'inline-flex' : 'none';
            headerCartBadge.textContent = String(count);
        }
        if (catalogCartCount) catalogCartCount.textContent = String(count);
        if (floatingCart) {
            floatingCart.classList.toggle('visible', count > 0);
            document.getElementById('bpFloatingCartCount').textContent = count === 1 ? '1 item in cart' : `${count} items in cart`;
            document.getElementById('bpFloatingCartTotal').textContent = sym + total.toFixed(2);
        }
        if (cartLinesEl) {
            if (lines.length === 0) {
                cartLinesEl.innerHTML = '<div style="padding:14px;text-align:center;border-radius:12px;background:var(--bp-bg);border:1px dashed var(--bp-border);color:var(--bp-text-muted);font-size:12.5px;">Tap <strong>+ Add</strong> on products to fill your cart.</div>';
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
                            <button type="button" class="bp-btn bp-btn-sm bp-btn-outline" style="padding:2px 7px;font-size:11px;" aria-label="Remove item">✕</button>
                        </div>
                    `;
                    row.querySelector('button').addEventListener('click', () => {
                        item.input.value = 0;
                        item.input.dispatchEvent(new Event('input'));
                    });
                    cartLinesEl.appendChild(row);
                });
            }
        }
    }

    async function validateCoupon() {
        const code = (couponInput?.value || '').trim();
        if (!code) {
            activeDiscount = 0;
            if (feedback) feedback.textContent = '';
            updatePortalTotals();
            return;
        }
        try {
            const res = await fetch(`${checkCouponUrl}?code=${encodeURIComponent(code)}&subtotal=${getSubtotal()}`);
            const data = await res.json();
            if (data.valid) {
                activeDiscount = parseFloat(data.discount || 0);
                feedback.style.color = 'var(--bp-emerald)';
                feedback.textContent = data.message + ` (-${sym}${activeDiscount.toFixed(2)})`;
            } else {
                activeDiscount = 0;
                feedback.style.color = 'var(--bp-rose)';
                feedback.textContent = data.message;
            }
        } catch {
            activeDiscount = 0;
        }
        updatePortalTotals();
    }

    inputs.forEach(inp => inp.addEventListener('input', () => {
        if ((couponInput?.value || '').trim()) {
            validateCoupon();
        } else {
            updatePortalTotals();
        }
    }));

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
    document.querySelectorAll('.bp-coupon-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            if (couponInput) {
                couponInput.value = chip.dataset.code || '';
                validateCoupon();
                openCart();
            }
        });
    });

    updatePortalTotals();
});
</script>
</body>
</html>