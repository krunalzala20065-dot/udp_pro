<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheduled Maintenance · {{ $profile->business_name ?? 'BizPilot' }}</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}">
</head>
<body style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:var(--bp-bg);">
<div class="bp-card" style="max-width:520px;width:100%;text-align:center;padding:36px 28px;">
    <div style="width:64px;height:64px;border-radius:18px;margin:0 auto 16px;background:var(--bp-emerald-soft);color:var(--bp-primary);display:flex;align-items:center;justify-content:center;font-size:28px;">🛠️</div>
    <h1 style="margin:0 0 8px;font-size:22px;font-weight:800;">System Under Maintenance</h1>
    <p style="color:var(--bp-text-muted);margin:0 0 20px;">
        {{ $profile->business_name ?? 'BizPilot' }} is undergoing scheduled maintenance to bring you platform improvements. We will be back online shortly.
    </p>
    <a href="{{ route('login') }}" class="bp-btn bp-btn-primary">Administrator Sign In</a>
</div>
</body>
</html>
