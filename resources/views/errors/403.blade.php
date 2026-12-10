<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Access Restricted · BizPilot</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}">
    <script>try{if(localStorage.getItem('bp_theme')==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}</script>
</head>
<body>
<div class="bp-auth-page">
    <div class="bp-auth-card" style="max-width:520px;text-align:center;">
        <div style="width:56px;height:56px;border-radius:14px;background:var(--bp-rose-soft);color:var(--bp-rose);display:inline-flex;align-items:center;justify-content:center;font-size:24px;font-weight:800;margin-bottom:14px;">
            403
        </div>
        <h1 style="margin:0;font-size:22px;font-weight:800;">Access Restricted</h1>
        <p style="margin:8px 0 18px;font-size:14px;color:var(--bp-text-muted);">
            {{ $exception->getMessage() ?: 'You do not have permission to access this area.' }}
        </p>

        @auth
            <div style="padding:12px 14px;border-radius:10px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);font-size:13px;margin-bottom:18px;text-align:left;">
                <div><strong>Signed in as:</strong> {{ auth()->user()->name }} (<code>{{ auth()->user()->email }}</code>)</div>
                <div style="margin-top:4px;"><strong>Active Role:</strong> <span class="bp-badge bp-badge-indigo">{{ strtoupper(auth()->user()->role) }}</span></div>
                @if(auth()->user()->isPortalUser())
                    <div style="margin-top:6px;color:var(--bp-text-muted);font-size:12.5px;">
                        Your browser session is currently logged into a <strong>Customer User</strong> account, which cannot open Admin/Team pages.
                    </div>
                @endif
            </div>

            <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
                @if(auth()->user()->isPortalUser())
                    <a href="{{ route('user.dashboard') }}" class="bp-btn bp-btn-emerald">Go to My User Panel</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <input type="hidden" name="redirect_to" value="admin">
                        <button type="submit" class="bp-btn bp-btn-primary">Switch to Admin Login</button>
                    </form>
                @else
                    <a href="{{ route('dashboard') }}" class="bp-btn bp-btn-primary">← Back to Dashboard</a>
                @endif
            </div>
        @else
            <a href="{{ route('login') }}" class="bp-btn bp-btn-primary">Go to Sign In</a>
        @endauth
    </div>
</div>
</body>
</html>
