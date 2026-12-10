@extends('layouts.user')
@section('title', 'Feedback & Reviews')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Feedback, Feature Ideas &amp; Service Reviews</h1>
        <p class="bp-page-sub">Share your experience, report website issues, or suggest new features directly to our product team</p>
    </div>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">My Submitted Feedback</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Feedback</th><th>Rating</th><th>Status</th><th>Team Response</th></tr></thead>
                <tbody>
                @forelse($feedbacks as $fb)
                    <tr>
                        <td>
                            <div style="font-weight:700;">{{ $fb->subject }}</div>
                            <div style="font-size:11.5px;color:var(--bp-text-muted);">{{ ucfirst($fb->category) }}{{ $fb->service_name ? ' · '.$fb->service_name : '' }} · {{ $fb->created_at?->format('M d, Y') }}</div>
                            <div style="font-size:12.5px;margin-top:4px;">{{ $fb->message }}</div>
                        </td>
                        <td class="bp-star" style="white-space:nowrap;">{{ str_repeat('★', $fb->rating) }}{{ str_repeat('☆', 5 - $fb->rating) }}</td>
                        <td><span class="bp-badge {{ in_array($fb->status, ['approved','implemented']) ? 'bp-badge-emerald' : 'bp-badge-indigo' }}">{{ ucwords(str_replace('_', ' ', $fb->status)) }}</span></td>
                        <td style="font-size:12.5px;">{{ $fb->admin_response ?: 'Under review' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="bp-empty"><div class="bp-empty-icon">⭐</div><div>No feedback submitted yet. We value your input!</div></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $feedbacks->links() }}
    </div>

    <div class="bp-card" style="height:fit-content;">
        <div class="bp-card-head"><h2 class="bp-card-title">Share Feedback</h2></div>
        <form method="POST" action="{{ route('user.feedback.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field">
                <label class="bp-label">Feedback Type *</label>
                <select name="category" class="bp-select">
                    <option value="website">Website Experience</option>
                    <option value="feature">Feature Suggestion</option>
                    <option value="service">Service Review</option>
                    <option value="improvement">Improvement Idea</option>
                    <option value="bug">Report a Problem</option>
                </select>
            </div>
            <div class="bp-field">
                <label class="bp-label">Overall Rating *</label>
                <select name="rating" class="bp-select">
                    <option value="5">★★★★★ — Excellent (5/5)</option>
                    <option value="4">★★★★☆ — Great (4/5)</option>
                    <option value="3">★★★☆☆ — Good (3/5)</option>
                    <option value="2">★★☆☆☆ — Fair (2/5)</option>
                    <option value="1">★☆☆☆☆ — Poor (1/5)</option>
                </select>
            </div>
            <div class="bp-field">
                <label class="bp-label">Service / Feature Name (Optional)</label>
                <input type="text" name="service_name" placeholder="e.g. UPI Billing, Shop Checkout..." class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Title *</label>
                <input type="text" name="subject" placeholder="Short summary..." class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Details *</label>
                <textarea name="message" rows="4" class="bp-textarea" placeholder="Tell us what works well or what we should improve..." required></textarea>
            </div>
            <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;">Submit Feedback</button>
        </form>
    </div>
</div>
@endsection
