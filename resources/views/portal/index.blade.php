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
        <a href="{{ route('portal.index') }}" style="display:flex;align-items:center;gap:11px;text-decoration:none;min-width:0;">
            @if(!empty($profile->logo_path))
                <img src="{{ asset($profile->logo_path) }}" alt="Logo" style="width:36px;height:36px;border-radius:10px;object-fit:cover;flex-shrink:0;">
            @else
                <div class="bp-brand-logo" style="width:36px;height:36px;font-size:14px;">BP</div>
            @endif
            <div class="bp-brand-text-desktop">
                <div class="bp-wordmark" style="font-size:16.5px;">{{ $profile->business_name }} <span>Portal</span></div>
                <div style="font-size:11px;color:var(--bp-text-muted);">Live Storefront · Instant GST Invoices &amp; Support</div>
            </div>
        </a>

        <nav class="bp-user-nav-pills">
            <a href="#catalog" class="bp-user-pill active">Catalog</a>
            <a href="#track" class="bp-user-pill">Track Invoice</a>
            <a href="{{ route('portal.history') }}" class="bp-user-pill">Orders &amp; Tickets</a>
            <a href="#support" class="bp-user-pill">Support</a>
        </nav>

        <div style="display:flex;gap:8px;align-items:center;flex-shrink:0;">
            <button type="button" id="bpThemeToggle" class="bp-btn bp-btn-sm bp-btn-outline bp-hide-mobile">☀️ Light</button>
            @auth
                @if(auth()->user()->isPortalUser())
                    <a href="{{ route('user.dashboard') }}" class="bp-btn bp-btn-sm bp-btn-primary">My Panel</a>
                @else
                    <a href="{{ route('dashboard') }}" class="bp-btn bp-btn-sm bp-btn-primary">Dashboard</a>
                @endif
            @else
                <a href="{{ route('user.login') }}" class="bp-btn bp-btn-sm bp-btn-primary">Sign In</a>
                <a href="{{ route('login') }}" class="bp-btn bp-btn-sm bp-btn-outline bp-hide-mobile">Team Login</a>
            @endauth
            <button type="button" class="bp-mobile-toggle" data-drawer-open aria-label="Open Navigation Menu" style="display:inline-flex;">☰</button>
        </div>
    </div>
</header>

