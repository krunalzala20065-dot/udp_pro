<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Self-Service Portal · {{ $profile->business_name }}</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}?v={{ @filemtime(public_path('css/bizpilot.css')) }}">
</head>
<body>
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<header style="background:#0f172a;color:#fff;border-bottom:3px solid var(--bp-primary);">
    <div style="max-width:1200px;margin:0 auto;padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:12px;">
            <div class="bp-brand-logo">BP</div>
            <div>
                <div style="font-size:17px;font-weight:800;">{{ $profile->business_name }}</div>
                <div style="font-size:12px;color:#94a3b8;">User Self-Service Storefront, Orders & Support Portal</div>
            </div>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <a href="{{ route('portal.history') }}" class="bp-btn bp-btn-sm bp-btn-soft">My Orders & Support</a>
            @auth
                @if(auth()->user()->isPortalUser())
                    <a href="{{ route('user.dashboard') }}" class="bp-btn bp-btn-sm bp-btn-emerald">My User Panel</a>
                @else
                    <a href="{{ route('dashboard') }}" class="bp-btn bp-btn-sm bp-btn-primary">Operations Dashboard</a>
                @endif
            @else
                <a href="{{ route('user.login') }}" class="bp-btn bp-btn-sm bp-btn-emerald">User Login / Register</a>
                <a href="{{ route('login') }}" class="bp-btn bp-btn-sm bp-btn-outline" style="background:transparent;color:#fff;border-color:#334155;">Admin Login</a>
            @endauth
        </div>
    </div>
</header>

<main style="max-width:1200px;margin:0 auto;padding:26px 24px 48px;">
    @if(session('success'))
        <div class="bp-alert bp-alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bp-alert bp-alert-error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="bp-alert bp-alert-error">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <!-- Active Storefront Announcements -->
    @if($announcements->isNotEmpty())
        <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:18px;">
            @foreach($announcements as $ann)
                @php
                    $annBg = match($ann->type) {
                        'success' => 'var(--bp-emerald-soft)',
                        'warning' => '#fef3c7',
                        default => '#eef2ff',
                    };
                    $annColor = match($ann->type) {
                        'success' => '#065f46',
                        'warning' => '#92400e',
                        default => '#3730a3',
                    };
                @endphp
                <div style="padding:12px 16px;border-radius:10px;background:{{ $annBg }};color:{{ $annColor }};border:1px solid rgba(0,0,0,0.06);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                    <div><strong>{{ $ann->title }}:</strong> {{ $ann->message }}</div>
                    <span class="bp-badge bp-badge-indigo">{{ strtoupper($ann->type) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Active Promo Offers -->
    @if($activeCoupons->isNotEmpty())
        <div class="bp-card" style="margin-bottom:20px;border-left:4px solid var(--bp-emerald);">
            <div class="bp-card-body" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:14px 18px;">
                <div style="font-size:13.5px;">
                    <strong>Available Promo Codes:</strong>
                    @foreach($activeCoupons as $cp)
                        <button type="button"
                                class="bp-badge bp-badge-emerald bp-coupon-chip"
                                data-code="{{ $cp->code }}"
                                style="border:none;cursor:pointer;margin-left:6px;">
                            {{ $cp->code }} ({{ $cp->discount_type === 'percent' ? number_format((float)$cp->discount_value, 0).'%' : $sym.number_format((float)$cp->discount_value, 0) }} OFF)
                        </button>
                    @endforeach
                </div>
                <span style="font-size:12px;color:var(--bp-text-muted);">Click a code to apply at checkout</span>
            </div>
        </div>
    @endif

    <!-- Invoice Lookup Bar -->
    <div class="bp-card" style="margin-bottom:22px;">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Track Order & Download Invoice (PDF)</h2>
            <a href="{{ route('portal.history') }}" class="bp-badge bp-badge-indigo" style="text-decoration:none;">View Full Order & Ticket History →</a>
        </div>
        <form method="GET" action="{{ route('portal.lookup') }}" class="bp-filter-bar">
            <input type="text" name="invoice_number" placeholder="Invoice # (e.g. INV-2026-0001)" class="bp-input" style="max-width:260px;" required>
            <input type="email" name="email" placeholder="Registered Customer Email" class="bp-input" style="max-width:260px;" required>
            <button type="submit" class="bp-btn bp-btn-primary">Check Invoice Status</button>
        </form>
    </div>

    <!-- Catalog Filter -->
    <div class="bp-page-head">
        <div>
            <h1 class="bp-page-title">Products & Services Catalog</h1>
            <p class="bp-page-sub">Select quantities below and submit your order to receive an instant GST/Tax Invoice ({{ $profile->currency }})</p>
        </div>
        <form method="GET" action="{{ route('portal.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search products..." class="bp-input" style="width:200px;">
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
            <!-- Products Selection Grid -->
            <div class="bp-card">
                <div class="bp-card-head">
                    <h2 class="bp-card-title">Available Items ({{ $products->count() }})</h2>
                    <span class="bp-badge bp-badge-emerald">Tax Rate: {{ number_format((float)($profile->default_tax_rate ?? 18), 1) }}%</span>
                </div>
                <div class="bp-table-wrap">
                    <table class="bp-table" id="bpPortalTable">
                        <thead>
                        <tr>
                            <th>Product / Service</th>
                            <th>Category</th>
                            <th>In Stock</th>
                            <th>Unit Price</th>
                            <th style="width:110px;">Order Qty</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($products as $p)
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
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
                                    <input type="number"
                                           name="quantities[{{ $p->id }}]"
                                           value="{{ old('quantities.'.$p->id, 0) }}"
                                           min="0"
                                           max="{{ $p->stock_quantity }}"
                                           data-price="{{ $p->selling_price }}"
                                           class="bp-input bp-portal-qty"
                                           style="padding:6px 8px;">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No in-stock products match your filter.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Checkout Details -->
            <div class="bp-card" style="height:fit-content;">
                <div class="bp-card-head"><h2 class="bp-card-title">Customer & Order Checkout</h2></div>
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

                    <div style="padding:12px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);border-radius:10px;display:flex;flex-direction:column;gap:6px;">
                        <div style="display:flex;justify-content:space-between;font-size:13px;"><span>Subtotal</span><strong id="bpPortalSubtotal">{{ $sym }}0.00</strong></div>
                        <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--bp-emerald);"><span>Promo Discount</span><strong id="bpPortalDiscount">-{{ $sym }}0.00</strong></div>
                        <div style="display:flex;justify-content:space-between;font-size:13px;"><span>Tax ({{ number_format((float)($profile->default_tax_rate ?? 18), 1) }}%)</span><span id="bpPortalTax">{{ $sym }}0.00</span></div>
                        <div style="display:flex;justify-content:space-between;font-size:16px;font-weight:800;border-top:1px solid var(--bp-border);padding-top:6px;">
                            <span>Total Payable</span><span style="color:var(--bp-primary);" id="bpPortalTotal">{{ $sym }}0.00</span>
                        </div>
                    </div>

                    <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;padding:11px;">Place Self-Service Order</button>
                </div>
            </div>
        </div>
    </form>

    <!-- Customer Support Ticket Form -->
    <div class="bp-card" style="margin-top:26px;">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Need Assistance? Open a Support Ticket</h2>
            <span class="bp-badge bp-badge-sky">24h Response Desk</span>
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
                <button type="submit" class="bp-btn bp-btn-emerald">Submit Support Ticket</button>
            </div>
        </form>
    </div>
</main>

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
