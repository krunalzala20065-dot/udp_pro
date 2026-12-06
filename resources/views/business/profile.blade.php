@extends('layouts.app')
@section('title', 'Business Profile')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Business Profile & Billing Defaults</h1>
        <p class="bp-page-sub">Configure company identity, currency, tax rate, and invoice branding</p>
    </div>
</div>

<div class="bp-card" style="max-width:920px;">
    <div class="bp-card-head">
        <h2 class="bp-card-title">Company Details</h2>
        <span class="bp-badge bp-badge-indigo">{{ $profile->currency }} ({{ $profile->currency_symbol }})</span>
    </div>
    <div class="bp-card-body">
        <form method="POST" action="{{ route('business.profile.update') }}" class="bp-form-grid">
            @csrf
            @method('PUT')

            <div class="bp-field">
                <label class="bp-label">Business Name *</label>
                <input type="text" name="business_name" value="{{ old('business_name', $profile->business_name) }}" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Tagline</label>
                <input type="text" name="tagline" value="{{ old('tagline', $profile->tagline) }}" class="bp-input">
            </div>

            <div class="bp-field">
                <label class="bp-label">Industry</label>
                <input type="text" name="industry" value="{{ old('industry', $profile->industry) }}" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Tax ID / GST / VAT Number</label>
                <input type="text" name="tax_id" value="{{ old('tax_id', $profile->tax_id) }}" class="bp-input">
            </div>

            <div class="bp-field">
                <label class="bp-label">Business Email</label>
                <input type="email" name="email" value="{{ old('email', $profile->email) }}" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $profile->phone) }}" class="bp-input">
            </div>

            <div class="bp-field">
                <label class="bp-label">Website</label>
                <input type="text" name="website" value="{{ old('website', $profile->website) }}" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Street Address</label>
                <input type="text" name="address" value="{{ old('address', $profile->address) }}" class="bp-input">
            </div>

            <div class="bp-field">
                <label class="bp-label">City</label>
                <input type="text" name="city" value="{{ old('city', $profile->city) }}" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Country</label>
                <input type="text" name="country" value="{{ old('country', $profile->country) }}" class="bp-input">
            </div>

            <div class="bp-field">
                <label class="bp-label">Currency Code *</label>
                <input type="text" name="currency" value="{{ old('currency', $profile->currency) }}" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Currency Symbol *</label>
                <input type="text" name="currency_symbol" value="{{ old('currency_symbol', $profile->currency_symbol) }}" class="bp-input" required>
            </div>

            <div class="bp-field">
                <label class="bp-label">Default Tax Rate (%) *</label>
                <input type="number" step="0.01" name="default_tax_rate" value="{{ old('default_tax_rate', $profile->default_tax_rate) }}" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Invoice Prefix *</label>
                <input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $profile->invoice_prefix) }}" class="bp-input" required>
            </div>

            <div class="bp-field">
                <label class="bp-label">Fiscal Year Start *</label>
                <select name="fiscal_year_start" class="bp-select">
                    @foreach(['January', 'April', 'July', 'October'] as $month)
                        <option value="{{ $month }}" @selected(old('fiscal_year_start', $profile->fiscal_year_start) === $month)>{{ $month }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bp-field bp-field-full">
                <label class="bp-label">Invoice Footer Notes</label>
                <textarea name="invoice_footer_notes" rows="3" class="bp-textarea">{{ old('invoice_footer_notes', $profile->invoice_footer_notes) }}</textarea>
            </div>

            <div class="bp-field-full" style="display:flex;justify-content:flex-end;">
                <button type="submit" class="bp-btn bp-btn-primary">Save Business Profile</button>
            </div>
        </form>
    </div>
</div>
@endsection
