@extends('layouts.guest')
@section('title', 'Admin & Team Sign In')
@section('hero_badge', 'Admin & Operations Console')
@section('hero_title', 'Manage Sales, Inventory, AI Agents & Team Governance')
@section('hero_subtitle', 'Sign in to the Operations & Admin Workspace to control billing, customers, automations, and support tickets.')

@section('hero_features')
    <div class="bp-auth-feature-item"><span>📊</span><div><strong>Live Operations Dashboard</strong> — Revenue, profit & overdue tracking</div></div>
    <div class="bp-auth-feature-item"><span>🤖</span><div><strong>AI Assistant & Agents</strong> — Natural-language database commands</div></div>
    <div class="bp-auth-feature-item"><span>🛡️</span><div><strong>Admin Governance</strong> — Role management, coupons, tickets & audit logs</div></div>
@endsection

@section('content')
    <div class="bp-auth-tabs">
        <a href="{{ route('login') }}" class="bp-auth-tab active-admin">Admin & Team Login</a>
        <a href="{{ route('user.login') }}" class="bp-auth-tab">User / Customer Login</a>
    </div>

    <div style="margin-bottom:20px;">
        <h1 style="margin:0;font-size:21px;font-weight:800;letter-spacing:-0.02em;">Admin & Team Sign In</h1>
        <p style="margin:3px 0 0;font-size:13px;color:var(--bp-text-muted);">Access your internal operations & management workspace</p>
    </div>

    @if(session('success'))
        <div class="bp-alert bp-alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="bp-alert bp-alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.submit') }}" style="display:flex;flex-direction:column;gap:14px;">
        @csrf
        <div class="bp-field">
            <label class="bp-label" for="email">Work Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your work email" class="bp-input" required autofocus>
        </div>

        <div class="bp-field">
            <label class="bp-label" for="password">Password</label>
            <input id="password" type="password" name="password" value="" placeholder="Enter your password" class="bp-input" required>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:13px;">
            <label style="display:flex;align-items:center;gap:8px;color:var(--bp-text-muted);cursor:pointer;">
                <input type="checkbox" name="remember" value="1"> Keep me signed in
            </label>
            <a href="{{ route('password.request') }}" style="font-weight:600;">Forgot Password?</a>
        </div>

        <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;padding:11px;">Sign In to Admin Workspace</button>
    </form>

    <div style="margin-top:18px;text-align:center;font-size:13px;color:var(--bp-text-muted);">
        Setting up a team workspace? <a href="{{ route('register') }}" style="font-weight:600;">Register Team Account</a>
    </div>
    <div style="margin-top:10px;display:flex;gap:8px;">
        <a href="{{ route('user.login') }}" class="bp-btn bp-btn-sm bp-btn-outline" style="flex:1;">Customer Login</a>
        <a href="{{ route('portal.index') }}" class="bp-btn bp-btn-sm bp-btn-soft" style="flex:1;">Storefront →</a>
    </div>
@endsection
