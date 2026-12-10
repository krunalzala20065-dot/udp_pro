@extends('layouts.app')
@section('title', 'Super Admin Panel')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Super Admin Platform Control</h1>
        <p class="bp-page-sub">Multi-business governance, role & permission matrix, AI API diagnostics & global audit logs</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button type="button" data-modal-open="bpSuperBizModal" class="bp-btn bp-btn-primary">+ Provision Business</button>
        <button type="button" data-modal-open="bpNewRoleModal" class="bp-btn bp-btn-outline">+ Create Custom Role</button>
    </div>
</div>

<!-- Platform KPIs -->
<div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Platform Businesses</div><div class="bp-kpi-val">{{ $globalStats['businesses'] }}</div><div class="bp-kpi-sub">{{ $globalStats['active_businesses'] }} active</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Total Platform Users</div><div class="bp-kpi-val">{{ $globalStats['total_users'] }}</div><div class="bp-kpi-sub">{{ $globalStats['super_admins'] }} Super Admin(s)</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Global CRM / SKUs</div><div class="bp-kpi-val">{{ $globalStats['total_customers'] }} / {{ $globalStats['total_products'] }}</div><div class="bp-kpi-sub">{{ $globalStats['total_invoices'] }} invoices</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">AI Provider Status</div><div class="bp-kpi-val" style="font-size:15px;">{{ strtoupper($aiStatus['provider']) }}</div><div class="bp-kpi-sub">{{ $aiStatus['external_ready'] ? 'External API active' : 'Local Engine active' }}</div></div></div>
</div>

<!-- Businesses Management -->
<div class="bp-card" style="margin-bottom:20px;">
    <div class="bp-card-head"><h2 class="bp-card-title">All Registered Businesses</h2></div>
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>Business</th><th>Owner</th><th>Currency / Tax</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
            @foreach($businesses as $biz)
                <tr>
                    <td>
                        <div style="font-weight:700;">{{ $biz->business_name }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $biz->industry ?: 'General' }} · Slug: <code>{{ $biz->slug }}</code></div>
                    </td>
                    <td>{{ $biz->owner?->name ?? 'System' }}</td>
                    <td>{{ $biz->currency }} ({{ $biz->currency_symbol }}) · {{ $biz->default_tax_rate }}%</td>
                    <td><span class="bp-badge {{ ($biz->status ?? 'active') === 'active' ? 'bp-badge-emerald' : 'bp-badge-rose' }}">{{ $biz->status ?? 'active' }}</span></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <form method="POST" action="{{ route('super-admin.businesses.switch', $biz) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-soft">Enter Workspace</button>
                        </form>
                        <form method="POST" action="{{ route('super-admin.businesses.toggle', $biz) }}" style="display:inline;">
                            @csrf @method('PATCH')
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">{{ ($biz->status ?? 'active') === 'active' ? 'Suspend' : 'Activate' }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Role & Permission Matrix -->
<div class="bp-card" style="margin-bottom:20px;">
    <div class="bp-card-head"><h2 class="bp-card-title">Role & Permission Management</h2></div>
    <div class="bp-card-body" style="display:flex;flex-direction:column;gap:18px;">
        @foreach($roles as $role)
            <form method="POST" action="{{ route('super-admin.roles.permissions', $role) }}" style="padding:14px;border:1px solid var(--bp-border);border-radius:12px;">
                @csrf @method('PUT')
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;gap:10px;flex-wrap:wrap;">
                    <div>
                        <strong style="font-size:15px;">{{ $role->name }}</strong>
                        <code>{{ $role->slug }}</code>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $role->description }}</div>
                    </div>
                    <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">Save Permissions</button>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px;">
                    @php $assignedIds = $role->permissions->pluck('id')->all(); @endphp
                    @foreach($permissions as $perm)
                        <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;cursor:pointer;">
                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" @checked(in_array($perm->id, $assignedIds, true))>
                            <span>{{ $perm->name }}</span>
                        </label>
                    @endforeach
                </div>
            </form>
        @endforeach
    </div>
</div>

<!-- Global Cross-Business Audit Logs -->
<div class="bp-card">
    <div class="bp-card-head"><h2 class="bp-card-title">Global Cross-Business Audit Trail</h2></div>
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>User</th><th>Business ID</th><th>Module</th><th>Action</th><th>Description</th><th>Time</th></tr></thead>
            <tbody>
            @foreach($globalLogs as $log)
                <tr>
                    <td style="font-weight:600;">{{ $log->user?->name ?? 'System' }}</td>
                    <td><code>#{{ $log->business_id ?? 'GLOBAL' }}</code></td>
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

<!-- Provision Business Modal -->
<div id="bpSuperBizModal" class="bp-modal-backdrop">
    <div class="bp-modal">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Provision New Business</h2>
            <button type="button" data-modal-close style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" action="{{ route('super-admin.businesses.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field"><label class="bp-label">Business Name *</label><input type="text" name="business_name" class="bp-input" required></div>
            <div class="bp-form-grid">
                <div class="bp-field"><label class="bp-label">Industry</label><input type="text" name="industry" class="bp-input"></div>
                <div class="bp-field"><label class="bp-label">Email</label><input type="email" name="email" class="bp-input"></div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field"><label class="bp-label">Currency *</label><input type="text" name="currency" value="INR" class="bp-input" required></div>
                <div class="bp-field"><label class="bp-label">Symbol *</label><input type="text" name="currency_symbol" value="₹" class="bp-input" required></div>
            </div>
            <div class="bp-field"><label class="bp-label">Default Tax (%) *</label><input type="number" step="0.01" name="default_tax_rate" value="18" class="bp-input" required></div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
                <button type="button" data-modal-close class="bp-btn bp-btn-outline">Cancel</button>
                <button type="submit" class="bp-btn bp-btn-primary">Create Business</button>
            </div>
        </form>
    </div>
</div>

<!-- New Custom Role Modal -->
<div id="bpNewRoleModal" class="bp-modal-backdrop">
    <div class="bp-modal">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Create Custom Role</h2>
            <button type="button" data-modal-close style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" action="{{ route('super-admin.roles.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field"><label class="bp-label">Role Name *</label><input type="text" name="name" placeholder="e.g. Inventory Supervisor" class="bp-input" required></div>
            <div class="bp-field"><label class="bp-label">Description</label><input type="text" name="description" class="bp-input"></div>
            <div style="max-height:200px;overflow-y:auto;border:1px solid var(--bp-border);border-radius:8px;padding:10px;display:flex;flex-direction:column;gap:6px;">
                @foreach($permissions as $perm)
                    <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;">
                        <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"> {{ $perm->name }}
                    </label>
                @endforeach
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
                <button type="button" data-modal-close class="bp-btn bp-btn-outline">Cancel</button>
                <button type="submit" class="bp-btn bp-btn-primary">Create Role</button>
            </div>
        </form>
    </div>
</div>
@endsection
