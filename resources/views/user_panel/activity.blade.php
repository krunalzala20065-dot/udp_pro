@extends('layouts.user')
@section('title', 'Activity & History Center')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Complete Activity &amp; Security History</h1>
        <p class="bp-page-sub">Track logins, security events, profile updates, orders, payments, tickets, inquiries &amp; feedback</p>
    </div>
    <a href="{{ route('user.activity.export') }}" class="bp-btn bp-btn-outline">Export Activity CSV</a>
</div>

<div class="bp-card" style="margin-bottom:18px;">
    <form method="GET" action="{{ route('user.activity') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ $q }}" placeholder="Search actions, IP addresses, descriptions..." class="bp-input" style="max-width:280px;">
        <input type="date" name="start_date" value="{{ $start }}" class="bp-input" style="max-width:160px;">
        <input type="date" name="end_date" value="{{ $end }}" class="bp-input" style="max-width:160px;">
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
        <a href="{{ route('user.activity') }}" class="bp-btn bp-btn-outline">Reset</a>
    </form>
</div>

<div class="bp-grid bp-grid-2">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Login &amp; Security History</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Event</th><th>Device</th><th>IP Address</th><th>Time</th></tr></thead>
                <tbody>
                @forelse($loginHistory as $lh)
                    <tr>
                        <td>
                            <span class="bp-badge {{ $lh->succeeded ? 'bp-badge-emerald' : 'bp-badge-rose' }}">
                                {{ strtoupper(str_replace('_', ' ', $lh->event)) }}
                            </span>
                        </td>
                        <td style="font-size:12.5px;">{{ $lh->device_label }}</td>
                        <td style="font-size:12.5px;color:var(--bp-text-muted);">{{ $lh->ip_address ?: '—' }}</td>
                        <td style="font-size:12px;color:var(--bp-text-muted);">{{ $lh->created_at?->format('M d, Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No login history recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Account &amp; Commerce Timeline</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Module</th><th>Activity</th><th>Date</th></tr></thead>
                <tbody>
                @forelse($activityLogs as $log)
                    <tr>
                        <td><span class="bp-badge bp-badge-slate">{{ ucfirst($log->module) }}</span></td>
                        <td style="font-size:13px;">{{ $log->description }}</td>
                        <td style="font-size:12px;color:var(--bp-text-muted);">{{ $log->created_at?->format('M d, Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No activity logs match your filter.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $activityLogs->links() }}
    </div>
</div>
@endsection
