@extends('layouts.user')
@section('title', 'Ticket ' . $ticket->ticket_number)

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">{{ $ticket->ticket_number }} — {{ $ticket->subject }}</h1>
        <p class="bp-page-sub">
            Category: <strong>{{ ucfirst($ticket->category) }}</strong> ·
            Priority: <strong>{{ strtoupper($ticket->priority) }}</strong> ·
            Opened {{ $ticket->created_at?->format('M d, Y H:i') }}
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <form method="POST" action="{{ route('user.tickets.toggle-status', $ticket) }}">
            @csrf @method('PATCH')
            @if($ticket->status === 'closed')
                <input type="hidden" name="action" value="reopen">
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">Reopen Ticket</button>
            @else
                <input type="hidden" name="action" value="close">
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">Close Ticket</button>
            @endif
        </form>
        <a href="{{ route('user.tickets') }}" class="bp-btn bp-btn-sm bp-btn-soft">← All Tickets</a>
    </div>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Conversation History</h2>
            <span class="bp-badge {{ in_array($ticket->status, ['resolved','closed']) ? 'bp-badge-emerald' : 'bp-badge-amber' }}">{{ strtoupper(str_replace('_', ' ', $ticket->status)) }}</span>
        </div>
        <div class="bp-card-body">
            <div class="bp-timeline" style="margin-bottom:20px;">
                <div class="bp-timeline-item" style="border-left:4px solid var(--bp-primary);">
                    <div style="flex:1;">
                        <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--bp-text-muted);margin-bottom:4px;">
                            <strong>{{ $ticket->customer_name }} (You)</strong>
                            <span>{{ $ticket->created_at?->format('M d, Y H:i') }}</span>
                        </div>
                        <div style="white-space:pre-wrap;">{{ $ticket->message }}</div>
                        @if($ticket->attachment_path)
                            <div style="margin-top:8px;">
                                <a href="{{ asset($ticket->attachment_path) }}" target="_blank" class="bp-btn bp-btn-sm bp-btn-outline">📎 View Attachment</a>
                            </div>
                        @endif
                    </div>
                </div>

                @if($ticket->admin_reply && $replies->isEmpty())
                    <div class="bp-timeline-item" style="border-left:4px solid var(--bp-teal);background:var(--bp-emerald-soft);">
                        <div style="flex:1;">
                            <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--bp-emerald);margin-bottom:4px;">
                                <strong>Support Team</strong>
                                <span>{{ $ticket->replied_at?->format('M d, Y H:i') }}</span>
                            </div>
                            <div style="white-space:pre-wrap;">{{ $ticket->admin_reply }}</div>
                        </div>
                    </div>
                @endif

                @foreach($replies as $rep)
                    @php $isTeam = $rep->sender_role !== 'user'; @endphp
                    <div class="bp-timeline-item" style="border-left:4px solid {{ $isTeam ? 'var(--bp-teal)' : 'var(--bp-primary)' }};{{ $isTeam ? 'background:var(--bp-emerald-soft);' : '' }}">
                        <div style="flex:1;">
                            <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--bp-text-muted);margin-bottom:4px;">
                                <strong>{{ $isTeam ? ($rep->user?->name ?? 'Support Team') . ' (Staff)' : ($rep->user?->name ?? 'You') }}</strong>
                                <span>{{ $rep->created_at?->format('M d, Y H:i') }}</span>
                            </div>
                            <div style="white-space:pre-wrap;">{{ $rep->message }}</div>
                            @if($rep->attachment_path)
                                <div style="margin-top:8px;">
                                    <a href="{{ asset($rep->attachment_path) }}" target="_blank" class="bp-btn bp-btn-sm bp-btn-outline">📎 Attachment</a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if($ticket->status !== 'closed')
                <form method="POST" action="{{ route('user.tickets.reply', $ticket) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:12px;padding-top:16px;border-top:1px solid var(--bp-border);">
                    @csrf
                    <div class="bp-field">
                        <label class="bp-label">Write a Reply *</label>
                        <textarea name="message" rows="3" class="bp-textarea" placeholder="Add more details or respond to support..." required></textarea>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Attachment (Optional · JPG, PNG, PDF, TXT)</label>
                        <input type="file" name="attachment" class="bp-input">
                    </div>
                    <div style="display:flex;justify-content:flex-end;">
                        <button type="submit" class="bp-btn bp-btn-primary">Send Reply</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:18px;">
        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Ticket SLA &amp; Details</h2></div>
            <div class="bp-card-body" style="font-size:13px;display:flex;flex-direction:column;gap:8px;">
                <div><strong>Status:</strong> {{ ucwords(str_replace('_', ' ', $ticket->status)) }}</div>
                <div><strong>Category:</strong> {{ ucfirst($ticket->category) }}</div>
                <div><strong>Priority:</strong> {{ ucfirst($ticket->priority) }}</div>
                @if($ticket->first_responded_at)
                    <div><strong>First Response:</strong> {{ $ticket->first_responded_at->diffForHumans() }}</div>
                @endif
                @if($ticket->resolved_at)
                    <div><strong>Resolved:</strong> {{ $ticket->resolved_at->format('M d, Y H:i') }}</div>
                @endif
            </div>
        </div>

        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Rate Support Experience</h2></div>
            <div class="bp-card-body">
                @if($ticket->rating)
                    <div style="font-size:18px;" class="bp-star">{{ str_repeat('★', $ticket->rating) }}{{ str_repeat('☆', 5 - $ticket->rating) }}</div>
                    <p style="font-size:13px;color:var(--bp-text-muted);margin:6px 0 0;">{{ $ticket->rating_comment ?: 'Thank you for your feedback!' }}</p>
                @else
                    <form method="POST" action="{{ route('user.tickets.rate', $ticket) }}" style="display:flex;flex-direction:column;gap:10px;">
                        @csrf
                        <div class="bp-field">
                            <label class="bp-label">Rating (1–5 Stars)</label>
                            <select name="rating" class="bp-select">
                                <option value="5">★★★★★ — Excellent (5/5)</option>
                                <option value="4">★★★★☆ — Good (4/5)</option>
                                <option value="3">★★★☆☆ — Average (3/5)</option>
                                <option value="2">★★☆☆☆ — Needs Improvement (2/5)</option>
                                <option value="1">★☆☆☆☆ — Poor (1/5)</option>
                            </select>
                        </div>
                        <div class="bp-field">
                            <label class="bp-label">Comment (Optional)</label>
                            <input type="text" name="rating_comment" placeholder="How did our team help?" class="bp-input">
                        </div>
                        <button type="submit" class="bp-btn bp-btn-emerald">Submit Rating</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
