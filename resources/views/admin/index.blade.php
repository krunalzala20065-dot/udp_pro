@extends('layouts.app')
@section('title', 'Admin Management')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Admin Management &amp; Role Governance</h1>
        <p class="bp-page-sub">Manage team accounts, RBAC permissions, coupons, announcements, support tickets &amp; system health</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('admin.tickets') }}" class="bp-btn bp-btn-outline bp-btn-sm">Support ({{ $systemStats['open_tickets'] }})</a>
        <a href="{{ route('admin.inquiries') }}" class="bp-btn bp-btn-outline bp-btn-sm">Inquiries ({{ $systemStats['pending_inquiries'] }})</a>
        <a href="{{ route('admin.feedback') }}" class="bp-btn bp-btn-outline bp-btn-sm">Feedback ({{ $systemStats['unresolved_feedback'] }})</a>
        <a href="{{ route('admin.deletions') }}" class="bp-btn bp-btn-outline bp-btn-sm">Deletions ({{ $systemStats['pending_deletions'] }})</a>
        <a href="{{ route('admin.content') }}" class="bp-btn bp-btn-outline bp-btn-sm">Help &amp; CMS</a>
        <a href="{{ route('admin.audit-logs') }}" class="bp-btn bp-btn-outline bp-btn-sm">Audit Logs</a>
        <a href="{{ route('admin.settings') }}" class="bp-btn bp-btn-soft bp-btn-sm">Settings &amp; Backups</a>
        <button type="button" data-modal-open="bpNewUserModal" class="bp-btn bp-btn-primary bp-btn-sm">+ Create User</button>
    </div>
</div>

@include('partials.admin-subnav')

<div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Users Overview</div><div class="bp-kpi-val">{{ $systemStats['users'] }}</div><div class="bp-kpi-sub">{{ $systemStats['active_users'] }} active · {{ $systemStats['inactive_users'] }} inactive · {{ $systemStats['new_registrations'] }} new (7d)</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Revenue &amp; Receivables</div><div class="bp-kpi-val" style="color:var(--bp-primary);">₹{{ number_format($systemStats['total_revenue'], 0) }}</div><div class="bp-kpi-sub">Pending: ₹{{ number_format($systemStats['pending_payments'], 0) }} · {{ $systemStats['sales'] }} orders</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Support, Inquiries &amp; Feedback</div><div class="bp-kpi-val">{{ $systemStats['open_tickets'] }} / {{ $systemStats['pending_inquiries'] }} / {{ $systemStats['unresolved_feedback'] }}</div><div class="bp-kpi-sub">Tickets / Inquiries / Unresolved Feedback</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">System &amp; Privacy</div><div class="bp-kpi-val" style="font-size:16px;">PHP {{ $systemStats['php_version'] }} · v{{ $businessProfile->app_version ?? '2.0.0' }}</div><div class="bp-kpi-sub">{{ $systemStats['pending_deletions'] }} deletion req · {{ $systemStats['system_notifications'] }} unread alerts</div></div></div>
</div>

