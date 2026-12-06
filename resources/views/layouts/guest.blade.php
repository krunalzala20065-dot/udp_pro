<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sign In') · {{ $businessProfile->business_name ?? 'BizPilot' }}</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}">
</head>
<body>
<div class="bp-auth-split">
    <aside class="bp-auth-hero @yield('hero_class', '')">
        <div>
            <div style="display:flex;align-items:center;gap:12px;">
                <div class="bp-brand-logo">BP</div>
                <div>
                    <div style="font-size:18px;font-weight:800;letter-spacing:0.02em;">{{ $businessProfile->business_name ?? 'BizPilot' }}</div>
                    <div style="font-size:12px;opacity:0.75;">@yield('hero_badge', 'Operations & Customer Commerce Platform')</div>
                </div>
            </div>

            <div style="margin-top:48px;max-width:440px;">
                <h2 style="margin:0 0 12px;font-size:32px;font-weight:800;line-height:1.2;letter-spacing:-0.03em;">
                    @yield('hero_title', 'Smart Operations, Billing & Customer Self-Service')
                </h2>
                <p style="margin:0;font-size:15px;opacity:0.85;line-height:1.6;">
                    @yield('hero_subtitle', 'Unified platform with dedicated portals for Customers and Admin/Operations teams.')
                </p>

                <div class="bp-auth-feature-list">
                    @yield('hero_features')
                </div>
            </div>
        </div>

        <div style="font-size:12px;opacity:0.7;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <span>© {{ date('Y') }} {{ $businessProfile->business_name ?? 'BizPilot' }}</span>
            <a href="{{ route('portal.index') }}" style="color:#fff;font-weight:600;text-decoration:underline;">Browse Public Storefront →</a>
        </div>
    </aside>

    <main class="bp-auth-panel">
        <div class="bp-auth-card">
            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
