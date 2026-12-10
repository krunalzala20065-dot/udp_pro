@extends('layouts.app')
@section('title', 'Create Invoice')

@section('content')
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Create Smart Invoice</h1>
        <p class="bp-page-sub">Auto-calculate taxes, discounts, and generate downloadable PDF billing</p>
    </div>
    <a href="{{ route('invoices.index') }}" class="bp-btn bp-btn-outline">← Back to Invoices</a>
</div>

<form method="POST" action="{{ route('invoices.store') }}">
    @csrf
    <div class="bp-card" style="margin-bottom:18px;">
        <div class="bp-card-body bp-form-grid">
            <div class="bp-field">
                <label class="bp-label">Customer *</label>
                <select name="customer_id" class="bp-select" onchange="var s=this.options[this.selectedIndex].getAttribute('data-state');if(s){document.getElementById('bpPlaceOfSupply').value=s;}" required>
                    <option value="">Select customer...</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" data-state="{{ $c->state }}">{{ $c->name }} {{ $c->company ? '('.$c->company.')' : '' }}{{ $c->state ? ' — '.$c->state : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Issue Date *</label>
                    <input type="date" name="issue_date" value="{{ date('Y-m-d') }}" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Due Date *</label>
                    <input type="date" name="due_date" value="{{ date('Y-m-d', strtotime('+14 days')) }}" class="bp-input" required>
                </div>
            </div>
            <div class="bp-field">
                <label class="bp-label">Place of Supply (State for GST)</label>
                <select name="place_of_supply" id="bpPlaceOfSupply" class="bp-select">
                    <option value="">Auto (Customer State / Business State)</option>
                    @foreach(\App\Services\GstCalculatorService::INDIAN_STATES as $code => $stateName)
                        <option value="{{ $stateName }}">{{ $code }} - {{ $stateName }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="bp-card" id="bpLineItemsBuilder" style="margin-bottom:18px;">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Invoice Line Items</h2>
            <button type="button" id="bpAddLineBtn" class="bp-btn bp-btn-sm bp-btn-soft">+ Add Line</button>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead>
                <tr>
                    <th style="width:22%;">Catalog Product (Optional)</th>
                    <th style="width:24%;">Description *</th>
                    <th style="width:12%;">HSN/SAC</th>
                    <th style="width:10%;">Qty *</th>
                    <th style="width:14%;">Unit Price ({{ $sym }})</th>
                    <th style="width:12%;text-align:right;">Total</th>
                    <th style="width:6%;"></th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        <select name="items[0][product_id]" class="bp-select bp-line-product">
                            <option value="">Custom item...</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" data-price="{{ $p->selling_price }}" data-name="{{ $p->name }}" data-hsn="{{ $p->hsn_sac }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="text" name="items[0][description]" placeholder="Service or product description" class="bp-input bp-line-desc" required></td>
                    <td><input type="text" name="items[0][hsn_sac]" maxlength="20" placeholder="HSN/SAC" class="bp-input bp-line-hsn"></td>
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
                <label class="bp-label">Invoice Notes</label>
                <textarea name="notes" rows="4" class="bp-textarea">{{ $profile->invoice_footer_notes }}</textarea>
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
                <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;padding:11px;margin-top:6px;">Generate Smart Invoice</button>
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
                    <option value="{{ $p->id }}" data-price="{{ $p->selling_price }}" data-name="{{ $p->name }}" data-hsn="{{ $p->hsn_sac }}">{{ $p->name }}</option>
                @endforeach
            </select>
        </td>
        <td><input type="text" name="items[__INDEX__][description]" placeholder="Service or product description" class="bp-input bp-line-desc" required></td>
        <td><input type="text" name="items[__INDEX__][hsn_sac]" maxlength="20" placeholder="HSN/SAC" class="bp-input bp-line-hsn"></td>
        <td><input type="number" name="items[__INDEX__][quantity]" value="1" min="1" class="bp-input bp-line-qty" required></td>
        <td><input type="number" step="0.01" min="0" name="items[__INDEX__][unit_price]" value="0.00" class="bp-input bp-line-price" required></td>
        <td style="text-align:right;font-weight:700;">{{ $sym }}<span class="bp-line-total">0.00</span></td>
        <td><button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-remove-line">×</button></td>
    </tr>
</template>
@endsection
