@php
    /** @var \App\Models\Sale|null $sale */
    $status = $sale?->fulfillment_status ?? 'placed';
    $isCancelled = ($sale?->status === 'cancelled') || ($status === 'cancelled');
    $stepIdx = $sale ? $sale->fulfillmentStepIndex() : 1;
    $steps = [
        ['key' => 'placed', 'label' => 'Order Placed', 'time' => $sale?->created_at?->format('M d, h:i A') ?? $sale?->sale_date?->format('M d, Y')],
        ['key' => 'packed', 'label' => 'Packed & QC', 'time' => $sale?->packed_at?->format('M d, h:i A')],
        ['key' => 'shipped', 'label' => 'Shipped', 'time' => $sale?->shipped_at?->format('M d, h:i A')],
        ['key' => 'delivered', 'label' => 'Delivered', 'time' => $sale?->delivered_at?->format('M d, h:i A')],
    ];
@endphp

<div class="bp-track-box">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <strong style="font-size:13.5px;">Delivery Status:</strong>
            @if($isCancelled)
                <span class="bp-badge bp-badge-rose">Order Cancelled</span>
            @else
                <span class="bp-badge {{ $stepIdx >= 4 ? 'bp-badge-emerald' : ($stepIdx >= 3 ? 'bp-badge-sky' : 'bp-badge-indigo') }}">
                    {{ ucfirst($status) }}
                </span>
            @endif
        </div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:12px;color:var(--bp-text-muted);">
            @if($sale?->courier_name)
                <span>Courier: <strong style="color:var(--bp-text);">{{ $sale->courier_name }}</strong></span>
            @endif
            @if($sale?->tracking_number)
                <span>Tracking #: <code style="background:var(--bp-primary-soft);color:var(--bp-primary);padding:2px 6px;border-radius:5px;font-weight:700;">{{ $sale->tracking_number }}</code></span>
            @endif
            @if(! $isCancelled && $stepIdx < 4 && $sale?->estimated_delivery_date)
                <span>Est. Delivery: <strong style="color:var(--bp-text);">{{ $sale->estimated_delivery_date->format('M d, Y') }}</strong></span>
            @endif
        </div>
    </div>

    @if(! $isCancelled)
        <div class="bp-track-steps" role="list" aria-label="Order delivery milestones">
            @foreach($steps as $i => $st)
                @php
                    $num = $i + 1;
                    $done = $stepIdx >= $num;
                    $current = $stepIdx === $num;
                @endphp
                <div class="bp-track-step {{ $done ? 'is-done' : '' }} {{ $current ? 'is-current' : '' }}" role="listitem">
                    <div class="bp-track-dot">{{ $done ? '✓' : $num }}</div>
                    <div class="bp-track-meta">
                        <div class="bp-track-label">{{ $st['label'] }}</div>
                        <div class="bp-track-time">{{ $st['time'] ?: ($current ? 'In progress' : 'Pending') }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
