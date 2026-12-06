@extends('layouts.user')
@section('title', 'My Support Tickets')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Customer Support & Inquiries</h1>
        <p class="bp-page-sub">Submit questions, billing requests, or order support tickets and read live Admin replies</p>
    </div>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">My Ticket History</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Ticket</th><th>Category & Priority</th><th>Status</th><th>Admin Reply</th></tr></thead>
                <tbody>
                @forelse($tickets as $t)
                    <tr>
                        <td>
                            <div style="font-weight:700;">{{ $t->ticket_number }}</div>
                            <div style="font-weight:600;">{{ $t->subject }}</div>
                            <div style="font-size:12px;color:var(--bp-text-muted);">{{ $t->message }}</div>
                        </td>
                        <td>
                            <span class="bp-badge bp-badge-slate">{{ strtoupper($t->category) }}</span>
                            <span class="bp-badge bp-badge-amber">{{ strtoupper($t->priority) }}</span>
                        </td>
                        <td><span class="bp-badge {{ $t->status === 'resolved' || $t->status === 'closed' ? 'bp-badge-emerald' : 'bp-badge-indigo' }}">{{ strtoupper($t->status) }}</span></td>
                        <td style="font-size:13px;">
                            @if($t->admin_reply)
                                <div style="padding:8px 10px;background:var(--bp-emerald-soft);border-radius:8px;color:#065f46;">
                                    {{ $t->admin_reply }}
                                    <div style="font-size:11px;margin-top:4px;opacity:0.8;">{{ $t->replied_at?->diffForHumans() }}</div>
                                </div>
                            @else
                                <span style="color:var(--bp-text-muted);">Awaiting support response...</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No support tickets yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $tickets->links() }}
    </div>

    <div class="bp-card" style="height:fit-content;">
        <div class="bp-card-head"><h2 class="bp-card-title">New Support Request</h2></div>
        <form method="POST" action="{{ route('user.tickets.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field">
                <label class="bp-label">Subject *</label>
                <input type="text" name="subject" placeholder="Briefly describe your issue..." class="bp-input" required>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Category *</label>
                    <select name="category" class="bp-select">
                        <option value="order">Order Inquiry</option>
                        <option value="billing">Billing / Invoice</option>
                        <option value="product">Product Question</option>
                        <option value="refund">Refund / Return</option>
                        <option value="general">General Support</option>
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Priority *</label>
                    <select name="priority" class="bp-select">
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
            </div>
            <div class="bp-field">
                <label class="bp-label">Message *</label>
                <textarea name="message" rows="4" class="bp-textarea" placeholder="Provide invoice or order details..." required></textarea>
            </div>
            <button type="submit" class="bp-btn bp-btn-emerald" style="width:100%;">Submit Ticket</button>
        </form>
    </div>
</div>
@endsection