<!-- Mobile & Quick Navigation Drawer -->
<div id="bpDrawerBackdrop" class="bp-drawer-backdrop"></div>
<aside id="bpMobileDrawer" class="bp-mobile-drawer" aria-label="Portal Navigation">
    <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:14px;border-bottom:1px solid var(--bp-border);margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <div class="bp-brand-logo" style="width:34px;height:34px;font-size:13px;">BP</div>
            <div class="bp-wordmark" style="font-size:15px;">{{ $profile->business_name }}</div>
        </div>
        <button type="button" data-drawer-close class="bp-btn bp-btn-sm bp-btn-outline">✕</button>
    </div>
    <div style="display:flex;flex-direction:column;gap:6px;">
        <a href="#catalog" data-drawer-close class="bp-btn bp-btn-outline" style="justify-content:flex-start;">🛍️ Browse Catalog</a>
        <a href="#track" data-drawer-close class="bp-btn bp-btn-outline" style="justify-content:flex-start;">🧾 Track Invoice Status</a>
        <a href="{{ route('portal.history') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">📦 My Orders &amp; Tickets</a>
        <a href="#support" data-drawer-close class="bp-btn bp-btn-outline" style="justify-content:flex-start;">💬 Open Support Ticket</a>
        <button type="button" class="bp-btn bp-btn-outline bp-theme-toggle-btn" style="justify-content:flex-start;">☀️ Light</button>
        <hr style="border:none;border-top:1px solid var(--bp-border);margin:8px 0;">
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

    <!-- Cinematic Spotlight Hero Banner -->
    <section class="bp-spotlight">
        <div class="bp-spotlight-inner">
            <div style="max-width:650px;">
                <div class="bp-eyebrow-pill">
                    <span>✦</span>
                    <span>LIVE COMMERCE · GST BILLING · UPI INSTANT PAY</span>
                </div>
                <h1 class="bp-spotlight-title">
                    Order products &amp; invoices for <span class="bp-serif-italic">your business</span>
                </h1>
                <p class="bp-spotlight-lead">
                    Browse live stock from {{ $profile->business_name }}, unlock instant promo discounts, receive automated GST invoices, and pay seamlessly via UPI QR.
                </p>
                <div class="bp-spotlight-actions">
                    <a href="#catalog" class="bp-btn bp-btn-primary" style="padding:12px 24px;border-radius:13px;">Browse Catalog</a>
                    <a href="#track" class="bp-btn bp-btn-dark-pill" style="padding:12px 24px;border-radius:13px;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/></svg>
                        Track Invoice
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Editorial Serif Luxury Stat Bar (2x2 on Mobile, 4-col on Desktop) -->
    <section class="bp-stat-strip" aria-label="Storefront highlights">
        <div class="bp-stat-cell">
            <div class="bp-stat-num">{{ $products->count() }}+</div>
            <div class="bp-stat-label">LIVE ITEMS</div>
            <div class="bp-stat-sub">Ready for instant dispatch</div>
        </div>
        <div class="bp-stat-cell">
            <div class="bp-stat-num">{{ number_format((float)($profile->default_tax_rate ?? 18), 0) }}%</div>
            <div class="bp-stat-label">GST COMPLIANT</div>
            <div class="bp-stat-sub">Auto HSN &amp; PDF receipts</div>
        </div>
        <div class="bp-stat-cell">
            <div class="bp-stat-num">{{ $activeCoupons->count() }}</div>
            <div class="bp-stat-label">PROMO CODES</div>
            <div class="bp-stat-sub">One-click checkout savings</div>
        </div>
        <div class="bp-stat-cell">
            <div class="bp-stat-num">99.9%</div>
            <div class="bp-stat-label">INSTANT BILLING</div>
            <div class="bp-stat-sub">UPI QR &amp; email alerts</div>
        </div>
    </section>

    <!-- Active Storefront Announcements -->
    @if($announcements->isNotEmpty())
        <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:20px;">
            @foreach($announcements as $ann)
                <div class="bp-alert {{ $ann->type === 'success' ? 'bp-alert-success' : ($ann->type === 'warning' ? 'bp-alert-error' : '') }}" style="{{ $ann->type === 'info' ? 'background:var(--bp-primary-soft);color:var(--bp-text);border:1px solid rgba(248,68,100,0.35);' : '' }}margin-bottom:0;">
                    <span><strong>{{ $ann->title }}:</strong> {{ $ann->message }}</span>
                    <span class="bp-badge bp-badge-indigo">{{ strtoupper($ann->type) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Active Promo Offers -->
    @if($activeCoupons->isNotEmpty())
        <div class="bp-card" style="margin-bottom:20px;border-left:4px solid var(--bp-primary);">
            <div class="bp-card-body" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:14px 18px;">
                <div style="font-size:13.5px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <strong>Active Promo Codes:</strong>
                    @foreach($activeCoupons as $cp)
                        <button type="button"
                                class="bp-badge bp-badge-indigo bp-coupon-chip"
                                data-code="{{ $cp->code }}"
                                style="border:1px solid rgba(248,68,100,0.35);cursor:pointer;">
                            {{ $cp->code }} ({{ $cp->discount_type === 'percent' ? number_format((float)$cp->discount_value, 0).'%' : $sym.number_format((float)$cp->discount_value, 0) }} OFF)
                        </button>
                    @endforeach
                </div>
                <span style="font-size:12px;color:var(--bp-text-muted);">Tap a code to apply at checkout</span>
            </div>
        </div>
    @endif

    <!-- Invoice Lookup Bar -->
    <div id="track" class="bp-card" style="margin-bottom:24px;">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Track Order &amp; Download Invoice (PDF)</h2>
            <a href="{{ route('portal.history') }}" class="bp-badge bp-badge-indigo" style="text-decoration:none;">Full History →</a>
        </div>
        <form method="GET" action="{{ route('portal.lookup') }}" class="bp-filter-bar">
            <input type="text" name="invoice_number" placeholder="Invoice # (e.g. INV-2026-0001)" class="bp-input" style="max-width:260px;" required>
            <input type="email" name="email" placeholder="Registered Customer Email" class="bp-input" style="max-width:260px;" required>
            <button type="submit" class="bp-btn bp-btn-primary">Check Invoice Status</button>
        </form>
    </div>

    <!-- Catalog Filter Header -->
    <div id="catalog" class="bp-page-head">
        <div>
            <h2 class="bp-page-title">Featured Catalog <span class="bp-serif-italic" style="font-size:22px;">({{ $products->count() }})</span></h2>
            <p class="bp-page-sub">Select items below to generate an instant GST/Tax Invoice ({{ $profile->currency }})</p>
        </div>
        <form method="GET" action="{{ route('portal.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search products..." class="bp-input" style="width:190px;">
            <select name="category" class="bp-select" style="width:150px;">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <button type="submit" class="bp-btn bp-btn-outline">Filter</button>
        </form>
    </div>

    <form method="POST" action="{{ route('portal.order') }}">
        @csrf
        <div class="bp-grid bp-grid-sidebar">
            <!-- Luxury Card Grid for Products -->
            <div>
                <div class="bp-catalog-grid">
                    @forelse($products as $p)
                        <div class="bp-item-card">
                            <div class="bp-item-media">
                                @if($p->imageUrl())
                                    <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}">
                                @else
                                    <span style="font-size:42px;opacity:0.85;">{{ $p->type === 'service' ? '⚡' : '📦' }}</span>
                                @endif
                                <div class="bp-item-pills">
                                    <span class="bp-pill-overlay">{{ $p->category ?: 'Featured' }}</span>
                                    <span class="bp-pill-dark">{{ $p->stock_quantity }} {{ $p->unit }}</span>
                                </div>
                            </div>

                            <div style="flex:1;display:flex;flex-direction:column;gap:4px;">
                                <div style="font-size:11px;font-weight:700;color:var(--bp-text-muted);letter-spacing:0.04em;">SKU · {{ $p->sku }}</div>
                                <h3 class="bp-serif" style="margin:0;font-size:18px;font-weight:700;color:var(--bp-text);line-height:1.25;">{{ $p->name }}</h3>
                                @if($p->description)
                                    <p style="margin:2px 0 0;font-size:12.5px;color:var(--bp-text-muted);line-height:1.45;">{{ \Illuminate\Support\Str::limit($p->description, 85) }}</p>
                                @endif
                            </div>

                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding-top:10px;border-top:1px solid var(--bp-border);">
                                <div>
                                    <div style="font-size:10.5px;color:var(--bp-text-muted);text-transform:uppercase;font-weight:700;">Price</div>
                                    <div class="bp-serif" style="font-size:20px;font-weight:700;color:var(--bp-primary);">{{ $sym }}{{ number_format((float)$p->selling_price, 2) }}</div>
                                </div>
                                <div style="display:inline-flex;align-items:center;gap:4px;background:var(--bp-bg);border:1.5px solid var(--bp-border);border-radius:11px;padding:3px;">
                                    <button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-qty-minus" style="padding:4px 9px;border:none;" aria-label="Decrease quantity">−</button>
                                    <input type="number"
                                           name="quantities[{{ $p->id }}]"
                                           value="{{ old('quantities.'.$p->id, 0) }}"
                                           min="0"
                                           max="{{ $p->stock_quantity }}"
                                           data-price="{{ $p->selling_price }}"
                                           class="bp-input bp-portal-qty"
                                           style="width:52px;text-align:center;padding:4px 4px;border:none;background:transparent;">
                                    <button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-qty-plus" style="padding:4px 9px;border:none;" aria-label="Increase quantity">+</button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="bp-card" style="grid-column:1 / -1;">
                            <div class="bp-empty">
                                <div class="bp-empty-icon">🛍️</div>
                                <div style="font-weight:700;color:var(--bp-text);">No in-stock products match your filter.</div>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Checkout Details -->
            <div class="bp-card" style="height:fit-content;position:sticky;top:76px;">
                <div class="bp-card-head">
                    <h2 class="bp-card-title">Express Checkout</h2>
                    <span class="bp-badge bp-badge-indigo">Tax {{ number_format((float)($profile->default_tax_rate ?? 18), 0) }}%</span>
                </div>
                <div class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
                    <div class="bp-field">
                        <label class="bp-label">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Email Address *</label>
                        <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Phone Number *</label>
                        <input type="text" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Company (Optional)</label>
                        <input type="text" name="company" value="{{ old('company') }}" class="bp-input">
                    </div>
                    <div class="bp-form-grid">
                        <div class="bp-field">
                            <label class="bp-label">City</label>
                            <input type="text" name="city" value="{{ old('city') }}" class="bp-input">
                        </div>
                        <div class="bp-field">
                            <label class="bp-label">Address</label>
                            <input type="text" name="address" value="{{ old('address') }}" class="bp-input">
                        </div>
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

                    <div style="padding:14px;background:var(--bp-surface-alt);border:1.5px solid var(--bp-border);border-radius:14px;display:flex;flex-direction:column;gap:7px;">
                        <div style="display:flex;justify-content:space-between;font-size:13px;"><span>Subtotal</span><strong id="bpPortalSubtotal">{{ $sym }}0.00</strong></div>
                        <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--bp-emerald);"><span>Promo Discount</span><strong id="bpPortalDiscount">-{{ $sym }}0.00</strong></div>
                        <div style="display:flex;justify-content:space-between;font-size:13px;"><span>Tax ({{ number_format((float)($profile->default_tax_rate ?? 18), 1) }}%)</span><span id="bpPortalTax">{{ $sym }}0.00</span></div>
                        <div style="display:flex;justify-content:space-between;font-size:17px;font-weight:800;border-top:1px solid var(--bp-border);padding-top:8px;">
                            <span>Total Payable</span><span class="bp-serif" style="color:var(--bp-primary);font-size:20px;" id="bpPortalTotal">{{ $sym }}0.00</span>
                        </div>
                    </div>

                    <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;padding:12px;">Place Self-Service Order</button>
                </div>
            </div>
        </div>
    </form>

    <!-- Customer Support Ticket Form -->
    <div id="support" class="bp-card" style="margin-top:28px;">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Need Assistance? Open a Support Ticket</h2>
            <span class="bp-badge bp-badge-indigo">24h Response Desk</span>
        </div>
        <form method="POST" action="{{ route('portal.support') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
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
                <input type="text" name="subject" placeholder="Briefly describe your request..." class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Message *</label>
                <textarea name="message" rows="3" placeholder="Include invoice or order number if applicable..." class="bp-textarea" required></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;">
                <button type="submit" class="bp-btn bp-btn-primary">Submit Support Ticket</button>
            </div>
        </form>
    </div>
