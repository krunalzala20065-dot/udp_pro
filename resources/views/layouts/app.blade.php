<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ $businessProfile->business_name ?? 'BizPilot' }}</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}">
    @stack('styles')
</head>
<body>
@php
    $user = auth()->user();
    $sym = $businessProfile->currency_symbol ?? '₹';
@endphp
<div class="bp-shell">
    <!-- Sidebar -->
    <aside class="bp-sidebar" id="bpSidebar">
        <div class="bp-brand">
            <div class="bp-brand-logo">BP</div>
            <div>
                <div class="bp-brand-title">BIZPILOT</div>
                <div class="bp-brand-sub">{{ $businessProfile->business_name ?? 'AI Operations' }}</div>
            </div>
        </div>

        <nav class="bp-nav">
            <div class="bp-nav-group">Core Operations</div>
            <a href="{{ route('dashboard') }}" class="bp-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                Dashboard
            </a>
            <a href="{{ route('customers.index') }}" class="bp-nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Customers (CRM)
            </a>
            <a href="{{ route('sales.index') }}" class="bp-nav-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                Sales Orders
            </a>
            <a href="{{ route('quotations.index') }}" class="bp-nav-link {{ request()->routeIs('quotations.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M9 15l2 2 4-4"/></svg>
                Quotations & Estimates
            </a>
            <a href="{{ route('invoices.index') }}" class="bp-nav-link {{ request()->routeIs('invoices.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                Billing & Invoices
                @if($navOverdueAlerts->count() > 0)
                    <span class="bp-nav-pill">{{ $navOverdueAlerts->count() }}</span>
                @endif
            </a>
            <a href="{{ route('products.index') }}" class="bp-nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                Inventory & Stock
                @if($navLowStockAlerts->count() > 0)
                    <span class="bp-nav-pill">{{ $navLowStockAlerts->count() }}</span>
                @endif
            </a>
            <a href="{{ route('finance.index') }}" class="bp-nav-link {{ request()->routeIs('finance.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                Finance & Payments
            </a>

            <div class="bp-nav-group">AI & Automation</div>
            <a href="{{ route('ai.assistant') }}" class="bp-nav-link {{ request()->routeIs('ai.assistant') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a4 4 0 0 1 4 4v2a4 4 0 0 1-8 0V6a4 4 0 0 1 4-4z"/><path d="M16 14H8a5 5 0 0 0-5 5v3h18v-3a5 5 0 0 0-5-5z"/></svg>
                AI Assistant
            </a>
            <a href="{{ route('ai.agents') }}" class="bp-nav-link {{ request()->routeIs('ai.agents') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.79 1 1.44 1.07H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Specialized AI Agents
            </a>
            <a href="{{ route('automations.index') }}" class="bp-nav-link {{ request()->routeIs('automations.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                Automation Tasks
            </a>

            <div class="bp-nav-group">Intelligence & Admin</div>
            <a href="{{ route('reports.index') }}" class="bp-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                Reports & Analytics
            </a>
            <a href="{{ route('data-transfer.index') }}" class="bp-nav-link {{ request()->routeIs('data-transfer.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Import / Export
            </a>
            @if($user->hasRole('admin', 'manager'))
                <a href="{{ route('admin.tickets') }}" class="bp-nav-link {{ request()->routeIs('admin.tickets*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    Support Tickets
                    @if(($navOpenTicketsCount ?? 0) > 0)
                        <span class="bp-nav-pill">{{ $navOpenTicketsCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.coupons') }}" class="bp-nav-link {{ request()->routeIs('admin.coupons*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                    Promo Coupons
                </a>
                <a href="{{ route('admin.announcements') }}" class="bp-nav-link {{ request()->routeIs('admin.announcements*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 11l18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>
                    Announcements
                </a>
                <a href="{{ route('business.profile') }}" class="bp-nav-link {{ request()->routeIs('business.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                    Business Profile
                </a>
            @endif
            @if($user->isAdmin())
                <a href="{{ route('admin.index') }}" class="bp-nav-link {{ request()->routeIs('admin.index') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    Admin Management
                </a>
            @endif

            <div class="bp-nav-group">User Self-Service</div>
            <a href="{{ route('tasks.index') }}" class="bp-nav-link {{ request()->routeIs('tasks.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                {{ $user->hasRole('admin', 'manager') ? 'Team Tasks' : 'My Tasks' }}
                @if(($navMyTasksCount ?? 0) > 0)
                    <span class="bp-nav-pill">{{ $navMyTasksCount }}</span>
                @endif
            </a>
            <a href="{{ route('profile.show') }}" class="bp-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                My Profile & Activity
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
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="background:transparent;color:#cbd5e1;border-color:#334155;" title="Sign Out">Exit</button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="bp-main">
        <header class="bp-topbar">
            <div class="bp-topbar-left">
                <button type="button" class="bp-mobile-toggle" id="bpMobileToggle" aria-label="Toggle Menu">☰</button>

                <div class="bp-search-wrap">
                    <span class="bp-search-icon">🔍</span>
                    <input type="text"
                           id="bpGlobalSearch"
                           class="bp-search-input"
                           data-url="{{ route('search.global') }}"
                           placeholder="Smart search customers, products, sales, invoices..."
                           autocomplete="off">
                    <span class="bp-search-kbd">Ctrl+K</span>
                    <div id="bpSearchDropdown" class="bp-search-dropdown"></div>
                </div>
            </div>

            <div class="bp-topbar-right">
                <a href="{{ route('sales.create') }}" class="bp-btn bp-btn-sm bp-btn-primary">+ New Sale</a>
                <a href="{{ route('ai.assistant') }}" class="bp-btn bp-btn-sm bp-btn-soft">Ask AI</a>

                <div class="bp-popover-wrap">
                    <button type="button" id="bpNotifBtn" class="bp-btn bp-btn-sm bp-btn-outline">
                        Alerts
                        @if($navAlertCount > 0)
                            <span class="bp-badge bp-badge-rose">{{ $navAlertCount }}</span>
                        @endif
                    </button>
                    <div id="bpNotifPopover" class="bp-popover">
                        <div style="padding:12px 14px;border-bottom:1px solid var(--bp-border);font-weight:600;font-size:13px;">
                            Operational Alerts ({{ $navAlertCount }})
                        </div>
                        <div style="max-height:300px;overflow-y:auto;">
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
                        <div class="bp-alert {{ $ann->type === 'success' ? 'bp-alert-success' : ($ann->type === 'warning' ? 'bp-alert-error' : '') }}" style="{{ $ann->type === 'info' ? 'background:#eef2ff;color:#3730a3;border:1px solid #c7d2fe;' : '' }}">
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

<script src="{{ asset('js/bizpilot-charts.js') }}"></script>
<script src="{{ asset('js/bizpilot.js') }}"></script>
@stack('scripts')
</body>
</html>
