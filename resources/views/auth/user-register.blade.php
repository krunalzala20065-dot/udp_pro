@extends('layouts.guest')
@section('title', 'Create User Account')
@section('hero_class', 'user-theme')
@section('hero_badge', 'Customer Account Registration')
@section('hero_title', 'Join Our Self-Service User Portal')
@section('hero_subtitle', 'Pick your personal avatar and create your User account in seconds to shop, track invoices, and get 24h support.')

@section('hero_features')
    <div class="bp-auth-feature-item"><span>👤</span><div><strong>Personal User Panel</strong> — Dedicated clean dashboard & profile</div></div>
    <div class="bp-auth-feature-item"><span>🎟️</span><div><strong>Exclusive Promo Codes</strong> — Apply discounts directly at checkout</div></div>
@endsection

@section('content')
    <div class="bp-auth-tabs">
        <a href="{{ route('register') }}" class="bp-auth-tab">Team Registration</a>
        <a href="{{ route('user.register') }}" class="bp-auth-tab active-user">Customer Registration</a>
    </div>

    <div style="margin-bottom:16px;">
        <h1 style="margin:0;font-size:20px;font-weight:800;letter-spacing:-0.02em;color:var(--bp-text);">Create User Account</h1>
        <p style="margin:2px 0 0;font-size:13px;color:var(--bp-text-muted);">Choose an avatar and set up your personal portal access</p>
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

    <form method="POST" action="{{ route('user.register.submit') }}" style="display:flex;flex-direction:column;gap:12px;">
        @csrf
        <div class="bp-field">
            <label class="bp-label">Choose Your Avatar</label>
            <div class="bp-avatar-picker">
                @foreach(['preset:rocket' => '🚀', 'preset:star' => '⭐', 'preset:gem' => '💎', 'preset:fox' => '🦊', 'preset:owl' => '🦉', 'preset:spark' => '⚡'] as $val => $emoji)
                    <label class="bp-avatar-option">
                        <input type="radio" name="avatar_preset" value="{{ $val }}" @checked(old('avatar_preset', 'preset:rocket') === $val)>
                        <span class="bp-avatar-tile">{{ $emoji }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="bp-field">
            <label class="bp-label" for="name">Full Name *</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" class="bp-input" required>
        </div>

        <div class="bp-form-grid">
            <div class="bp-field">
                <label class="bp-label" for="email">Email Address *</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label" for="phone">Phone</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="bp-input">
            </div>
        </div>

        <div class="bp-form-grid">
            <div class="bp-field">
                <label class="bp-label" for="password">Password *</label>
                <input id="password" type="password" name="password" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label" for="password_confirmation">Confirm Password *</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="bp-input" required>
            </div>
        </div>

        <button type="submit" class="bp-btn bp-btn-emerald" style="width:100%;padding:11px;margin-top:4px;">Create My User Panel</button>
    </form>

    <div style="margin-top:16px;text-align:center;font-size:13px;color:var(--bp-text-muted);">
        Already have a User account? <a href="{{ route('user.login') }}" style="font-weight:700;color:var(--bp-teal);">User Sign In</a>
    </div>
@endsection
