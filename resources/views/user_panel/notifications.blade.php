@extends('layouts.user')
@section('title', 'My Notifications')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Notifications Center</h1>
        <p class="bp-page-sub">{{ $unreadCount }} unread update(s) across tickets, payments, inquiries &amp; announcements</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('user.notifications', ['filter' => 'unread']) }}" class="bp-btn bp-btn-outline">Unread Only</a>
        <a href="{{ route('user.notifications') }}" class="bp-btn bp-btn-outline">All</a>
        <form method="POST" action="{{ route('user.notifications.read-all') }}">
            @csrf
            <button type="submit" class="bp-btn bp-btn-primary">Mark All Read</button>
        </form>
    </div>
</div>

<div class="bp-card">
    <div class="bp-card-body">
        <div class="bp-timeline">
            @forelse($notifications as $n)
                <div class="bp-timeline-item" style="{{ ! $n->is_read ? 'border-left:4px solid var(--bp-primary);background:var(--bp-primary-soft);' : '' }}">
                    <div style="flex:1;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                            <div style="font-weight:700;">{{ $n->title }}</div>
                            <span class="bp-badge bp-badge-slate">{{ str_replace('_', ' ', $n->type) }}</span>
                        </div>
                        <div style="font-size:13px;color:var(--bp-text-muted);margin-top:4px;">{{ $n->message }}</div>
                        <div style="font-size:11.5px;color:var(--bp-text-muted);margin-top:6px;">{{ $n->created_at?->diffForHumans() }}</div>
                    </div>
                    <div style="display:flex;gap:6px;align-items:center;">
                        @if($n->action_url)
                            <a href="{{ $n->action_url }}" class="bp-btn bp-btn-sm bp-btn-outline">Open</a>
                        @endif
                        @if(! $n->is_read)
                            <form method="POST" action="{{ route('user.notifications.read', $n) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-soft">Mark Read</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bp-empty"><div class="bp-empty-icon">🔔</div><div>You're all caught up!</div></div>
            @endforelse
        </div>
        {{ $notifications->links() }}
    </div>
</div>
@endsection
