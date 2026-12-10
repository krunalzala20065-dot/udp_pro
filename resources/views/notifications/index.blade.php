@extends('layouts.app')
@section('title', 'Notifications Center')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Notifications Center</h1>
        <p class="bp-page-sub">Live operational alerts, automation triggers, payment reminders & AI notices ({{ $unreadCount }} unread)</p>
    </div>
    <div style="display:flex;gap:10px;">
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="bp-btn bp-btn-outline">Mark All as Read</button>
        </form>
    </div>
</div>

<div class="bp-card">
    <form method="GET" action="{{ route('notifications.index') }}" class="bp-filter-bar">
        <select name="filter" class="bp-select" style="max-width:160px;">
            <option value="">All Notifications</option>
            <option value="unread" @selected(request('filter') === 'unread')>Unread Only</option>
        </select>
        <select name="type" class="bp-select" style="max-width:180px;">
            <option value="">All Types</option>
            @foreach(['low_stock', 'overdue_invoice', 'payment_reminder', 'ai_action', 'portal_order', 'system'] as $t)
                <option value="{{ $t }}" @selected(request('type') === $t)>{{ ucwords(str_replace('_', ' ', $t)) }}</option>
            @endforeach
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
    </form>

    <div class="bp-card-body" style="padding:0;">
        @forelse($notifications as $n)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:14px;padding:14px 20px;border-bottom:1px solid var(--bp-border);background:{{ $n->is_read ? 'transparent' : 'var(--bp-primary-soft)' }};flex-wrap:wrap;">
                <div style="flex:1;min-width:220px;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span class="bp-badge {{ $n->is_read ? 'bp-badge-slate' : 'bp-badge-indigo' }}">{{ str_replace('_', ' ', $n->type) }}</span>
                        <strong style="font-size:14px;">{{ $n->title }}</strong>
                        @if(!$n->is_read)<span class="bp-badge bp-badge-rose">New</span>@endif
                    </div>
                    <div style="font-size:13px;color:var(--bp-text-muted);margin-top:4px;">{{ $n->message }}</div>
                    <div style="font-size:11.5px;color:var(--bp-text-muted);margin-top:4px;">{{ $n->created_at?->diffForHumans() }}</div>
                </div>
                <div style="display:flex;gap:8px;align-items:center;">
                    @if($n->action_url)
                        <a href="{{ $n->action_url }}" class="bp-btn bp-btn-sm bp-btn-soft">Open →</a>
                    @endif
                    @if(!$n->is_read)
                        <form method="POST" action="{{ route('notifications.read', $n) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">Mark Read</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('notifications.destroy', $n) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="color:var(--bp-rose);">×</button>
                    </form>
                </div>
            </div>
        @empty
            <div style="padding:36px;text-align:center;color:var(--bp-text-muted);">No notifications found.</div>
        @endforelse
    </div>
    {{ $notifications->links() }}
</div>
@endsection