<div class="bp-card" style="margin-bottom:20px;">
    <div class="bp-card-head">
        <h2 class="bp-card-title">User Access &amp; Governance</h2>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('admin.users.export') }}" class="bp-btn bp-btn-sm bp-btn-outline">Export Users CSV</a>
            <form method="POST" action="{{ route('admin.clear-cache') }}" style="display:inline;">
                @csrf
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-soft">Clear Cache</button>
            </form>
        </div>
    </div>
    <form method="GET" action="{{ route('admin.index') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search users..." class="bp-input" style="max-width:240px;">
        <select name="role" class="bp-select" style="max-width:150px;">
            <option value="">All Roles</option>
            @foreach(\App\Models\User::ROLES as $r)
                <option value="{{ $r }}" @selected(request('role') === $r)>{{ ucfirst($r) }}</option>
            @endforeach
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th><x-sort-link column="name" label="User" /></th>
                <th><x-sort-link column="role" label="Role" /></th>
                <th><x-sort-link column="status" label="Status" /></th>
                <th><x-sort-link column="last_login_at" label="Last Login" /></th>
                <th style="text-align:right;">Update Access</th>
            </tr>
            </thead>
            <tbody>
            @foreach($users as $u)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <x-user-avatar :user="$u" :size="36" :font-size="12" />
                            <div>
                                <div style="font-weight:700;"><a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a></div>
                                <div style="font-size:12px;color:var(--bp-text-muted);">{{ $u->email }} · {{ $u->job_title ?: 'Member' }} {!! $u->is_verified ? '<span style="color:var(--bp-primary);">✓</span>' : '' !!}</div>
                            </div>
                        </div>
                    </td>
                    <td><span class="bp-badge bp-badge-indigo">{{ strtoupper($u->role) }}</span></td>
                    <td><span class="bp-badge {{ $u->status === 'active' ? 'bp-badge-emerald' : 'bp-badge-rose' }}">{{ $u->status }}</span></td>
                    <td style="font-size:12px;color:var(--bp-text-muted);">{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Never' }}</td>
                    <td style="text-align:right;">
                        <form method="POST" action="{{ route('admin.users.update', $u) }}" style="display:inline-flex;gap:6px;align-items:center;flex-wrap:wrap;justify-content:flex-end;">
                            @csrf @method('PUT')
                            <input type="email" name="email" value="{{ $u->email }}" class="bp-input" style="width:165px;padding:5px 8px;font-size:12px;" title="Edit Email">
                            <input type="password" name="new_password" placeholder="New pass" class="bp-input" style="width:95px;padding:5px 8px;font-size:12px;" title="Reset Password (optional)">
                            <select name="role" class="bp-select" style="width:110px;padding:5px 8px;font-size:12px;">
                                @if(($availableRoles ?? collect())->isNotEmpty())
                                    @foreach($availableRoles as $r)
                                        <option value="{{ $r->slug }}" @selected($u->role === $r->slug)>{{ $r->name }}</option>
                                    @endforeach
                                @else
                                    @foreach(\App\Models\User::ROLES as $r)
                                        <option value="{{ $r }}" @selected($u->role === $r)>{{ ucfirst($r) }}</option>
                                    @endforeach
                                @endif
                            </select>
                            <select name="status" class="bp-select" style="width:95px;padding:5px 8px;font-size:12px;">
                                <option value="active" @selected($u->status === 'active')>Active</option>
                                <option value="inactive" @selected($u->status === 'inactive')>Inactive</option>
                            </select>
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-soft">Save</button>
                        </form>
                        @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.verify', $u) }}" style="display:inline;">
                                @csrf @method('PATCH')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" title="Toggle Verified">{{ $u->is_verified ? 'Unverify' : 'Verify' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.suspend', $u) }}" style="display:inline;">
                                @csrf @method('PATCH')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" title="Suspend / Restore">{{ $u->suspended_at ? 'Restore' : 'Suspend' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" style="display:inline;" onsubmit="return confirm('Delete user {{ $u->email }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="color:var(--bp-rose);">×</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>

<div class="bp-card">
    <div class="bp-card-head">
        <h2 class="bp-card-title">System Security & Activity Audit Log</h2>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <form method="GET" action="{{ route('admin.index') }}" style="display:inline-flex;gap:6px;">
                <select name="log_module" onchange="this.form.submit()" class="bp-select" style="padding:5px 8px;font-size:12px;">
                    <option value="">All Modules</option>
                    @foreach($logModules as $mod)
                        <option value="{{ $mod }}" @selected(request('log_module') === $mod)>{{ ucfirst($mod) }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('admin.logs.export') }}" class="bp-btn bp-btn-sm bp-btn-soft">Export CSV</a>
        </div>
    </div>
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>User</th><th>Module</th><th>Action</th><th>Description</th><th>Time</th></tr></thead>
            <tbody>
            @foreach($activityLogs as $log)
                <tr>
                    <td style="font-weight:600;">{{ $log->user?->name ?? 'System' }}</td>
                    <td><span class="bp-badge bp-badge-slate">{{ $log->module }}</span></td>
                    <td><code>{{ $log->action }}</code></td>
                    <td>{{ $log->description }}</td>
                    <td style="font-size:12px;color:var(--bp-text-muted);">{{ $log->created_at?->diffForHumans() }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- New User Modal -->
<div id="bpNewUserModal" class="bp-modal-backdrop">
    <div class="bp-modal">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Create Team User</h2>
            <button type="button" data-modal-close style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" action="{{ route('admin.users.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Full Name *</label>
                    <input type="text" name="name" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Email *</label>
                    <input type="email" name="email" class="bp-input" required>
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Role *</label>
                    <select name="role" class="bp-select">
                        @if(($availableRoles ?? collect())->isNotEmpty())
                            @foreach($availableRoles as $r)
                                <option value="{{ $r->slug }}">{{ $r->name }}</option>
                            @endforeach
                        @else
                            @foreach(\App\Models\User::ROLES as $r)
                                <option value="{{ $r }}">{{ ucfirst($r) }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Status *</label>
                    <select name="status" class="bp-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Phone (WhatsApp)</label>
                    <input type="text" name="phone" placeholder="10-digit mobile" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">Job Title</label>
                    <input type="text" name="job_title" class="bp-input">
                </div>
            </div>
            <div class="bp-field">
                <label class="bp-label">Initial Password *</label>
                <input type="password" name="password" class="bp-input" required>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
                <button type="button" data-modal-close class="bp-btn bp-btn-outline">Cancel</button>
                <button type="submit" class="bp-btn bp-btn-primary">Create Account</button>
            </div>
        </form>
    </div>
</div>
@endsection
