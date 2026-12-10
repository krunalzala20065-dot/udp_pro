<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'My Panel') · {{ $businessProfile->business_name ?? 'BizPilot' }}</title>
    @if(!empty($businessProfile->favicon_path))
        <link rel="icon" href="{{ asset($businessProfile->favicon_path) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}?v={{ @filemtime(public_path('css/bizpilot.css')) }}">
    <script>try{var t=localStorage.getItem('bp_theme')||'dark';document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
</head>
<body class="bp-user-body">
<div class="bp-live-bg" aria-hidden="true">
    <canvas class="bp-live-canvas"></canvas>
    <span class="bp-live-orb bp-live-orb-a"></span>
    <span class="bp-live-orb bp-live-orb-b"></span>
    <span class="bp-live-orb bp-live-orb-c"></span>
    <div class="bp-live-grid"></div>
</div>
@php
    $user = auth()->user();
    $sym = $businessProfile->currency_symbol ?? '₹';
@endphp

<header class="bp-user-topbar">
    <div class="bp-user-topbar-inner">
        <a href="{{ route('user.dashboard') }}" style="display:flex;align-items:center;gap:10px;text-decoration:none;min-width:0;">
            @if(!empty($businessProfile->logo_path))
                <img src="{{ asset($businessProfile->logo_path) }}" alt="Logo" style="width:36px;height:36px;border-radius:10px;object-fit:cover;flex-shrink:0;">
            @else
                <div class="bp-brand-logo" style="width:36px;height:36px;font-size:14px;">BP</div>
            @endif
            <div class="bp-brand-text-desktop">
                <div class="bp-wordmark" style="font-size:15.5px;">{{ $businessProfile->business_name ?? 'BizPilot' }}</div>
                <div style="font-size:10.5px;color:var(--bp-primary);font-weight:700;">Customer Panel · v{{ $businessProfile->app_version ?? '2.0.0' }}</div>
            </div>
        </a>

        <nav class="bp-user-nav-pills">
            <a href="{{ route('user.dashboard') }}" class="bp-user-pill {{ request()->routeIs('user.dashboard') ? 'active' : '' }}">{{ __('Dashboard') }}</a>
            <a href="{{ route('user.shop') }}" class="bp-user-pill {{ request()->routeIs('user.shop') ? 'active' : '' }}">{{ __('Shop') }}</a>
            <a href="{{ route('user.orders') }}" class="bp-user-pill {{ request()->routeIs('user.orders') ? 'active' : '' }}">{{ __('Orders') }}</a>
            <a href="{{ route('user.tickets') }}" class="bp-user-pill {{ request()->routeIs('user.tickets*') ? 'active' : '' }}">{{ __('Support') }}</a>
            <a href="{{ route('user.inquiries') }}" class="bp-user-pill {{ request()->routeIs('user.inquiries*') ? 'active' : '' }}">{{ __('Inquiries') }}</a>
            <a href="{{ route('user.feedback') }}" class="bp-user-pill {{ request()->routeIs('user.feedback*') ? 'active' : '' }}">{{ __('Feedback') }}</a>
            <a href="{{ route('user.activity') }}" class="bp-user-pill {{ request()->routeIs('user.activity*') ? 'active' : '' }}">{{ __('History') }}</a>
            <a href="{{ route('user.whats-new') }}" class="bp-user-pill {{ request()->routeIs('user.whats-new') ? 'active' : '' }}">{{ __("What's New") }}</a>
            <a href="{{ route('user.help') }}" class="bp-user-pill {{ request()->routeIs('user.help') ? 'active' : '' }}">{{ __('Help') }}</a>
        </nav>

        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
            <a href="{{ route('user.notifications') }}" class="bp-btn bp-btn-sm bp-btn-outline" title="Notifications">
                🔔
                @if(($userUnreadNotificationsCount ?? 0) > 0)
                    <span class="bp-badge bp-badge-rose">{{ $userUnreadNotificationsCount }}</span>
                @endif
            </a>
            <select aria-label="Language" class="bp-select bp-hide-mobile" style="padding:5px 10px;font-size:12px;width:auto;" onchange="window.location='{{ url('/locale') }}/'+this.value">
                <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                <option value="hi" @selected(app()->getLocale() === 'hi')>हिंदी</option>
                <option value="es" @selected(app()->getLocale() === 'es')>ES</option>
            </select>
            <button type="button" id="bpThemeToggle" class="bp-btn bp-btn-sm bp-btn-outline bp-hide-mobile">☀️ Light</button>
            <a href="{{ route('user.profile') }}" class="bp-hide-mobile" style="display:flex;align-items:center;gap:8px;text-decoration:none;padding:3px 10px 3px 4px;border-radius:999px;background:var(--bp-surface);border:1px solid var(--bp-border);" title="Profile & Security">
                <x-user-avatar :user="$user" :size="28" :font-size="11" />
                <span style="font-size:12.5px;font-weight:700;color:var(--bp-text);">{{ $user->name }}</span>
            </a>
            <a href="{{ route('user.settings') }}" class="bp-btn bp-btn-sm bp-btn-soft bp-hide-mobile" title="Settings & Privacy">⚙️</a>
            <form method="POST" action="{{ route('logout') }}" class="bp-hide-mobile">
                @csrf
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">{{ __('Sign Out') }}</button>
            </form>
            <button type="button" class="bp-mobile-toggle" data-drawer-open aria-label="Open Menu">☰</button>
        </div>
    </div>
</header>

<!-- Mobile User Slide-Out Drawer -->
<div id="bpDrawerBackdrop" class="bp-drawer-backdrop"></div>
<aside id="bpMobileDrawer" class="bp-mobile-drawer" aria-label="Customer Menu">
    <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:14px;border-bottom:1px solid var(--bp-border);margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <x-user-avatar :user="$user" :size="36" :font-size="13" />
            <div>
                <div style="font-weight:700;font-size:14px;color:var(--bp-text);">{{ $user->name }}</div>
                <div style="font-size:11px;color:var(--bp-text-muted);">{{ $user->email }}</div>
            </div>
        </div>
        <button type="button" data-drawer-close class="bp-btn bp-btn-sm bp-btn-outline">✕</button>
    </div>
    <div style="display:flex;flex-direction:column;gap:6px;">
        <a href="{{ route('user.dashboard') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">🏠 Dashboard</a>
        <a href="{{ route('user.shop') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">🛍️ Shop Catalog</a>
        <a href="{{ route('user.orders') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">📦 Orders &amp; Invoices</a>
        <a href="{{ route('user.tickets') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">💬 Support Tickets</a>
        <a href="{{ route('user.inquiries') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">📩 Inquiries</a>
        <a href="{{ route('user.feedback') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">⭐ Feedback &amp; Reviews</a>
        <a href="{{ route('user.activity') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">🕒 Activity History</a>
        <a href="{{ route('user.whats-new') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">✨ What's New</a>
        <a href="{{ route('user.help') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">❓ Help Center</a>
        <a href="{{ route('user.profile') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">👤 My Profile</a>
        <a href="{{ route('user.settings') }}" class="bp-btn bp-btn-outline" style="justify-content:flex-start;">⚙️ Settings &amp; Privacy</a>
        <button type="button" class="bp-btn bp-btn-outline bp-theme-toggle-btn" style="justify-content:flex-start;">☀️ Light</button>
        <select aria-label="Language" class="bp-select" onchange="window.location='{{ url('/locale') }}/'+this.value">
            <option value="en" @selected(app()->getLocale() === 'en')>Language: English</option>
            <option value="hi" @selected(app()->getLocale() === 'hi')>Language: हिंदी</option>
            <option value="es" @selected(app()->getLocale() === 'es')>Language: Español</option>
        </select>
        <hr style="border:none;border-top:1px solid var(--bp-border);margin:8px 0;">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;">{{ __('Sign Out') }}</button>
        </form>
    </div>
</aside>

<main class="bp-user-container">
    @if(session('success'))
        <div class="bp-alert bp-alert-success">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-weight:700;color:inherit;">×</button>
        </div>
    @endif
    @if(session('error'))
        <div class="bp-alert bp-alert-error">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-weight:700;color:inherit;">×</button>
        </div>
    @endif
    @if($errors->any())
        <div class="bp-alert bp-alert-error">
            <div>
                <strong>Please fix the following:</strong>
                <ul style="margin:4px 0 0 18px;padding:0;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @yield('content')
</main>

<!-- Fixed Native Mobile Bottom Navigation Bar -->
<nav class="bp-mobile-bottom-nav" aria-label="Mobile Customer Navigation">
    <a href="{{ route('user.dashboard') }}" class="bp-bottom-tab {{ request()->routeIs('user.dashboard') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span>Home</span>
    </a>
    <a href="{{ route('user.shop') }}" class="bp-bottom-tab {{ request()->routeIs('user.shop') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
        <span>Shop</span>
    </a>
    <a href="{{ route('user.orders') }}" class="bp-bottom-tab {{ request()->routeIs('user.orders') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        <span>Orders</span>
    </a>
    <a href="{{ route('user.tickets') }}" class="bp-bottom-tab {{ request()->routeIs('user.tickets*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span>Support</span>
    </a>
    <a href="{{ route('user.profile') }}" class="bp-bottom-tab {{ request()->routeIs('user.profile*', 'user.settings*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span>Account</span>
    </a>
</nav>

<script src="{{ asset('js/bizpilot.js') }}?v={{ @filemtime(public_path('js/bizpilot.js')) }}"></script>
</body>
</html>