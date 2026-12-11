@extends('layouts.user')
@section('title', 'My Orders & Invoices')

@section('content')
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">My Orders, Tracking &amp; Invoices</h1>
        <p class="bp-page-sub">Track live delivery milestones, rate purchased products, and download GST invoices anytime</p>
    </div>
    <a href="{{ route('user.shop') }}" class="bp-btn bp-btn-emerald">+ Place New Order</a>
</div>

<div style="display:flex;flex-direction:column;gap:16px;">
    @forelse($invoices as $inv)
        <div class="bp-card">
            <div class="bp-card-head" style="flex-wrap:wrap;gap:10px;">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <strong style="font-size:15px;">{{ $inv->invoice_number }}</strong>
                    <span class="bp-badge bp-badge-slate">{{ $inv->sale?->sale_number ?? 'Order' }}</span>
                    <span class="bp-badge {{ $inv->status === 'paid' ? 'bp-badge-emerald' : ($inv->status === 'overdue' ? 'bp-badge-rose' : 'bp-badge-amber') }}">{{ strtoupper($inv->status) }}</span>
                    <span style="font-size:12px;color:var(--bp-text-muted);">{{ $inv->issue_date?->format('M d, Y') }}</span>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <strong style="font-size:15px;color:var(--bp-primary);margin-right:6px;">{{ $sym }}{{ number_format((float)$inv->total_amount, 2) }}</strong>
                    @if($inv->balanceDue() > 0 && $inv->status !== 'cancelled')
                        <a href="{{ route('pay.show', $inv->ensurePaymentToken()) }}" class="bp-btn bp-btn-sm bp-btn-primary">Pay / UPI QR ({{ $sym }}{{ number_format($inv->balanceDue(), 2) }})</a>
                    @endif
                    <a href="{{ route('portal.lookup', ['invoice_number' => $inv->invoice_number, 'email' => $user->email]) }}" class="bp-btn bp-btn-sm bp-btn-soft">View</a>
                    <a href="{{ route('portal.invoice.pdf', ['invoice' => $inv->id, 'email' => $user->email]) }}" class="bp-btn bp-btn-sm bp-btn-emerald">Download PDF</a>
                </div>
            </div>

            <div class="bp-card-body" style="display:flex;flex-direction:column;gap:14px;">
                @if($inv->sale)
                    @include('partials.order-tracking-timeline', ['sale' => $inv->sale])
                @endif

                @if($inv->items->isNotEmpty())
                    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:10px;">
                        @foreach($inv->items as $item)
                            @php $myRating = $item->product_id ? ($userReviewProductIds[$item->product_id] ?? null) : null; @endphp
                            <div style="padding:10px 12px;border-radius:10px;border:1px solid var(--bp-border);background:var(--bp-surface-alt);display:flex;flex-direction:column;gap:8px;">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                    <div>
                                        <div style="font-weight:700;font-size:13px;">{{ $item->description }}</div>
                                        <div style="font-size:11.5px;color:var(--bp-text-muted);">Qty: {{ $item->quantity }} · {{ $sym }}{{ number_format((float)$item->total_price, 2) }}</div>
                                    </div>
                                    @if($myRating)
                                        <span class="bp-badge bp-badge-amber">Rated {{ $myRating }}★</span>
                                    @endif
                                </div>
                                @if($item->product_id)
                                    <form method="POST" action="{{ route('user.products.review', $item->product_id) }}" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                        @csrf
                                        <select name="rating" class="bp-select" style="width:auto;padding:4px 8px;font-size:12px;">
                                            @for($st = 5; $st >= 1; $st--)
                                                <option value="{{ $st }}" @selected((int)$myRating === $st)>{{ $st }} ★</option>
                                            @endfor
                                        </select>
                                        <input type="text" name="title" placeholder="Quick review headline..." class="bp-input" style="flex:1;min-width:120px;padding:4px 8px;font-size:12px;">
                                        <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">{{ $myRating ? 'Update' : 'Rate' }}</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="bp-card">
            <div class="bp-empty">No orders placed yet. <a href="{{ route('user.shop') }}">Visit Shop Catalog →</a></div>
        </div>
    @endforelse
</div>

@if($invoices instanceof \Illuminate\Pagination\AbstractPaginator)
    <div style="margin-top:16px;">{{ $invoices->links() }}</div>
@endif
@endsection
