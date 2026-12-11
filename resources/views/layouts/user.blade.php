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
    <script>try{var t=localStorage.getItem('bp_theme')||'{{ auth()->user()->preferred_theme ?? "light" }}';if(t==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}</script>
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
        <a href="{{ route('user.dashboard') }}" style="display:flex;align-items:center;gap:11px;text-decoration:none;">
            @if(!empty($businessProfile->logo_path))
                <img src="{{ asset($businessProfile->logo_path) }}" alt="Logo" style="width:36px;height:36px;border-radius:10px;object-fit:cover;">
            @else
                <div class="bp-brand-logo">BP</div>
            @endif
            <div>
                <div style="font-size:15.5px;font-weight:800;color:var(--bp-text);">{{ $businessProfile->business_name ?? 'BizPilot' }}</div>
                <div style="font-size:11px;color:var(--bp-primary);font-weight:700;">Customer &amp; User Panel · v{{ $businessProfile->app_version ?? '2.0.0' }}</div>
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

        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('user.notifications') }}" class="bp-btn bp-btn-sm bp-btn-outline" title="Notifications">
                🔔
                @if(($userUnreadNotificationsCount ?? 0) > 0)
                    <span class="bp-badge bp-badge-rose">{{ $userUnreadNotificationsCount }}</span>
                @endif
            </a>
            <select aria-label="Language" class="bp-select" style="padding:5px 10px;font-size:12px;width:auto;" onchange="window.location='{{ url('/locale') }}/'+this.value">
                <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                <option value="hi" @selected(app()->getLocale() === 'hi')>हिंदी</option>
                <option value="es" @selected(app()->getLocale() === 'es')>ES</option>
            </select>
            <button type="button" id="bpThemeToggle" class="bp-btn bp-btn-sm bp-btn-outline">🌙 Dark</button>
            <a href="{{ route('user.profile') }}" style="display:flex;align-items:center;gap:8px;text-decoration:none;padding:4px 10px 4px 4px;border-radius:999px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);" title="Profile & Security">
                <x-user-avatar :user="$user" :size="30" :font-size="11" />
                <span style="font-size:12.5px;font-weight:700;color:var(--bp-text);">{{ $user->name }}</span>
            </a>
            <a href="{{ route('user.settings') }}" class="bp-btn bp-btn-sm bp-btn-soft" title="Settings & Privacy">⚙️</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">{{ __('Sign Out') }}</button>
            </form>
        </div>
    </div>
</header>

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
<script src="{{ asset('js/bizpilot.js') }}?v={{ @filemtime(public_path('js/bizpilot.js')) }}"></script>
</body>
</html>
