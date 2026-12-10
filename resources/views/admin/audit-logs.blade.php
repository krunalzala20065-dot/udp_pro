@extends('layouts.app')
@section('title', 'System Security & Audit Logs')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">System Activity, Security &amp; Login Audit Logs</h1>
        <p class="bp-page-sub">Inspect admin, staff, and customer actions, failed login attempts, financial edits &amp; permissions</p>
    </div>
    <a href="{{ route('admin.logs.export') }}" class="bp-btn bp-btn-primary">Export Full Audit CSV</a>
</div>

<div class="bp-card" style="margin-bottom:20px;">
    <form method="GET" action="{{ route('admin.audit-logs') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search description or action..." class="bp-input" style="max-width:210px;">
        <select name="module" class="bp-select" style="max-width:140px;">
            <option value="">All Modules</option>
            @foreach($modules as $m)
                <option value="{{ $m }}" @selected(request('module') === $m)>{{ ucfirst($m) }}</option>
            @endforeach
        </select>
        <select name="user_id" class="bp-select" style="max-width:165px;">
            <option value="">All Users</option>
            @foreach($users as $u)
                <option value="{{ $u->id }}" @selected((int)request('user_id') === (int)$u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
        <input type="date" name="start_date" value="{{ request('start_date') }}" class="bp-input" style="max-width:145px;">
        <input type="date" name="end_date" value="{{ request('end_date') }}" class="bp-input" style="max-width:145px;">
        <label style="font-size:12.5px;display:inline-flex;align-items:center;gap:5px;"><input type="checkbox" name="failed_only" value="1" @checked(request()->boolean('failed_only'))> Failed Logins Only</label>
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>User</th><th>Module</th><th>Action</th><th>Description</th><th>IP</th><th>Timestamp</th></tr></thead>
            <tbody>
            @foreach($logs as $log)
                <tr>
                    <td style="font-weight:600;">{{ $log->user?->name ?? 'System' }}</td>
                    <td><span class="bp-badge bp-badge-slate">{{ $log->module }}</span></td>
                    <td><code>{{ $log->action }}</code></td>
                    <td style="font-size:13px;">{{ $log->description }}</td>
                    <td style="font-size:12px;color:var(--bp-text-muted);">{{ $log->ip_address ?: '—' }}</td>
                    <td style="font-size:12px;color:var(--bp-text-muted);">{{ $log->created_at?->format('M d, Y H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>

<div class="bp-card">
    <div class="bp-card-head"><h2 class="bp-card-title">Recent Authentication &amp; Failed Login Attempts</h2></div>
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>Email</th><th>Role</th><th>Event</th><th>Device</th><th>IP Address</th><th>Time</th></tr></thead>
            <tbody>
            @forelse($loginEvents as $le)
                <tr>
                    <td style="font-weight:600;">{{ $le->email }}</td>
                    <td>{{ strtoupper($le->role ?: '—') }}</td>
                    <td><span class="bp-badge {{ $le->succeeded ? 'bp-badge-emerald' : 'bp-badge-rose' }}">{{ strtoupper($le->event) }}</span></td>
                    <td style="font-size:12.5px;">{{ $le->device_label }}</td>
                    <td style="font-size:12.5px;color:var(--bp-text-muted);">{{ $le->ip_address ?: '—' }}</td>
                    <td style="font-size:12px;color:var(--bp-text-muted);">{{ $le->created_at?->format('M d, Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:20px;color:var(--bp-text-muted);">No login events recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
