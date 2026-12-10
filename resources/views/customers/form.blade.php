@extends('layouts.app')
@section('title', $customer->exists ? 'Edit Customer' : 'Add Customer')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">{{ $customer->exists ? 'Edit Customer: '.$customer->name : 'Add New Customer' }}</h1>
        <p class="bp-page-sub">Maintain accurate CRM contact, segment, and credit terms</p>
    </div>
    <a href="{{ route('customers.index') }}" class="bp-btn bp-btn-outline">← Back to Customers</a>
</div>

<div class="bp-card" style="max-width:860px;">
    <div class="bp-card-body">
        <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="bp-form-grid">
            @csrf
            @if($customer->exists) @method('PUT') @endif

            <div class="bp-field">
                <label class="bp-label">Full Name *</label>
                <input type="text" name="name" value="{{ old('name', $customer->name) }}" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Company Name</label>
                <input type="text" name="company" value="{{ old('company', $customer->company) }}" class="bp-input">
            </div>

            <div class="bp-field">
                <label class="bp-label">Email Address</label>
                <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" class="bp-input">
            </div>

            <div class="bp-field">
                <label class="bp-label">Segment *</label>
                <select name="segment" class="bp-select" required>
                    @foreach(\App\Models\Customer::SEGMENTS as $seg)
                        <option value="{{ $seg }}" @selected(old('segment', $customer->segment) === $seg)>{{ strtoupper($seg) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="bp-field">
                <label class="bp-label">Status *</label>
                <select name="status" class="bp-select" required>
                    <option value="active" @selected(old('status', $customer->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $customer->status) === 'inactive')>Inactive</option>
                </select>
            </div>

            <div class="bp-field">
                <label class="bp-label">GSTIN (15-digit, optional)</label>
                <input type="text" name="gstin" maxlength="20" placeholder="e.g. 27ABCDE1234F1Z5" value="{{ old('gstin', $customer->gstin) }}" class="bp-input" style="text-transform:uppercase;">
            </div>
            <div class="bp-field">
                <label class="bp-label">City</label>
                <input type="text" name="city" value="{{ old('city', $customer->city) }}" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">State (for GST)</label>
                <select name="state" id="bpCustomerState" class="bp-select" onchange="var opt=this.options[this.selectedIndex];document.getElementById('bpCustomerStateCode').value=opt.getAttribute('data-code')||'';">
                    <option value="">Select Indian State / UT</option>
                    @foreach(\App\Services\GstCalculatorService::INDIAN_STATES as $code => $stateName)
                        <option value="{{ $stateName }}" data-code="{{ $code }}" @selected(old('state', $customer->state) === $stateName)>{{ $code }} - {{ $stateName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="bp-field">
                <label class="bp-label">GST State Code</label>
                <input type="text" name="state_code" id="bpCustomerStateCode" maxlength="5" placeholder="e.g. 27" value="{{ old('state_code', $customer->state_code) }}" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Country</label>
                <input type="text" name="country" value="{{ old('country', $customer->country) }}" class="bp-input">
            </div>

            <div class="bp-field">
                <label class="bp-label">Address</label>
                <input type="text" name="address" value="{{ old('address', $customer->address) }}" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Credit Limit</label>
                <input type="number" step="0.01" min="0" name="credit_limit" value="{{ old('credit_limit', $customer->credit_limit ?? 0) }}" class="bp-input">
            </div>

            <div class="bp-field bp-field-full">
                <label class="bp-label">CRM Notes</label>
                <textarea name="notes" rows="3" class="bp-textarea">{{ old('notes', $customer->notes) }}</textarea>
            </div>

            <div class="bp-field-full" style="display:flex;justify-content:flex-end;gap:10px;">
                <a href="{{ route('customers.index') }}" class="bp-btn bp-btn-outline">Cancel</a>
                <button type="submit" class="bp-btn bp-btn-primary">{{ $customer->exists ? 'Save Changes' : 'Create Customer' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
