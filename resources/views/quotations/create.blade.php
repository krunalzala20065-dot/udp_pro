@extends('layouts.app')
@section('title', 'New Quotation')

@section('content')
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Create Customer Quotation</h1>
        <p class="bp-page-sub">Draft a price estimate with validity dates — convert to Sale & Invoice anytime</p>
    </div>
    <a href="{{ route('quotations.index') }}" class="bp-btn bp-btn-outline">← Back to Quotations</a>
</div>

<form method="POST" action="{{ route('quotations.store') }}">
    @csrf
    <div class="bp-card" style="margin-bottom:18px;">
        <div class="bp-card-body bp-form-grid">
            <div class="bp-field">
                <label class="bp-label">Customer *</label>
                <select name="customer_id" class="bp-select" required>
                    <option value="">Select customer...</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->name }} {{ $c->company ? '('.$c->company.')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="bp-field">
                <label class="bp-label">Quote Date *</label>
                <input type="date" name="quote_date" value="{{ old('quote_date', date('Y-m-d')) }}" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Valid Until</label>
                <input type="date" name="valid_until" value="{{ old('valid_until', date('Y-m-d', strtotime('+14 days'))) }}" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Initial Status *</label>
                <select name="status" class="bp-select">
                    <option value="draft">Draft</option>
                    <option value="sent">Sent</option>
                    <option value="accepted">Accepted</option>
                </select>
            </div>
        </div>
    </div>

    <div class="bp-card" id="bpLineItemsBuilder" style="margin-bottom:18px;">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Quoted Line Items</h2>
            <button type="button" id="bpAddLineBtn" class="bp-btn bp-btn-sm bp-btn-soft">+ Add Line</button>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead>
                <tr>
                    <th style="width:24%;">Catalog Product (Optional)</th>
                    <th style="width:28%;">Description *</th>
                    <th style="width:12%;">Qty *</th>
                    <th style="width:16%;">Unit Price ({{ $sym }})</th>
                    <th style="width:14%;text-align:right;">Total</th>
                    <th style="width:6%;"></th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        <select name="items[0][product_id]" class="bp-select bp-line-product">
                            <option value="">Custom item...</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" data-price="{{ $p->selling_price }}" data-name="{{ $p->name }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="text" name="items[0][description]" placeholder="Service or product description" class="bp-input bp-line-desc" required></td>
                    <td><input type="number" name="items[0][quantity]" value="1" min="1" class="bp-input bp-line-qty" required></td>
                    <td><input type="number" step="0.01" min="0" name="items[0][unit_price]" value="0.00" class="bp-input bp-line-price" required></td>
                    <td style="text-align:right;font-weight:700;">{{ $sym }}<span class="bp-line-total">0.00</span></td>
                    <td><button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-remove-line">×</button></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-grid bp-grid-2">
        <div class="bp-card">
            <div class="bp-card-body">
                <label class="bp-label">Terms & Notes</label>
                <textarea name="notes" rows="4" class="bp-textarea" placeholder="Validity terms, delivery schedule, or custom notes...">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="bp-card">
            <div class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
                <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><strong>{{ $sym }}<span id="bpSumSubtotal">0.00</span></strong></div>
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span>Discount ({{ $sym }})</span>
                    <input type="number" step="0.01" min="0" name="discount_amount" id="bpDiscount" value="0" class="bp-input" style="width:130px;text-align:right;">
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span>Tax Rate (%)</span>
                    <input type="number" step="0.01" min="0" name="tax_rate" id="bpTaxRate" value="{{ $profile->default_tax_rate ?? 10 }}" class="bp-input" style="width:130px;text-align:right;">
                </div>
                <div style="display:flex;justify-content:space-between;"><span>Tax Amount</span><strong>{{ $sym }}<span id="bpSumTax">0.00</span></strong></div>
                <hr style="border:none;border-top:1px solid var(--bp-border);margin:4px 0;">
                <div style="display:flex;justify-content:space-between;font-size:18px;font-weight:800;">
                    <span>Estimated Total</span>
                    <span style="color:var(--bp-primary);">{{ $sym }}<span id="bpSumGrand">0.00</span></span>
                </div>
                <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;padding:11px;margin-top:6px;">Save Quotation</button>
            </div>
        </div>
    </div>
</form>

<template id="bpLineTemplate">
    <tr>
        <td>
            <select name="items[__INDEX__][product_id]" class="bp-select bp-line-product">
                <option value="">Custom item...</option>
                @foreach($products as $p)
                    <option value="{{ $p->id }}" data-price="{{ $p->selling_price }}" data-name="{{ $p->name }}">{{ $p->name }}</option>
                @endforeach
            </select>
        </td>
        <td><input type="text" name="items[__INDEX__][description]" placeholder="Service or product description" class="bp-input bp-line-desc" required></td>
        <td><input type="number" name="items[__INDEX__][quantity]" value="1" min="1" class="bp-input bp-line-qty" required></td>
        <td><input type="number" step="0.01" min="0" name="items[__INDEX__][unit_price]" value="0.00" class="bp-input bp-line-price" required></td>
        <td style="text-align:right;font-weight:700;">{{ $sym }}<span class="bp-line-total">0.00</span></td>
        <td><button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-remove-line">×</button></td>
    </tr>
</template>
@endsection
