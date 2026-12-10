@extends('layouts.user')
@section('title', 'Settings & Privacy')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">User Settings, Preferences &amp; Account Deletion</h1>
        <p class="bp-page-sub">Manage theme, language, notification preferences, personal data export &amp; privacy</p>
    </div>
    <a href="{{ route('user.profile') }}" class="bp-btn bp-btn-outline">← Profile &amp; Active Sessions</a>
</div>

<div class="bp-grid bp-grid-2">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Appearance, Language &amp; Notifications</h2></div>
        <form method="POST" action="{{ route('user.settings.update') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:14px;">
            @csrf @method('PUT')
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Preferred Theme</label>
                    <select name="preferred_theme" class="bp-select">
                        <option value="light" @selected($user->preferred_theme === 'light')>Light Mode (Emerald &amp; White)</option>
                        <option value="dark" @selected($user->preferred_theme === 'dark')>Dark Mode</option>
                        <option value="system" @selected($user->preferred_theme === 'system')>Follow System</option>
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Language</label>
                    <select name="preferred_language" class="bp-select">
                        <option value="en" @selected($user->preferred_language === 'en')>English</option>
                        <option value="hi" @selected($user->preferred_language === 'hi')>Hindi (हिंदी)</option>
                        <option value="es" @selected($user->preferred_language === 'es')>Spanish</option>
                    </select>
                </div>
            </div>

            @php
                $np = $user->notification_preferences ?? ['tickets' => true, 'payments' => true, 'inquiries' => true, 'announcements' => true];
                $ps = $user->privacy_settings ?? ['show_profile' => true];
            @endphp

            <div style="display:flex;flex-direction:column;gap:8px;padding:12px;background:var(--bp-surface-alt);border-radius:10px;">
                <strong style="font-size:13px;">Notification Preferences</strong>
                <label style="font-size:13px;display:flex;gap:8px;align-items:center;"><input type="checkbox" name="notify_tickets" value="1" @checked($np['tickets'] ?? true)> Support Ticket Updates</label>
                <label style="font-size:13px;display:flex;gap:8px;align-items:center;"><input type="checkbox" name="notify_payments" value="1" @checked($np['payments'] ?? true)> Payment &amp; Invoice Receipts</label>
                <label style="font-size:13px;display:flex;gap:8px;align-items:center;"><input type="checkbox" name="notify_inquiries" value="1" @checked($np['inquiries'] ?? true)> Inquiry Responses</label>
                <label style="font-size:13px;display:flex;gap:8px;align-items:center;"><input type="checkbox" name="notify_announcements" value="1" @checked($np['announcements'] ?? true)> What's New &amp; Announcements</label>
            </div>

            <label style="font-size:13px;display:flex;gap:8px;align-items:center;">
                <input type="checkbox" name="privacy_show_profile" value="1" @checked($ps['show_profile'] ?? true)> Allow support team to see full contact details
            </label>

            <button type="submit" class="bp-btn bp-btn-primary">Save Preferences</button>
        </form>
    </div>

    <div style="display:flex;flex-direction:column;gap:18px;">
        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Personal Data Portability</h2></div>
            <div class="bp-card-body">
                <p style="font-size:13px;color:var(--bp-text-muted);margin-top:0;">Download a complete JSON copy of your profile, orders, GST invoices, payments, tickets, inquiries, and login history.</p>
                <a href="{{ route('user.profile.export-data') }}" class="bp-btn bp-btn-outline">Download My Personal Data</a>
            </div>
        </div>

        <div class="bp-card" style="border-color:#fecaca;">
            <div class="bp-card-head"><h2 class="bp-card-title" style="color:var(--bp-rose);">Account Deletion &amp; Deactivation</h2></div>
            <div class="bp-card-body">
                <p style="font-size:12.5px;color:var(--bp-text-muted);margin-top:0;">
                    Deleting your account will remove login access and personal profile details after admin approval. <strong>Tax invoices and statutory financial records are retained per accounting regulations.</strong>
                </p>

                @if($deletionRequest)
                    <div style="padding:10px 12px;border-radius:10px;background:var(--bp-amber-soft);margin-bottom:12px;font-size:13px;">
                        <strong>Latest Request Status:</strong> {{ strtoupper($deletionRequest->status) }}
                        @if($deletionRequest->admin_decision_notes)
                            <div style="margin-top:4px;">Admin Note: {{ $deletionRequest->admin_decision_notes }}</div>
                        @endif
                        @if($deletionRequest->status === 'pending')
                            <form method="POST" action="{{ route('user.privacy.cancel-deletion', $deletionRequest) }}" style="margin-top:8px;">
                                @csrf
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">Cancel Deletion Request</button>
                            </form>
                        @endif
                    </div>
                @endif

                @if(! $deletionRequest || $deletionRequest->status !== 'pending')
                    <form method="POST" action="{{ route('user.privacy.request-deletion') }}" style="display:flex;flex-direction:column;gap:10px;">
                        @csrf
                        <div class="bp-field">
                            <label class="bp-label">Reason (Optional)</label>
                            <textarea name="reason" rows="2" class="bp-textarea" placeholder="Why are you leaving?"></textarea>
                        </div>
                        <div class="bp-field">
                            <label class="bp-label">Confirm Password *</label>
                            <input type="password" name="current_password" class="bp-input" required>
                        </div>
                        <button type="submit" class="bp-btn bp-btn-danger">Request Account Deletion</button>
                    </form>
                @endif

                <hr style="border:none;border-top:1px solid var(--bp-border);margin:14px 0;">
                <form method="POST" action="{{ route('user.privacy.deactivate') }}" onsubmit="return confirm('Deactivate your account now? You will be signed out.');" style="display:flex;gap:8px;align-items:center;">
                    @csrf
                    <input type="password" name="current_password" placeholder="Current password to deactivate" class="bp-input" required>
                    <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="white-space:nowrap;">Self-Deactivate</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
