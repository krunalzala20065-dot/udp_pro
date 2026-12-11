@extends('layouts.guest')
@section('title', 'Customer / User Sign In')
@section('hero_class', 'user-theme')
@section('hero_badge', 'Dedicated Customer & User Panel')
@section('hero_title', 'Your Personal Shopping, Orders & Support Panel')
@section('hero_subtitle', 'Sign in to your dedicated User Panel to place orders with promo codes, download PDF invoices, track tickets, and customize your avatar.')

@section('hero_features')
    <div class="bp-auth-feature-item"><span>🛍️</span><div><strong>Self-Service Storefront</strong> — Shop catalog & apply discount coupons</div></div>
    <div class="bp-auth-feature-item"><span>📄</span><div><strong>Orders & PDF Invoices</strong> — Instant order tracking & invoice downloads</div></div>
    <div class="bp-auth-feature-item"><span>🎨</span><div><strong>Avatar & Account Control</strong> — Upload avatar, change email & password</div></div>
@endsection

@section('content')
    <div class="bp-auth-tabs">
        <a href="{{ route('login') }}" class="bp-auth-tab">Admin & Team Login</a>
        <a href="{{ route('user.login') }}" class="bp-auth-tab active-user">User / Customer Login</a>
    </div>

    <div style="margin-bottom:20px;">
        <h1 style="margin:0;font-size:21px;font-weight:800;letter-spacing:-0.02em;color:var(--bp-text);">User Portal Sign In</h1>
        <p style="margin:3px 0 0;font-size:13px;color:var(--bp-text-muted);">Sign in to your personal User Panel (separate from Admin Console)</p>
    </div>

    @if(session('success'))
        <div class="bp-alert bp-alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="bp-alert bp-alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('user.login.submit') }}" style="display:flex;flex-direction:column;gap:14px;">
        @csrf
        <div class="bp-field">
            <label class="bp-label" for="email">Your Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email address" class="bp-input" required autofocus>
        </div>

        <div class="bp-field">
            <label class="bp-label" for="password">Password</label>
            <input id="password" type="password" name="password" value="" placeholder="Enter your password" class="bp-input" required>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:13px;">
            <label style="display:flex;align-items:center;gap:8px;color:var(--bp-text-muted);cursor:pointer;">
                <input type="checkbox" name="remember" value="1"> Keep me signed in
            </label>
            <a href="{{ route('password.request') }}" style="font-weight:600;color:var(--bp-teal);">Forgot Password?</a>
        </div>

        <button type="submit" class="bp-btn bp-btn-emerald" style="width:100%;padding:11px;">Sign In to User Panel</button>
    </form>

    <div style="margin-top:18px;text-align:center;font-size:13px;color:var(--bp-text-muted);">
        New customer? <a href="{{ route('user.register') }}" style="font-weight:700;color:var(--bp-teal);">Create User Account</a>
    </div>
    <div style="margin-top:10px;display:flex;gap:8px;">
        <a href="{{ route('login') }}" class="bp-btn bp-btn-sm bp-btn-outline" style="flex:1;">Admin Login</a>
        <a href="{{ route('portal.index') }}" class="bp-btn bp-btn-sm bp-btn-soft" style="flex:1;">Guest Storefront →</a>
    </div>
@endsection
