@extends('layouts.app')
@section('title', 'Admin Settings & Backups')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Centralized System Settings &amp; Backup Manager</h1>
        <p class="bp-page-sub">Configure branding, logo &amp; favicon, program version, maintenance mode, security policies &amp; backups</p>
    </div>
    <a href="{{ route('business.profile') }}" class="bp-btn bp-btn-outline">GST, UPI &amp; Invoice Settings →</a>
</div>

@include('partials.admin-subnav')

<div class="bp-grid bp-grid-2">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Website Branding, Version &amp; Security Controls</h2></div>
        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" autocomplete="off" class="bp-card-body" style="display:flex;flex-direction:column;gap:14px;">
            @csrf @method('PUT')
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Platform / Business Name *</label>
                    <input type="text" name="business_name" value="{{ old('business_name', $profile->business_name) }}" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Program Version *</label>
                    <input type="text" name="app_version" value="{{ old('app_version', $profile->app_version ?? '2.0.0') }}" class="bp-input" required>
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Brand Accent Color</label>
                    <input type="color" name="brand_primary_color" value="{{ old('brand_primary_color', $profile->brand_primary_color ?? '#B45309') }}" class="bp-input" style="height:40px;padding:4px;">
                </div>
                <div class="bp-field">
                    <label class="bp-label">Support SLA Target (Hours)</label>
                    <input type="number" name="support_sla_hours" value="{{ $profile->security_settings['support_sla_hours'] ?? 24 }}" class="bp-input" min="1" max="168">
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Upload Brand Logo (PNG/JPG/SVG)</label>
                    <input type="file" name="logo_file" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">Upload Favicon (PNG/ICO)</label>
                    <input type="file" name="favicon_file" class="bp-input">
                </div>
            </div>
            <div class="bp-field">
                <label class="bp-label">Session Idle Timeout (Minutes)</label>
                <input type="number" name="session_timeout_mins" value="{{ $profile->security_settings['session_timeout_mins'] ?? 120 }}" class="bp-input" min="15" max="1440">
            </div>
            <label style="display:flex;align-items:center;gap:8px;padding:12px;border-radius:10px;background:var(--bp-amber-soft);font-size:13px;font-weight:700;cursor:pointer;">
                <input type="checkbox" name="maintenance_mode" value="1" @checked($profile->maintenance_mode ?? false)>
                Enable Maintenance Mode (Admins remain able to sign in &amp; manage platform)
            </label>

            <hr style="border:none;border-top:1px solid var(--bp-border);margin:4px 0;">
            @php
                $mail = $profile->mail_settings ?? [];
                $wa = $profile->whatsapp_settings ?? [];
                $ai = $profile->ai_settings ?? [];
                $mailDriver = $mail['mailer'] ?? 'log';
                $mailLive = in_array($mailDriver, ['brevo', 'resend', 'email_webhook'], true)
                    || ($mailDriver === 'smtp' && ! empty($mail['host']) && ! empty($mail['username']));
                $mailEvents = $mail['events'] ?? [
                    'welcome' => true,
                    'orders' => true,
                    'invoices' => true,
                    'payments' => true,
                    'tickets' => true,
                    'inquiries' => true,
                    'reminders' => true,
                ];
            @endphp
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                <strong style="font-size:13.5px;color:var(--bp-primary);">Live Email Configuration (SMTP / Cloud HTTPS)</strong>
                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                    <span class="bp-badge {{ $mailLive ? 'bp-badge-success' : 'bp-badge-muted' }}">
                        {{ $mailLive ? 'LIVE EMAIL ('.strtoupper($mailDriver).')' : 'LOCAL LOG MODE' }}
                    </span>
                    <button type="button" class="bp-btn bp-btn-sm bp-btn-soft" onclick="document.querySelector('[name=mail_mailer]').value='smtp';document.querySelector('[name=mail_host]').value='smtp.gmail.com';document.querySelector('[name=mail_port]').value='587';document.querySelector('[name=mail_encryption]').value='tls';">Use Gmail Preset</button>
                </div>
            </div>
            <div style="background:var(--bp-sky-soft);color:#0c4a6e;border:1px solid rgba(2,132,199,0.22);padding:8px 11px;border-radius:8px;font-size:12px;">
                <strong>Cloud / Railway Tip:</strong> Railway's Free Trial blocks SMTP ports (<code>587/465</code>). On Railway, choose <strong>Gmail Apps Script Relay</strong> or <strong>Brevo Free HTTPS API</strong> (sends over port <code>443</code>!).
            </div>
            <input type="hidden" name="mail_controls_present" value="1">
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Mail Driver</label>
                    <select name="mail_mailer" class="bp-select">
                        <option value="log" @selected($mailDriver === 'log')>Local Log (Safe Testing)</option>
                        <option value="smtp" @selected($mailDriver === 'smtp')>Live SMTP Server (Local PC / Pro)</option>
                        <option value="email_webhook" @selected($mailDriver === 'email_webhook')>Gmail Apps Script HTTPS Relay (Railway Free ✅)</option>
                        <option value="brevo" @selected($mailDriver === 'brevo')>Brevo Free HTTPS API (Railway Free ✅)</option>
                        <option value="resend" @selected($mailDriver === 'resend')>Resend HTTPS API (Railway Free ✅)</option>
                        <option value="sendmail" @selected($mailDriver === 'sendmail')>Sendmail</option>
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">SMTP Host / Apps Script Webhook URL &amp; Port</label>
                    <div style="display:flex;gap:6px;">
                        <input type="text" name="mail_host" placeholder="smtp.gmail.com OR https://script.google.com/macros/s/..." value="{{ old('mail_host', $mail['host'] ?? '') }}" class="bp-input">
                        <input type="number" name="mail_port" placeholder="587" value="{{ old('mail_port', $mail['port'] ?? 587) }}" class="bp-input" style="max-width:90px;">
                    </div>
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">SMTP Username (Your Gmail)</label>
                    <input type="text" name="mail_username" autocomplete="off" placeholder="you@gmail.com" value="{{ old('mail_username', $mail['username'] ?? '') }}" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">App Password / API Key / Relay Secret (blank keeps saved)</label>
                    <input type="password" name="mail_password" autocomplete="new-password" placeholder="{{ !empty($mail['password']) ? '•••••••• (Configured)' : 'Gmail App Password OR Brevo/Resend API Key' }}" class="bp-input">
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">From Email</label>
                    <input type="email" name="mail_from_address" placeholder="you@gmail.com" value="{{ old('mail_from_address', $mail['from_address'] ?? '') }}" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">Encryption</label>
                    <select name="mail_encryption" class="bp-select">
                        <option value="tls" @selected(($mail['encryption'] ?? 'tls') === 'tls')>TLS (587)</option>
                        <option value="ssl" @selected(($mail['encryption'] ?? '') === 'ssl')>SSL (465)</option>
                        <option value="none" @selected(($mail['encryption'] ?? '') === 'none')>None</option>
                    </select>
                </div>
            </div>
            <div style="background:var(--bp-surface-muted);padding:10px 12px;border-radius:10px;border:1px solid var(--bp-border);">
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;cursor:pointer;margin-bottom:8px;">
                    <input type="checkbox" name="mail_auto_enabled" value="1" @checked($mail['auto_enabled'] ?? true)>
                    Enable Automatic Email Alerts to Any Registered User / Customer Email
                </label>
                <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:12.5px;">
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="mail_events[welcome]" value="1" @checked($mailEvents['welcome'] ?? true)> New Accounts</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="mail_events[orders]" value="1" @checked($mailEvents['orders'] ?? true)> New Orders</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="mail_events[invoices]" value="1" @checked($mailEvents['invoices'] ?? true)> New Invoices</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="mail_events[payments]" value="1" @checked($mailEvents['payments'] ?? true)> Payment Receipts</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="mail_events[tickets]" value="1" @checked($mailEvents['tickets'] ?? true)> Ticket Replies</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="mail_events[inquiries]" value="1" @checked($mailEvents['inquiries'] ?? true)> Inquiry Replies</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="mail_events[reminders]" value="1" @checked($mailEvents['reminders'] ?? true)> Due Reminders</label>
                </div>
            </div>

            <hr style="border:none;border-top:1px solid var(--bp-border);margin:4px 0;">
            @php
                $waMode = old('wa_mode', $wa['mode'] ?? 'link_only');
                $waAutoOn = in_array($waMode, ['webhook', 'meta_cloud'], true) && ($wa['auto_enabled'] ?? true);
                $waEvents = $wa['events'] ?? [
                    'orders' => true,
                    'invoices' => true,
                    'payments' => true,
                    'tickets' => true,
                    'inquiries' => true,
                    'reminders' => true,
                    'welcome' => true,
                ];
            @endphp
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                <strong style="font-size:13.5px;color:var(--bp-primary);">WhatsApp Auto-Messaging (Registered Numbers)</strong>
                <span class="bp-badge {{ $waAutoOn ? 'bp-badge-success' : 'bp-badge-muted' }}">
                    {{ $waAutoOn ? 'AUTO-SEND ACTIVE ('.strtoupper($waMode).')' : 'MANUAL LINK-ONLY (OFF)' }}
                </span>
            </div>
            @if($waMode === 'webhook' && str_contains((string) ($wa['webhook_url'] ?? ''), 'webhook.site'))
                <div style="background:#fef3c7;color:#92400e;border:1px solid #f59e0b;padding:8px 11px;border-radius:8px;font-size:12px;">
                    <strong>Heads up:</strong> You are currently using <code>webhook.site</code> (test logger only — does not deliver to real phones). To send real WhatsApp messages, switch <strong>Dispatch Mode</strong> below to <strong>Meta WhatsApp Cloud API (Auto-Send)</strong>, paste your <strong>Meta Access Token</strong>, and click <strong>Save Settings</strong>.
                </div>
            @elseif($waMode === 'meta_cloud' && (empty($wa['phone_number_id']) || empty($wa['access_token'])))
                <div style="background:#fee2e2;color:#991b1b;border:1px solid #ef4444;padding:8px 11px;border-radius:8px;font-size:12px;">
                    <strong>Action needed:</strong> Meta Cloud API requires both <strong>Meta Phone Number ID</strong> and <strong>Meta Access Token</strong> (<code>EAA...</code>).
                </div>
            @endif
            <input type="hidden" name="wa_controls_present" value="1">
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Dispatch Mode</label>
                    <select name="wa_mode" class="bp-select">
                        <option value="link_only" @selected($waMode === 'link_only')>One-Click wa.me Link (Manual / Off)</option>
                        <option value="webhook" @selected($waMode === 'webhook')>Custom WhatsApp Webhook (Auto-Send)</option>
                        <option value="meta_cloud" @selected($waMode === 'meta_cloud')>Meta WhatsApp Cloud API (Auto-Send)</option>
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Webhook URL <span style="font-weight:400;color:var(--bp-text-muted);">(only for Webhook mode)</span></label>
                    <input type="text" name="wa_webhook_url" placeholder="https://api.example.com/wa-hook (leave alone for Meta Cloud)" value="{{ old('wa_webhook_url', $wa['webhook_url'] ?? '') }}" class="bp-input">
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Meta Phone Number ID</label>
                    <input type="text" name="wa_phone_number_id" value="{{ old('wa_phone_number_id', $wa['phone_number_id'] ?? '') }}" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">Meta Access Token (blank keeps saved)</label>
                    <input type="password" name="wa_access_token" autocomplete="new-password" placeholder="{{ !empty($wa['access_token']) ? '•••••••• (Configured)' : 'EAA...' }}" class="bp-input">
                </div>
            </div>
            <div style="background:var(--bp-surface-muted);padding:10px 12px;border-radius:10px;border:1px solid var(--bp-border);">
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;cursor:pointer;margin-bottom:8px;">
                    <input type="checkbox" name="wa_auto_enabled" value="1" @checked($wa['auto_enabled'] ?? true)>
                    Enable Automatic WhatsApp Alerts to Customer Registered Numbers
                </label>
                <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:12.5px;">
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="wa_events[orders]" value="1" @checked($waEvents['orders'] ?? true)> New Orders</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="wa_events[invoices]" value="1" @checked($waEvents['invoices'] ?? true)> New Invoices</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="wa_events[payments]" value="1" @checked($waEvents['payments'] ?? true)> Payment Receipts</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="wa_events[tickets]" value="1" @checked($waEvents['tickets'] ?? true)> Ticket Replies</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="wa_events[inquiries]" value="1" @checked($waEvents['inquiries'] ?? true)> Inquiry Replies</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="wa_events[reminders]" value="1" @checked($waEvents['reminders'] ?? true)> Due Reminders</label>
                    <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;"><input type="checkbox" name="wa_events[welcome]" value="1" @checked($waEvents['welcome'] ?? true)> New Accounts</label>
                </div>
            </div>

            <hr style="border:none;border-top:1px solid var(--bp-border);margin:4px 0;">
            <strong style="font-size:13.5px;color:var(--bp-primary);">Live AI Provider &amp; Receipt Vision</strong>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">AI Provider</label>
                    <select name="ai_provider" class="bp-select">
                        <option value="local" @selected(($ai['provider'] ?? 'local') === 'local')>Built-in Hindi/English Engine</option>
                        <option value="openai" @selected(($ai['provider'] ?? '') === 'openai')>OpenAI (GPT-4o / Vision)</option>
                        <option value="gemini" @selected(($ai['provider'] ?? '') === 'gemini')>Google Gemini (2.0 Flash / Vision)</option>
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">AI Model</label>
                    <input type="text" name="ai_model" placeholder="gpt-4o-mini or gemini-2.0-flash" value="{{ $ai['model'] ?? config('services.ai.model', 'gpt-4o-mini') }}" class="bp-input">
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">API Base URL (Optional)</label>
                    <input type="url" name="ai_base_url" value="{{ $ai['base_url'] ?? config('services.ai.base_url') }}" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">AI API Key (blank keeps existing)</label>
                    <input type="password" name="ai_api_key" autocomplete="new-password" placeholder="{{ !empty($ai['api_key']) ? '•••••••• (Configured)' : 'sk-... or AIza...' }}" class="bp-input">
                </div>
            </div>

            <button type="submit" class="bp-btn bp-btn-primary">Save Settings</button>
        </form>

        <div class="bp-card-body" style="padding-top:0;display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <form method="POST" action="{{ route('admin.settings.test-email') }}" style="display:flex;gap:6px;flex:1;min-width:240px;">
                @csrf
                <input type="email" name="test_email" value="{{ auth()->user()->email }}" placeholder="Test recipient email" class="bp-input" required>
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">Send Test Email</button>
            </form>
            <form method="POST" action="{{ route('admin.settings.test-whatsapp') }}" style="display:flex;gap:6px;flex:1;min-width:240px;">
                @csrf
                <input type="text" name="test_phone" value="{{ auth()->user()->phone ?: $profile->phone }}" placeholder="Test WhatsApp number (e.g. 9876543210)" class="bp-input" required>
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">Send Test WhatsApp</button>
            </form>
            <form method="POST" action="{{ route('admin.settings.test-ai') }}">
                @csrf
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-soft">Test AI Connection</button>
            </form>
            @if($waAutoOn)
                <form method="POST" action="{{ route('admin.settings.whatsapp-off') }}">
                    @csrf
                    <button type="submit" class="bp-btn bp-btn-sm bp-btn-danger">Turn Off Auto-WhatsApp (Revert)</button>
                </form>
            @endif
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Backup Management ({{ count($backupFiles) }})</h2>
            <div style="display:flex;gap:6px;">
                <form method="POST" action="{{ route('admin.backups.create') }}">@csrf
                    <input type="hidden" name="type" value="db">
                    <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">+ DB Backup</button>
                </form>
                <form method="POST" action="{{ route('admin.backups.create') }}">@csrf
                    <input type="hidden" name="type" value="code">
                    <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">+ Code ZIP</button>
                </form>
            </div>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Backup File</th><th>Type</th><th>Size</th><th style="text-align:right;">Download</th></tr></thead>
                <tbody>
                @forelse($backupFiles as $bf)
                    <tr>
                        <td>
                            <div style="font-weight:600;font-size:12.5px;">{{ $bf->name }}</div>
                            <div style="font-size:11px;color:var(--bp-text-muted);">{{ $bf->modified_at }}</div>
                        </td>
                        <td><span class="bp-badge bp-badge-slate">{{ $bf->type }}</span></td>
                        <td style="font-size:12px;">{{ number_format($bf->size / 1024, 1) }} KB</td>
                        <td style="text-align:right;">
                            <a href="{{ route('admin.backups.download', $bf->name) }}" class="bp-btn bp-btn-sm bp-btn-soft">Download</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No backups stored yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
