@extends('layouts.app')
@section('title', 'Ticket ' . $ticket->ticket_number)

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">{{ $ticket->ticket_number }} — {{ $ticket->subject }}</h1>
        <p class="bp-page-sub">
            From: <strong>{{ $ticket->customer_name }}</strong> ({{ $ticket->customer_email }}) ·
            Category: {{ ucfirst($ticket->category) }} ·
            Created {{ $ticket->created_at?->format('M d, Y H:i') }}
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        @if(auth()->user()->hasRole('admin', 'manager'))
            <form method="POST" action="{{ route('admin.tickets.escalate', $ticket) }}">@csrf
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-danger">Escalate Urgent</button>
            </form>
        @endif
        <a href="{{ route(auth()->user()->hasRole('admin','manager') ? 'admin.tickets' : 'staff.tickets') }}" class="bp-btn bp-btn-sm bp-btn-outline">← All Tickets</a>
    </div>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Ticket Thread &amp; Internal Staff Notes</h2>
            <span class="bp-badge {{ in_array($ticket->status, ['resolved','closed']) ? 'bp-badge-emerald' : 'bp-badge-amber' }}">{{ strtoupper(str_replace('_', ' ', $ticket->status)) }}</span>
        </div>
        <div class="bp-card-body">
            <div class="bp-timeline" style="margin-bottom:18px;">
                <div class="bp-timeline-item" style="border-left:4px solid var(--bp-sky);">
                    <div style="flex:1;">
                        <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--bp-text-muted);margin-bottom:4px;">
                            <strong>{{ $ticket->customer_name }} (Customer)</strong>
                            <span>{{ $ticket->created_at?->format('M d, Y H:i') }}</span>
                        </div>
                        <div style="white-space:pre-wrap;">{{ $ticket->message }}</div>
                        @if($ticket->attachment_path)
                            <div style="margin-top:8px;"><a href="{{ asset($ticket->attachment_path) }}" target="_blank" class="bp-btn bp-btn-sm bp-btn-outline">📎 Attachment</a></div>
                        @endif
                    </div>
                </div>

                @foreach($ticket->replies as $rep)
                    <div class="bp-timeline-item" style="border-left:4px solid {{ $rep->is_internal_note ? 'var(--bp-amber)' : ($rep->sender_role === 'user' ? 'var(--bp-sky)' : 'var(--bp-primary)') }};{{ $rep->is_internal_note ? 'background:var(--bp-amber-soft);' : '' }}">
                        <div style="flex:1;">
                            <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
                                <strong>{{ $rep->user?->name ?? ucfirst($rep->sender_role) }} {{ $rep->is_internal_note ? '(Internal Staff Note — Hidden from User)' : '' }}</strong>
                                <span style="color:var(--bp-text-muted);">{{ $rep->created_at?->format('M d, Y H:i') }}</span>
                            </div>
                            <div style="white-space:pre-wrap;">{{ $rep->message }}</div>
                            @if($rep->attachment_path)
                                <div style="margin-top:8px;"><a href="{{ asset($rep->attachment_path) }}" target="_blank" class="bp-btn bp-btn-sm bp-btn-outline">📎 Attachment</a></div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route(auth()->user()->hasRole('admin','manager') ? 'admin.tickets.reply' : 'staff.tickets.reply', $ticket) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:12px;padding-top:16px;border-top:1px solid var(--bp-border);">
                @csrf @method('PATCH')
                <div class="bp-form-grid">
                    <div class="bp-field">
                        <label class="bp-label">Status</label>
                        <select name="status" class="bp-select">
                            @foreach(\App\Models\SupportTicket::STATUSES as $st)
                                <option value="{{ $st }}" @selected($ticket->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="bp-field">
                        <label class="bp-label">Priority</label>
                        <select name="priority" class="bp-select">
                            @foreach(\App\Models\SupportTicket::PRIORITIES as $pr)
                                <option value="{{ $pr }}" @selected($ticket->priority === $pr)>{{ ucfirst($pr) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Assign to Team Member</label>
                    <select name="assigned_to" class="bp-select">
                        <option value="">Unassigned</option>
                        @foreach($staffMembers as $sm)
                            <option value="{{ $sm->id }}" @selected((int)$ticket->assigned_to === (int)$sm->id)>{{ $sm->name }} ({{ ucfirst($sm->role) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Reply / Staff Note</label>
                    <textarea name="admin_reply" rows="3" class="bp-textarea" placeholder="Write customer reply or internal staff note..."></textarea>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                    <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;cursor:pointer;">
                        <input type="checkbox" name="is_internal_note" value="1"> Save as Internal Staff Note (hidden from user)
                    </label>
                    <input type="file" name="attachment" style="max-width:220px;font-size:12px;">
                    <button type="submit" class="bp-btn bp-btn-primary">Save Update / Send Reply</button>
                </div>
            </form>
        </div>
    </div>

    <div class="bp-card" style="height:fit-content;">
        <div class="bp-card-head"><h2 class="bp-card-title">SLA &amp; CSAT Metrics</h2></div>
        <div class="bp-card-body" style="font-size:13px;display:flex;flex-direction:column;gap:8px;">
            <div><strong>Assigned To:</strong> {{ $ticket->assignee?->name ?? 'Unassigned' }}</div>
            <div><strong>First Response:</strong> {{ $ticket->first_responded_at?->diffForHumans() ?? 'Awaiting response' }}</div>
            <div><strong>Resolved At:</strong> {{ $ticket->resolved_at?->format('M d, Y H:i') ?? '—' }}</div>
            <div><strong>Escalated:</strong> {{ $ticket->escalated_at ? 'Yes ('.$ticket->escalated_at->diffForHumans().')' : 'No' }}</div>
            <div><strong>Customer Rating:</strong> {{ $ticket->rating ? str_repeat('★', $ticket->rating).' ('.$ticket->rating.'/5)' : 'Not rated yet' }}</div>
            @if($ticket->rating_comment)
                <div style="font-style:italic;color:var(--bp-text-muted);">"{{ $ticket->rating_comment }}"</div>
            @endif
        </div>
    </div>
</div>
@endsection
