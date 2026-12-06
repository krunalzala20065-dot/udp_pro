@extends('layouts.guest')
@section('title', 'Create Team Account')
@section('hero_badge', 'Admin & Operations Setup')
@section('hero_title', 'Launch Your Business Operations Workspace')
@section('hero_subtitle', 'Create an internal Admin or Staff workspace account. Looking to shop or track orders? Switch to Customer Registration.')

@section('hero_features')
    <div class="bp-auth-feature-item"><span>🧾</span><div><strong>Smart Billing & PDF Invoices</strong> — Automated GST/Tax & payment ledgers</div></div>
    <div class="bp-auth-feature-item"><span>📦</span><div><strong>Inventory & Quotations</strong> — Real-time stock & 1-click quote conversion</div></div>
@endsection

@section('content')
    <div class="bp-auth-tabs">
        <a href="{{ route('register') }}" class="bp-auth-tab active-admin">Team Registration</a>
        <a href="{{ route('user.register') }}" class="bp-auth-tab">Customer Registration</a>
    </div>

    <div style="margin-bottom:18px;">
        <h1 style="margin:0;font-size:20px;font-weight:800;letter-spacing:-0.02em;">Create Team Workspace Account</h1>
        <p style="margin:2px 0 0;font-size:13px;color:var(--bp-text-muted);">First account becomes Admin; subsequent accounts join as Staff</p>
    </div>

    @if($errors->any())
        <div class="bp-alert bp-alert-error">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register.submit') }}" style="display:flex;flex-direction:column;gap:12px;">
        @csrf
        <div class="bp-field">
            <label class="bp-label" for="name">Full Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" class="bp-input" required>
        </div>

        <div class="bp-field">
            <label class="bp-label" for="business_name">Business / Company Name</label>
            <input id="business_name" type="text" name="business_name" value="{{ old('business_name') }}" placeholder="Optional" class="bp-input">
        </div>

        <div class="bp-field">
            <label class="bp-label" for="email">Work Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="bp-input" required>
        </div>

        <div class="bp-field">
            <label class="bp-label" for="phone">Phone</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="bp-input">
        </div>

        <div class="bp-form-grid">
            <div class="bp-field">
                <label class="bp-label" for="password">Password</label>
                <input id="password" type="password" name="password" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label" for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="bp-input" required>
            </div>
        </div>

        <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;padding:11px;margin-top:4px;">Create Team Account</button>
    </form>

    <div style="margin-top:16px;text-align:center;font-size:13px;color:var(--bp-text-muted);">
        Already registered? <a href="{{ route('login') }}" style="font-weight:600;">Admin & Team Sign In</a>
    </div>
@endsection
