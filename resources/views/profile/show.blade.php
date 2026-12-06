@extends('layouts.app')
@section('title', 'My Profile & Account Security')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">My Profile, Avatar & Security</h1>
        <p class="bp-page-sub">Manage your avatar, personal details, login email, password, and operational activity</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('tasks.index') }}" class="bp-btn bp-btn-soft">My Tasks</a>
        <a href="{{ route('profile.export-activity') }}" class="bp-btn bp-btn-outline">Export My Activity (CSV)</a>
        <a href="{{ route('portal.index') }}" target="_blank" class="bp-btn bp-btn-outline">Storefront Portal ↗</a>
    </div>
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">My Sales Orders</div><div class="bp-kpi-val">{{ $mySalesCount }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">My Sales Volume</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $sym }}{{ number_format($mySalesTotal, 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Invoices Created</div><div class="bp-kpi-val">{{ $myInvoicesCount }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Customers Added</div><div class="bp-kpi-val">{{ $myCustomersCount }}</div></div></div>
</div>

<div class="bp-grid bp-grid-2" style="margin-bottom:20px;">
    <!-- Personal Details & Avatar Form -->
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Avatar & Personal Information</h2>
            <span class="bp-badge bp-badge-indigo">{{ strtoupper($user->role) }}</span>
        </div>
        <div class="bp-card-body">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px;">
                @csrf @method('PUT')
                <div style="display:flex;align-items:center;gap:14px;padding:12px;border-radius:12px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);">
                    <x-user-avatar :user="$user" :size="56" :font-size="18" />
                    <div>
                        <div style="font-weight:700;">{{ $user->name }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">Upload photo or pick a preset avatar</div>
                    </div>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Upload Custom Avatar (JPG/PNG/WEBP)</label>
                    <input type="file" name="avatar_file" accept="image/png,image/jpeg,image/webp" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">Or Preset Avatar</label>
                    <div class="bp-avatar-picker">
                        @foreach(['preset:briefcase' => '💼', 'preset:crown' => '👑', 'preset:rocket' => '🚀', 'preset:star' => '⭐', 'preset:gem' => '💎', 'initials' => $user->initials()] as $val => $label)
                            <label class="bp-avatar-option">
                                <input type="radio" name="avatar_preset" value="{{ $val }}" @checked(($user->avatar_path ?? 'initials') === $val)>
                                <span class="bp-avatar-tile" style="{{ $val === 'initials' ? 'font-size:14px;font-weight:800;' : '' }}">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="bp-input" required>
                </div>
                <div class="bp-form-grid">
                    <div class="bp-field">
                        <label class="bp-label">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="bp-input">
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Job Title</label>
                        <input type="text" name="job_title" value="{{ old('job_title', $user->job_title) }}" class="bp-input">
                    </div>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Avatar Theme Color</label>
                    <select name="avatar_color" class="bp-select">
                        @foreach(['#4F46E5' => 'Indigo', '#0D9488' => 'Emerald Teal', '#0284C7' => 'Sky Blue', '#7C3AED' => 'Violet', '#DB2777' => 'Rose', '#D97706' => 'Amber'] as $hex => $label)
                            <option value="{{ $hex }}" @selected(old('avatar_color', $user->avatar_color) === $hex)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;justify-content:flex-end;">
                    <button type="submit" class="bp-btn bp-btn-primary">Save Avatar & Profile</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Change Email & Password Forms -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Change Login Email</h2></div>
            <div class="bp-card-body">
                <form method="POST" action="{{ route('profile.email') }}" style="display:flex;flex-direction:column;gap:12px;">
                    @csrf @method('PUT')
                    <div class="bp-field">
                        <label class="bp-label">Email Address *</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Current Password *</label>
                        <input type="password" name="current_password" class="bp-input" required>
                    </div>
                    <div style="display:flex;justify-content:flex-end;">
                        <button type="submit" class="bp-btn bp-btn-primary">Update Email</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Security & Password</h2></div>
            <div class="bp-card-body">
                <form method="POST" action="{{ route('profile.password') }}" style="display:flex;flex-direction:column;gap:12px;">
                    @csrf @method('PUT')
                    <div class="bp-field">
                        <label class="bp-label">Current Password *</label>
                        <input type="password" name="current_password" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">New Password *</label>
                        <input type="password" name="password" class="bp-input" required>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Confirm New Password *</label>
                        <input type="password" name="password_confirmation" class="bp-input" required>
                    </div>
                    <div style="font-size:12px;color:var(--bp-text-muted);">
                        Last login: {{ $user->last_login_at ? $user->last_login_at->format('M d, Y H:i') : 'Active session' }}
                    </div>
                    <div style="display:flex;justify-content:flex-end;">
                        <button type="submit" class="bp-btn bp-btn-emerald">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="bp-grid bp-grid-2">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">My Recent Sales Orders</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Order #</th><th>Customer</th><th>Status</th><th style="text-align:right;">Total</th></tr></thead>
                <tbody>
                @forelse($myRecentSales as $s)
                    <tr>
                        <td><a href="{{ route('sales.show', $s) }}" style="font-weight:600;">{{ $s->sale_number }}</a></td>
                        <td>{{ $s->customer?->name }}</td>
                        <td><span class="bp-badge bp-badge-indigo">{{ $s->status }}</span></td>
                        <td style="text-align:right;font-weight:700;">{{ $sym }}{{ number_format((float)$s->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;color:var(--bp-text-muted);padding:20px;">No sales created by you yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">My Activity Log</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Module</th><th>Description</th><th>When</th></tr></thead>
                <tbody>
                @forelse($myActivity as $log)
                    <tr>
                        <td><span class="bp-badge bp-badge-slate">{{ $log->module }}</span></td>
                        <td>{{ $log->description }}</td>
                        <td style="font-size:12px;color:var(--bp-text-muted);">{{ $log->created_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;color:var(--bp-text-muted);padding:20px;">No recent activity recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
