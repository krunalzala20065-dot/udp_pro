@extends('layouts.user')
@section('title', "What's New")

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">What's New &amp; Release Notes</h1>
        <p class="bp-page-sub">Platform version {{ $profile->app_version ?? '2.0.0' }} — latest features, fixes &amp; important notices</p>
    </div>
    <span class="bp-badge bp-badge-emerald">Current Version: v{{ $profile->app_version ?? '2.0.0' }}</span>
</div>

@if($announcements->isNotEmpty())
    <div style="display:grid;gap:10px;margin-bottom:22px;">
        @foreach($announcements as $ann)
            <div class="bp-card" style="border-left:4px solid var(--bp-primary);">
                <div class="bp-card-body" style="padding:14px 18px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <strong>📢 {{ $ann->title }}</strong>
                        <span class="bp-badge bp-badge-indigo">{{ strtoupper($ann->type) }}</span>
                    </div>
                    <p style="margin:6px 0 0;color:var(--bp-text-muted);font-size:13.5px;">{{ $ann->message }}</p>
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="bp-timeline">
    @forelse($releases as $rel)
        <div class="bp-card">
            <div class="bp-card-head">
                <div>
                    <span class="bp-badge bp-badge-emerald" style="margin-right:8px;">{{ $rel->version ?: 'UPDATE' }}</span>
                    <strong style="font-size:15px;">{{ $rel->title }}</strong>
                </div>
                <span style="font-size:12px;color:var(--bp-text-muted);">{{ $rel->published_at?->format('M d, Y') ?? $rel->created_at?->format('M d, Y') }}</span>
            </div>
            <div class="bp-card-body">
                @if($rel->summary)<p style="font-weight:600;margin-top:0;">{{ $rel->summary }}</p>@endif
                <div style="white-space:pre-wrap;color:var(--bp-text-muted);font-size:13.5px;">{{ $rel->body }}</div>
            </div>
        </div>
    @empty
        <div class="bp-card">
            <div class="bp-card-body">
                <span class="bp-badge bp-badge-emerald">v2.0.0 · Latest Release</span>
                <h2 style="margin:8px 0 6px;font-size:18px;">BizPilot 2.0 Premium Upgrade</h2>
                <p style="color:var(--bp-text-muted);margin:0;">Includes Indian GST &amp; HSN/SAC billing, instant UPI QR Payment Links, multi-turn Support Ticket Center, Inquiry &amp; Feedback workflows, Session Security &amp; Login History, and the Emerald Green &amp; White SaaS interface.</p>
            </div>
        </div>
    @endforelse
</div>
@endsection
