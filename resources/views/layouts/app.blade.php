<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $businessProfile->business_name ?? 'BizPilot' }}</title>
    @if(!empty($businessProfile->favicon_path))
        <link rel="icon" href="{{ asset($businessProfile->favicon_path) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}?v={{ @filemtime(public_path('css/bizpilot.css')) }}">
    <script>try{if(localStorage.getItem('bp_theme')==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}</script>
    @stack('styles')
</head>
<body class="bp-admin-body">
@php
    $user = auth()->user();
    $sym = $businessProfile->currency_symbol ?? '₹';
@endphp
<div class="bp-shell">
    <!-- Sidebar -->
    <aside class="bp-sidebar" id="bpSidebar">
        <div class="bp-brand">
            @if(!empty($businessProfile->logo_path))
                <img src="{{ asset($businessProfile->logo_path) }}" alt="Logo" style="width:40px;height:40px;border-radius:12px;object-fit:cover;flex-shrink:0;">
            @else
                <div class="bp-brand-logo">BP</div>
            @endif
            <div>
                <div class="bp-brand-title">BIZPILOT <span style="font-size:10px;opacity:0.75;font-weight:600;">v{{ $businessProfile->app_version ?? '2.0.0' }}</span></div>
                <div class="bp-brand-sub">{{ $businessProfile->business_name ?? 'AI Operations' }}</div>
            </div>
        </div>

        <nav class="bp-nav">
            <div class="bp-nav-group">{{ __('Core Operations') }}</div>
            <a href="{{ route('dashboard') }}" class="bp-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                {{ __('Dashboard') }}
            </a>
            <a href="{{ route('customers.index') }}" class="bp-nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                {{ __('Customers (CRM)') }}
            </a>
            <a href="{{ route('sales.index') }}" class="bp-nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                {{ __('Sales Orders') }}
            </a>
            <a href="{{ route('purchases.index') }}" class="bp-nav-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 3h5v5"/><path d="M8 3H3v5"/><path d="M12 22v-8.3a4 4 0 0 0-1.172-2.872L3 3"/><path d="m15 9 6-6"/></svg>
                {{ __('Purchases & Suppliers') }}
            </a>
            <a href="{{ route('quotations.index') }}" class="bp-nav-link {{ request()->routeIs('quotations.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M9 15l2 2 4-4"/></svg>
                {{ __('Quotations & Estimates') }}
            </a>
            <a href="{{ route('invoices.index') }}" class="bp-nav-link {{ request()->routeIs('invoices.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                {{ __('Billing & Invoices') }}
                @if($navOverdueAlerts->count() > 0)
                    <span class="bp-nav-pill">{{ $navOverdueAlerts->count() }}</span>
                @endif
            </a>
            <a href="{{ route('products.index') }}" class="bp-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                {{ __('Inventory & Stock') }}
                @if($navLowStockAlerts->count() > 0)
                    <span class="bp-nav-pill">{{ $navLowStockAlerts->count() }}</span>
                @endif
            </a>
            <a href="{{ route('finance.index') }}" class="bp-nav-link {{ request()->routeIs('finance.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                {{ __('Finance & Payments') }}
            </a>

            <div class="bp-nav-group">{{ __('AI & Automation') }}</div>
            <a href="{{ route('ai.assistant') }}" class="bp-nav-link {{ request()->routeIs('ai.assistant') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a4 4 0 0 1 4 4v2a4 4 0 0 1-8 0V6a4 4 0 0 1 4-4z"/><path d="M16 14H8a5 5 0 0 0-5 5v3h18v-3a5 5 0 0 0-5-5z"/></svg>
                {{ __('AI Assistant') }}
            </a>
            <a href="{{ route('ai.agents') }}" class="bp-nav-link {{ request()->routeIs('ai.agents') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.79 1 1.44 1.07H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                {{ __('Specialized AI Agents') }}
            </a>
            <a href="{{ route('ai.data-entry') }}" class="bp-nav-link {{ request()->routeIs('ai.data-entry*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                {{ __('AI Data Entry & Analysis') }}
            </a>
            <a href="{{ route('automations.index') }}" class="bp-nav-link {{ request()->routeIs('automations.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                {{ __('Automation Tasks') }}
            </a>

            <div class="bp-nav-group">{{ __('Intelligence & Admin') }}</div>
            <a href="{{ route('reports.index') }}" class="bp-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                {{ __('Reports & Analytics') }}
            </a>
            <a href="{{ route('data-transfer.index') }}" class="bp-nav-link {{ request()->routeIs('data-transfer.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                {{ __('Import / Export') }}
            </a>
            @if($user->hasRole('admin', 'manager'))
                <a href="{{ route('admin.tickets') }}" class="bp-nav-link {{ request()->routeIs('admin.tickets*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    {{ __('Support Tickets') }}
                    @if(($navOpenTicketsCount ?? 0) > 0)
                        <span class="bp-nav-pill">{{ $navOpenTicketsCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.inquiries') }}" class="bp-nav-link {{ request()->routeIs('admin.inquiries*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    {{ __('Inquiries CRM') }}
                </a>
            @else
                <a href="{{ route('staff.tickets') }}" class="bp-nav-link {{ request()->routeIs('staff.tickets*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    {{ __('Assigned Tickets') }}
                </a>
                <a href="{{ route('staff.inquiries') }}" class="bp-nav-link {{ request()->routeIs('staff.inquiries*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    {{ __('Assigned Inquiries') }}
                </a>
            @endif
            @if($user->hasRole('admin', 'manager'))
                <a href="{{ route('admin.feedback') }}" class="bp-nav-link {{ request()->routeIs('admin.feedback*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    {{ __('Feedback & Ideas') }}
                </a>
                <a href="{{ route('admin.content') }}" class="bp-nav-link {{ request()->routeIs('admin.content*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    {{ __('Help & Content CMS') }}
                </a>
                <a href="{{ route('admin.coupons') }}" class="bp-nav-link {{ request()->routeIs('admin.coupons*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                    {{ __('Promo Coupons') }}
                </a>
                <a href="{{ route('admin.announcements') }}" class="bp-nav-link {{ request()->routeIs('admin.announcements*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 11l18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>
                    {{ __('Announcements') }}
                </a>
                <a href="{{ route('business.profile') }}" class="bp-nav-link {{ request()->routeIs('business.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                    {{ __('Business Profile') }}
                </a>
            @endif
            <a href="{{ route('notifications.index') }}" class="bp-nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                {{ __('Notifications Center') }}
                @if(($navUnreadNotificationsCount ?? 0) > 0)
                    <span class="bp-nav-pill">{{ $navUnreadNotificationsCount }}</span>
                @endif
            </a>
            <a href="{{ route('businesses.index') }}" class="bp-nav-link {{ request()->routeIs('businesses.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M9 8h1"/><path d="M9 12h1"/><path d="M9 16h1"/><path d="M14 8h1"/><path d="M14 12h1"/><path d="M14 16h1"/><path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/></svg>
                {{ __('Multi-Business') }}
            </a>
            @if($user->isAdmin())
                <a href="{{ route('admin.index') }}" class="bp-nav-link {{ request()->routeIs('admin.index') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    {{ __('Admin Management') }}
                </a>
                <a href="{{ route('admin.deletions') }}" class="bp-nav-link {{ request()->routeIs('admin.deletions*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                    {{ __('Deletion Requests') }}
                </a>
                <a href="{{ route('admin.audit-logs') }}" class="bp-nav-link {{ request()->routeIs('admin.audit-logs*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><line x1="16" y1="13" x2="8" y2="13"/></svg>
                    {{ __('Security & Audit Logs') }}
                </a>
                <a href="{{ route('admin.settings') }}" class="bp-nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33"/></svg>
                    {{ __('Settings & Backups') }}
                </a>
            @endif
            @if($user->isSuperAdmin())
                <a href="{{ route('super-admin.index') }}" class="bp-nav-link {{ request()->routeIs('super-admin.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    Super Admin Panel
                </a>
            @endif

            <div class="bp-nav-group">{{ __('User Self-Service') }}</div>
            <a href="{{ route('tasks.index') }}" class="bp-nav-link {{ request()->routeIs('tasks.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                {{ __($user->hasRole('admin', 'manager') ? 'Team Tasks' : 'My Tasks') }}
                @if(($navMyTasksCount ?? 0) > 0)
                    <span class="bp-nav-pill">{{ $navMyTasksCount }}</span>
                @endif
            </a>
            <a href="{{ route('profile.show') }}" class="bp-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                {{ __('My Profile & Activity') }}
            </a>
            <a href="{{ route('portal.index') }}" target="_blank" class="bp-nav-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                User Storefront Portal ↗
            </a>
        </nav>

        <div class="bp-sidebar-footer">
            <a href="{{ route('profile.show') }}" style="display:flex;align-items:center;gap:10px;min-width:0;flex:1;color:inherit;text-decoration:none;" title="Open My Profile">
                <x-user-avatar :user="$user" :size="36" :font-size="12" />
                <div style="min-width:0;flex:1;">
                    <div style="color:#fff;font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $user->name }}</div>
                    <div style="color:#94a3b8;font-size:11px;text-transform:uppercase;">{{ $user->role }}</div>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="background:transparent;color:#cbd5e1;border-color:#334155;" title="{{ __('Sign Out') }}">{{ __('Exit') }}</button>
            </form>
        </div>
    </aside>
    <script>
        (function () {
            try {
                var nav = document.querySelector('#bpSidebar .bp-nav');
                if (!nav) return;
                var saved = sessionStorage.getItem('bp_sidebar_scroll');
                if (saved !== null) {
                    nav.scrollTop = parseInt(saved, 10) || 0;
                } else {
                    var active = nav.querySelector('a.bp-nav-link.active');
                    if (active && active.scrollIntoView) {
                        active.scrollIntoView({ block: 'nearest' });
                    }
                }
                var saveScroll = function () {
                    try { sessionStorage.setItem('bp_sidebar_scroll', String(nav.scrollTop)); } catch (e) {}
                };
                nav.addEventListener('scroll', saveScroll, { passive: true });
                nav.querySelectorAll('a.bp-nav-link').forEach(function (link) {
                    link.addEventListener('click', saveScroll);
                });
            } catch (e) {}
        })();
    </script>

    <!-- Main Workspace -->
    <div class="bp-main">
        <div class="bp-live-bg" aria-hidden="true">
            <canvas class="bp-live-canvas"></canvas>
            <div class="bp-live-grid"></div>
        </div>
        <header class="bp-topbar">
            <div class="bp-topbar-left">
                <button type="button" class="bp-mobile-toggle" id="bpMobileToggle" aria-label="Toggle Menu">☰</button>

                <div class="bp-search-wrap">
                    <span class="bp-search-icon">🔍</span>
                    <input type="text"
                           id="bpGlobalSearch"
                           class="bp-search-input"
                           data-url="{{ route('search.global') }}"
                           data-results-url="{{ route('search.results') }}"
                           placeholder="Universal search (Enter for full results)..."
                           autocomplete="off">
                    <span class="bp-search-kbd">Ctrl+K</span>
                    <div id="bpSearchDropdown" class="bp-search-dropdown"></div>
                </div>
            </div>

            <div class="bp-topbar-right">
                @if(($accessibleBusinesses ?? collect())->count() > 1)
                    <form method="POST" action="{{ route('businesses.switch', $businessProfile->id ?? 1) }}" class="bp-desktop-only" style="display:inline-flex;align-items:center;" onchange="this.action='{{ url('/businesses') }}/'+this.biz.value+'/switch'; this.submit();">
                        @csrf
                        <select name="biz" class="bp-select" style="padding:5px 10px;font-size:12px;max-width:170px;">
                            @foreach($accessibleBusinesses as $bizOpt)
                                <option value="{{ $bizOpt->id }}" @selected(($businessProfile->id ?? null) === $bizOpt->id)>{{ $bizOpt->business_name }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <select aria-label="Language" class="bp-select bp-desktop-only" style="padding:5px 10px;font-size:12px;width:auto;" onchange="window.location='{{ url('/locale') }}/'+this.value">
                    <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                    <option value="hi" @selected(app()->getLocale() === 'hi')>हिंदी</option>
                    <option value="es" @selected(app()->getLocale() === 'es')>ES</option>
                </select>
                <button type="button" id="bpThemeToggle" class="bp-btn bp-btn-sm bp-btn-outline">🌙 Dark</button>
                <a href="{{ route('sales.create') }}" class="bp-btn bp-btn-sm bp-btn-primary bp-desktop-only">{{ __('+ New Sale') }}</a>
                <a href="{{ route('ai.assistant') }}" class="bp-btn bp-btn-sm bp-btn-soft bp-desktop-only">{{ __('Ask AI') }}</a>
                <a href="{{ route('portal.index') }}" target="_blank" class="bp-btn bp-btn-sm bp-btn-outline bp-desktop-only">Storefront ↗</a>
                @if($user->isAdmin())
                    <a href="{{ route('admin.settings') }}" class="bp-btn bp-btn-sm bp-btn-outline bp-desktop-only" title="{{ __('Settings & Backups') }}">Settings</a>
                @endif

                <div class="bp-popover-wrap">
                    <button type="button" id="bpNotifBtn" class="bp-btn bp-btn-sm bp-btn-outline">
                        Alerts
                        @if($navAlertCount > 0)
                            <span class="bp-badge bp-badge-rose">{{ $navAlertCount }}</span>
                        @endif
                    </button>
                    <div id="bpNotifPopover" class="bp-popover">
                        <div style="padding:12px 14px;border-bottom:1px solid var(--bp-border);font-weight:600;font-size:13px;display:flex;justify-content:space-between;align-items:center;">
                            <span>Operational Alerts ({{ $navAlertCount }})</span>
                            <a href="{{ route('notifications.index') }}" style="font-size:12px;">Center →</a>
                        </div>
                        <div style="max-height:300px;overflow-y:auto;">
                            @foreach(($navNotifications ?? collect()) as $notif)
                                <a href="{{ $notif->action_url ?: route('notifications.index') }}" class="bp-search-item">
                                    <div>
                                        <div style="font-weight:600;font-size:12.5px;color:var(--bp-primary);">{{ $notif->title }}</div>
                                        <div style="font-size:11.5px;color:var(--bp-text-muted);">{{ $notif->message }}</div>
                                    </div>
                                </a>
                            @endforeach
                            @foreach($navOverdueAlerts as $inv)
                                <a href="{{ route('invoices.show', $inv) }}" class="bp-search-item">
                                    <div>
                                        <div style="font-weight:600;font-size:12.5px;color:var(--bp-rose);">Overdue {{ $inv->invoice_number }}</div>
                                        <div style="font-size:11.5px;color:var(--bp-text-muted);">{{ $inv->customer?->name }} · {{ $sym }}{{ number_format($inv->balanceDue(), 2) }}</div>
                                    </div>
                                </a>
                            @endforeach
                            @foreach($navLowStockAlerts as $prod)
                                <a href="{{ route('products.edit', $prod) }}" class="bp-search-item">
                                    <div>
                                        <div style="font-weight:600;font-size:12.5px;color:var(--bp-amber);">Low Stock: {{ $prod->name }}</div>
                                        <div style="font-size:11.5px;color:var(--bp-text-muted);">{{ $prod->stock_quantity }} {{ $prod->unit }} remaining (min {{ $prod->low_stock_threshold }})</div>
                                    </div>
                                </a>
                            @endforeach
                            @if($navAlertCount === 0)
                                <div style="padding:20px;text-align:center;color:var(--bp-text-muted);font-size:12.5px;">All systems healthy!</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="bp-content">
            @if(($workspaceAnnouncements ?? collect())->isNotEmpty())
                <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
                    @foreach($workspaceAnnouncements as $ann)
                        <div class="bp-alert {{ $ann->type === 'success' ? 'bp-alert-success' : ($ann->type === 'warning' ? 'bp-alert-error' : '') }}" style="{{ $ann->type === 'info' ? 'background:var(--bp-primary-soft);color:var(--bp-text);border:1px solid var(--bp-border);' : '' }}">
                            <span><strong>{{ $ann->title }}:</strong> {{ $ann->message }}</span>
                            <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-weight:700;color:inherit;">×</button>
                        </div>
                    @endforeach
                </div>
            @endif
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
    </div>
</div>

<!-- Fixed Mobile Bottom Navigation Bar -->
<nav class="bp-mobile-bottom-nav" aria-label="Mobile Operations Navigation">
    <a href="{{ route('dashboard') }}" class="bp-bottom-tab {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
        <span>Home</span>
    </a>
    <a href="{{ route('sales.index') }}" class="bp-bottom-tab {{ request()->routeIs('sales.*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
        <span>Sales</span>
    </a>
    <a href="{{ route('invoices.index') }}" class="bp-bottom-tab {{ request()->routeIs('invoices.*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        <span>Billing</span>
    </a>
    <a href="{{ route('ai.assistant') }}" class="bp-bottom-tab {{ request()->routeIs('ai.*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
        <span>AI Hub</span>
    </a>
    <button type="button" class="bp-bottom-tab" data-sidebar-open>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        <span>Menu</span>
    </button>
</nav>

<script src="{{ asset('js/bizpilot-charts.js') }}"></script>
<script src="{{ asset('js/bizpilot.js') }}?v={{ @filemtime(public_path('js/bizpilot.js')) }}"></script>
@stack('scripts')
</body>
</html>
