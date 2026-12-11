@extends('layouts.app')
@section('title', 'Announcements & Broadcasts')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Announcements & Broadcast Banners</h1>
        <p class="bp-page-sub">Publish live notices to the User Storefront Portal, Internal Team Workspace, or both</p>
    </div>
    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.index') }}" class="bp-btn bp-btn-outline">← Admin Console</a>
    @endif
</div>

@include('partials.admin-subnav')

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Published Broadcasts ({{ $announcements->count() }})</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead>
                <tr>
                    <th>Title & Message</th>
                    <th>Target</th>
                    <th>Style</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse($announcements as $ann)
                    <tr>
                        <td>
                            <div style="font-weight:700;">{{ $ann->title }}</div>
                            <div style="font-size:12.5px;color:var(--bp-text-muted);">{{ $ann->message }}</div>
                        </td>
                        <td><span class="bp-badge bp-badge-indigo">{{ strtoupper($ann->target) }}</span></td>
                        <td><span class="bp-badge bp-badge-slate">{{ strtoupper($ann->type) }}</span></td>
                        <td><span class="bp-badge {{ $ann->is_active ? 'bp-badge-emerald' : 'bp-badge-rose' }}">{{ $ann->is_active ? 'LIVE' : 'HIDDEN' }}</span></td>
                        <td style="text-align:right;">
                            <form method="POST" action="{{ route('admin.announcements.toggle', $ann) }}" style="display:inline;">
                                @csrf @method('PATCH')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-soft">{{ $ann->is_active ? 'Hide' : 'Show' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.announcements.destroy', $ann) }}" style="display:inline;" onsubmit="return confirm('Delete this announcement?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="color:var(--bp-rose);">×</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No announcements published yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card" style="height:fit-content;">
        <div class="bp-card-head"><h2 class="bp-card-title">New Announcement</h2></div>
        <form method="POST" action="{{ route('admin.announcements.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field">
                <label class="bp-label">Headline *</label>
                <input type="text" name="title" placeholder="e.g. Festive Offer / Maintenance Notice" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Message *</label>
                <textarea name="message" rows="3" placeholder="Use code WELCOME10 on checkout for 10% off..." class="bp-textarea" required></textarea>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Target Audience *</label>
                    <select name="target" class="bp-select">
                        <option value="both">Both (Portal & Workspace)</option>
                        <option value="portal">User Storefront Portal Only</option>
                        <option value="workspace">Team Workspace Only</option>
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Banner Style *</label>
                    <select name="type" class="bp-select">
                        <option value="info">Info (Indigo)</option>
                        <option value="success">Promo / Success (Green)</option>
                        <option value="warning">Alert / Warning (Amber)</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;">Publish Banner</button>
        </form>
    </div>
</div>
@endsection
