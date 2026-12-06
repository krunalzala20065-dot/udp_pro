@extends('layouts.app')
@section('title', 'New Sales Order')

@section('content')
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Create Sales Order</h1>
        <p class="bp-page-sub">Select customer & products — stock is validated and deducted atomically</p>
    </div>
    <a href="{{ route('sales.index') }}" class="bp-btn bp-btn-outline">← Back to Sales</a>
</div>

<form method="POST" action="{{ route('sales.store') }}">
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
                <label class="bp-label">Sale Date *</label>
                <input type="date" name="sale_date" value="{{ old('sale_date', date('Y-m-d')) }}" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Order Status *</label>
                <select name="status" class="bp-select">
                    <option value="confirmed">Confirmed</option>
                    <option value="completed">Completed</option>
                    <option value="pending">Pending</option>
                </select>
            </div>
            <div class="bp-field" style="justify-content:flex-end;">
                <label style="display:flex;align-items:center;gap:8px;font-weight:600;cursor:pointer;padding:10px 0;">
                    <input type="checkbox" name="generate_invoice" value="1" checked>
                    Automatically generate Billing Invoice
                </label>
            </div>
        </div>
    </div>

    <div class="bp-card" id="bpLineItemsBuilder" style="margin-bottom:18px;">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Order Line Items</h2>
            <button type="button" id="bpAddLineBtn" class="bp-btn bp-btn-sm bp-btn-soft">+ Add Line Item</button>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead>
                <tr>
                    <th style="width:42%;">Product</th>
                    <th style="width:16%;">Quantity</th>
                    <th style="width:20%;">Unit Price ({{ $sym }})</th>
                    <th style="width:16%;text-align:right;">Line Total</th>
                    <th style="width:6%;"></th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        <select name="items[0][product_id]" class="bp-select bp-line-product" required>
                            <option value="">Choose product...</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" data-price="{{ $p->selling_price }}" data-name="{{ $p->name }}">
                                    {{ $p->name }} ({{ $p->sku }} · Stock: {{ $p->stock_quantity }})
                                </option>
                            @endforeach
                        </select>
                    </td>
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
                <label class="bp-label">Order Notes</label>
                <textarea name="notes" rows="4" class="bp-textarea" placeholder="Shipping instructions or payment terms...">{{ old('notes') }}</textarea>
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
                    <span>Grand Total</span>
                    <span style="color:var(--bp-primary);">{{ $sym }}<span id="bpSumGrand">0.00</span></span>
                </div>
                <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;padding:11px;margin-top:6px;">Complete Sales Order</button>
            </div>
        </div>
    </div>
</form>

<template id="bpLineTemplate">
    <tr>
        <td>
            <select name="items[__INDEX__][product_id]" class="bp-select bp-line-product" required>
                <option value="">Choose product...</option>
                @foreach($products as $p)
                    <option value="{{ $p->id }}" data-price="{{ $p->selling_price }}" data-name="{{ $p->name }}">
                        {{ $p->name }} ({{ $p->sku }} · Stock: {{ $p->stock_quantity }})
                    </option>
                @endforeach
            </select>
        </td>
        <td><input type="number" name="items[__INDEX__][quantity]" value="1" min="1" class="bp-input bp-line-qty" required></td>
        <td><input type="number" step="0.01" min="0" name="items[__INDEX__][unit_price]" value="0.00" class="bp-input bp-line-price" required></td>
        <td style="text-align:right;font-weight:700;">{{ $sym }}<span class="bp-line-total">0.00</span></td>
        <td><button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-remove-line">×</button></td>
    </tr>
</template>
@endsection
