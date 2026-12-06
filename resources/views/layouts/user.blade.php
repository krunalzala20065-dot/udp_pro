<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'My Panel') · {{ $businessProfile->business_name ?? 'BizPilot' }}</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}">
</head>
<body class="bp-user-body">
@php
    $user = auth()->user();
    $sym = $businessProfile->currency_symbol ?? '₹';
@endphp

<header class="bp-user-topbar">
    <div class="bp-user-topbar-inner">
        <a href="{{ route('user.dashboard') }}" style="display:flex;align-items:center;gap:11px;text-decoration:none;">
            <div class="bp-brand-logo" style="background:linear-gradient(135deg,#0d9488,#0284c7);">BP</div>
            <div>
                <div style="font-size:15.5px;font-weight:800;color:var(--bp-text);">{{ $businessProfile->business_name ?? 'BizPilot' }}</div>
                <div style="font-size:11.5px;color:#0f766e;font-weight:700;">Customer & User Panel</div>
            </div>
        </a>

        <nav class="bp-user-nav-pills">
            <a href="{{ route('user.dashboard') }}" class="bp-user-pill {{ request()->routeIs('user.dashboard') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('user.shop') }}" class="bp-user-pill {{ request()->routeIs('user.shop') ? 'active' : '' }}">Shop Catalog</a>
            <a href="{{ route('user.orders') }}" class="bp-user-pill {{ request()->routeIs('user.orders') ? 'active' : '' }}">My Orders & Invoices</a>
            <a href="{{ route('user.tickets') }}" class="bp-user-pill {{ request()->routeIs('user.tickets') ? 'active' : '' }}">Support Tickets</a>
            <a href="{{ route('user.profile') }}" class="bp-user-pill {{ request()->routeIs('user.profile*') ? 'active' : '' }}">Profile & Security</a>
        </nav>

        <div style="display:flex;align-items:center;gap:10px;">
            <a href="{{ route('user.profile') }}" style="display:flex;align-items:center;gap:8px;text-decoration:none;padding:4px 10px 4px 4px;border-radius:999px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);">
                <x-user-avatar :user="$user" :size="32" :font-size="12" />
                <span style="font-size:13px;font-weight:700;color:var(--bp-text);">{{ $user->name }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">Sign Out</button>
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
</body>
</html>
