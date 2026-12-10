@extends('layouts.app')
@section('title', 'Multi-Business Workspaces')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Multi-Business Workspaces</h1>
        <p class="bp-page-sub">Manage and switch between isolated business entities from one BizPilot account</p>
    </div>
    <button type="button" data-modal-open="bpNewBizModal" class="bp-btn bp-btn-primary">+ Create New Business</button>
</div>

<div class="bp-grid bp-grid-3">
    @foreach($businesses as $biz)
        @php $isActive = ($activeBusiness?->id === $biz->id); @endphp
        <div class="bp-card" style="border:{{ $isActive ? '2px solid var(--bp-primary)' : '1px solid var(--bp-border)' }};">
            <div class="bp-card-head">
                <div>
                    <div style="font-weight:700;font-size:15px;">{{ $biz->business_name }}</div>
                    <div style="font-size:12px;color:var(--bp-text-muted);">{{ $biz->industry ?: 'Operations Workspace' }}</div>
                </div>
                <span class="bp-badge {{ $isActive ? 'bp-badge-indigo' : 'bp-badge-slate' }}">
                    {{ $isActive ? 'Active' : ucfirst($biz->status ?? 'active') }}
                </span>
            </div>
            <div class="bp-card-body" style="display:flex;flex-direction:column;gap:8px;font-size:13px;">
                <div><strong>Currency:</strong> {{ $biz->currency }} ({{ $biz->currency_symbol }}) · Tax {{ $biz->default_tax_rate }}%</div>
                <div><strong>Location:</strong> {{ collect([$biz->city, $biz->country])->filter()->implode(', ') ?: '—' }}</div>
                <div><strong>Invoice Prefix:</strong> <code>{{ $biz->invoice_prefix }}</code></div>
                <div style="margin-top:8px;display:flex;gap:8px;">
                    @if(!$isActive)
                        <form method="POST" action="{{ route('businesses.switch', $biz) }}" style="flex:1;">
                            @csrf
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary" style="width:100%;">Switch Workspace</button>
                        </form>
                    @else
                        <a href="{{ route('business.profile') }}" class="bp-btn bp-btn-sm bp-btn-soft" style="flex:1;">Edit Settings</a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

<div id="bpNewBizModal" class="bp-modal-backdrop">
    <div class="bp-modal">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Create New Business Entity</h2>
            <button type="button" data-modal-close style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" action="{{ route('businesses.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field"><label class="bp-label">Business Name *</label><input type="text" name="business_name" class="bp-input" required></div>
            <div class="bp-form-grid">
                <div class="bp-field"><label class="bp-label">Industry</label><input type="text" name="industry" class="bp-input"></div>
                <div class="bp-field"><label class="bp-label">Business Email</label><input type="email" name="email" class="bp-input"></div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field"><label class="bp-label">City</label><input type="text" name="city" class="bp-input"></div>
                <div class="bp-field"><label class="bp-label">Country</label><input type="text" name="country" value="India" class="bp-input"></div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field"><label class="bp-label">Currency *</label><input type="text" name="currency" value="INR" class="bp-input" required></div>
                <div class="bp-field"><label class="bp-label">Symbol *</label><input type="text" name="currency_symbol" value="₹" class="bp-input" required></div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field"><label class="bp-label">Default Tax (%) *</label><input type="number" step="0.01" name="default_tax_rate" value="18" class="bp-input" required></div>
                <div class="bp-field"><label class="bp-label">Invoice Prefix *</label><input type="text" name="invoice_prefix" value="INV-" class="bp-input" required></div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
                <button type="button" data-modal-close class="bp-btn bp-btn-outline">Cancel</button>
                <button type="submit" class="bp-btn bp-btn-primary">Create & Switch</button>
            </div>
        </form>
    </div>
</div>
@endsection
