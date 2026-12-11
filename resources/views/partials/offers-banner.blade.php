@php
    $sym = $sym ?? ($profile->currency_symbol ?? '₹');
    $hasOffers = ($announcements ?? collect())->isNotEmpty() || ($activeCoupons ?? collect())->isNotEmpty();
    $interactiveChips = (bool) ($interactiveChips ?? false);
@endphp

@if($hasOffers)
    <div class="bp-card" style="margin-bottom:18px;border-left:4px solid var(--bp-primary);">
        <div class="bp-card-body" style="padding:12px 16px;display:flex;flex-direction:column;gap:10px;">
            @foreach(($announcements ?? collect()) as $ann)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;font-size:13px;">
                    <div style="color:var(--bp-text);line-height:1.45;">
                        <strong style="color:var(--bp-primary);">{{ $ann->title }}</strong>
                        <span style="color:var(--bp-text-muted);"> — {{ $ann->message }}</span>
                    </div>
                    <span class="bp-badge {{ $ann->type === 'warning' ? 'bp-badge-amber' : 'bp-badge-emerald' }}">{{ strtoupper($ann->type === 'success' ? 'LIVE OFFER' : $ann->type) }}</span>
                </div>
            @endforeach

            @if(($activeCoupons ?? collect())->isNotEmpty())
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;{{ ($announcements ?? collect())->isNotEmpty() ? 'padding-top:8px;border-top:1px solid var(--bp-border);' : '' }}">
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;font-size:12.5px;">
                        <strong style="color:var(--bp-text-muted);text-transform:uppercase;font-size:11px;letter-spacing:0.05em;">Promo Codes:</strong>
                        @foreach($activeCoupons as $cp)
                            @php $cpLabel = $cp->discount_type === 'percent' ? number_format((float)$cp->discount_value, 0).'%' : $sym.number_format((float)$cp->discount_value, 0); @endphp
                            @if($interactiveChips)
                                <button type="button"
                                        class="bp-badge bp-badge-indigo bp-coupon-chip"
                                        data-code="{{ $cp->code }}"
                                        style="border:none;cursor:pointer;">
                                    {{ $cp->code }} ({{ $cpLabel }} OFF)
                                </button>
                            @else
                                <span class="bp-badge bp-badge-indigo">{{ $cp->code }} ({{ $cpLabel }} OFF)</span>
                            @endif
                        @endforeach
                    </div>
                    @if($interactiveChips)
                        <span style="font-size:11.5px;color:var(--bp-text-muted);">Tap a code to apply in cart</span>
                    @else
                        <a href="{{ route('user.shop') }}" class="bp-btn bp-btn-sm bp-btn-emerald">Shop Offers →</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endif