</main>

<!-- Fixed Native Mobile Bottom Navigation Bar -->
<nav class="bp-mobile-bottom-nav" aria-label="Mobile Storefront Navigation">
    <a href="#top" class="bp-bottom-tab active">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span>Home</span>
    </a>
    <a href="#catalog" class="bp-bottom-tab">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
        <span>Catalog</span>
    </a>
    <a href="#track" class="bp-bottom-tab">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        <span>Track</span>
    </a>
    <a href="{{ route('portal.history') }}" class="bp-bottom-tab">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="12 8 12 12 14 14"/><circle cx="12" cy="12" r="10"/></svg>
        <span>Orders</span>
    </a>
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
    let activeDiscount = 0;

    function getSubtotal() {
        let sub = 0;
        inputs.forEach(inp => {
            const q = Math.max(0, parseInt(inp.value || 0, 10));
            const price = parseFloat(inp.dataset.price || 0);
            sub += q * price;
        });
        return sub;
    }

    function updatePortalTotals() {
        const sub = getSubtotal();
        const disc = Math.min(activeDiscount, sub);
        const taxable = Math.max(0, sub - disc);
        const tax = taxable * (taxRate / 100);
        const total = taxable + tax;
        document.getElementById('bpPortalSubtotal').textContent = sym + sub.toFixed(2);
        document.getElementById('bpPortalDiscount').textContent = '-' + sym + disc.toFixed(2);
        document.getElementById('bpPortalTax').textContent = sym + tax.toFixed(2);
        document.getElementById('bpPortalTotal').textContent = sym + total.toFixed(2);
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

    document.querySelectorAll('.bp-qty-plus').forEach(btn => {
        btn.addEventListener('click', () => {
            const inp = btn.parentElement.querySelector('.bp-portal-qty');
            if (!inp) return;
            const max = parseInt(inp.getAttribute('max') || '9999', 10);
            const next = Math.min(max, (parseInt(inp.value || '0', 10) || 0) + 1);
            inp.value = next;
            inp.dispatchEvent(new Event('input'));
        });
    });

    document.querySelectorAll('.bp-qty-minus').forEach(btn => {
        btn.addEventListener('click', () => {
            const inp = btn.parentElement.querySelector('.bp-portal-qty');
            if (!inp) return;
            const next = Math.max(0, (parseInt(inp.value || '0', 10) || 0) - 1);
            inp.value = next;
            inp.dispatchEvent(new Event('input'));
        });
    });

    applyBtn?.addEventListener('click', validateCoupon);
    document.querySelectorAll('.bp-coupon-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            if (couponInput) {
                couponInput.value = chip.dataset.code || '';
                validateCoupon();
            }
        });
    });

    updatePortalTotals();
});
</script>
</body>
</html>