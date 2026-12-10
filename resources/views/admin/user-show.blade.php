@extends('layouts.app')
@section('title', 'User Profile · ' . $user->name)

@section('content')
<div class="bp-page-head">
    <div style="display:flex;align-items:center;gap:14px;">
        <x-user-avatar :user="$user" :size="52" :font-size="18" />
        <div>
            <h1 class="bp-page-title">{{ $user->name }}</h1>
            <p class="bp-page-sub">{{ $user->email }} · Role: <strong>{{ strtoupper($user->role) }}</strong> · Status: <strong>{{ strtoupper($user->status) }}</strong></p>
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <form method="POST" action="{{ route('admin.users.verify', $user) }}">@csrf @method('PATCH')
            <button type="submit" class="bp-btn bp-btn-outline">{{ $user->is_verified ? 'Unverify Account' : 'Verify Account' }}</button>
        </form>
        @if($user->id !== auth()->id())
            <form method="POST" action="{{ route('admin.users.suspend', $user) }}">@csrf @method('PATCH')
                <button type="submit" class="bp-btn {{ $user->suspended_at ? 'bp-btn-primary' : 'bp-btn-danger' }}">{{ $user->suspended_at ? 'Restore Account' : 'Suspend Account' }}</button>
            </form>
        @endif
        <a href="{{ route('admin.index') }}" class="bp-btn bp-btn-soft">← Back to Users</a>
    </div>
</div>

<div class="bp-grid bp-grid-2">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Recent Login &amp; Device History</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Event</th><th>Device</th><th>IP</th><th>When</th></tr></thead>
                <tbody>
                @forelse($loginHistory as $lh)
                    <tr>
                        <td><span class="bp-badge {{ $lh->succeeded ? 'bp-badge-emerald' : 'bp-badge-rose' }}">{{ strtoupper($lh->event) }}</span></td>
                        <td>{{ $lh->device_label }}</td>
                        <td>{{ $lh->ip_address ?: '—' }}</td>
                        <td style="font-size:12px;color:var(--bp-text-muted);">{{ $lh->created_at?->format('M d, Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No login records yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Account Audit Activity</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Module</th><th>Description</th><th>Time</th></tr></thead>
                <tbody>
                @forelse($activity as $act)
                    <tr>
                        <td><span class="bp-badge bp-badge-slate">{{ $act->module }}</span></td>
                        <td style="font-size:13px;">{{ $act->description }}</td>
                        <td style="font-size:12px;color:var(--bp-text-muted);">{{ $act->created_at?->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No user activity logged yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
