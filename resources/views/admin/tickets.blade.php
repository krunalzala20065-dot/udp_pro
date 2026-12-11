@extends('layouts.app')
@section('title', 'Customer Support Desk')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Customer Support & Ticket Desk</h1>
        <p class="bp-page-sub">Review, prioritize, and reply to support tickets submitted from the User Storefront Portal</p>
    </div>
    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.index') }}" class="bp-btn bp-btn-outline">← Admin Console</a>
    @endif
</div>

@include('partials.admin-subnav')

<div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Open Tickets</div><div class="bp-kpi-val" style="color:var(--bp-primary);">{{ $stats['open'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">In Progress / Waiting</div><div class="bp-kpi-val" style="color:var(--bp-amber);">{{ $stats['in_progress'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Resolved</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $stats['resolved'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Urgent / CSAT</div><div class="bp-kpi-val" style="color:var(--bp-rose);">{{ $stats['urgent'] }} <span style="font-size:14px;color:var(--bp-amber);">· {{ $stats['avg_rating'] ?? 0 }}★</span></div></div></div>
</div>

<div class="bp-card">
    <form method="GET" action="{{ route(auth()->user()->hasRole('admin','manager') ? 'admin.tickets' : 'staff.tickets') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search ticket #, subject, customer..." class="bp-input" style="max-width:250px;">
        <select name="status" class="bp-select" style="max-width:150px;">
            <option value="">All Statuses</option>
            @foreach(\App\Models\SupportTicket::STATUSES as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
            @endforeach
        </select>
        <select name="priority" class="bp-select" style="max-width:140px;">
            <option value="">All Priorities</option>
            @foreach(\App\Models\SupportTicket::PRIORITIES as $pr)
                <option value="{{ $pr }}" @selected(request('priority') === $pr)>{{ ucfirst($pr) }}</option>
            @endforeach
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th>Ticket</th>
                <th>Customer</th>
                <th>Category / Priority</th>
                <th>Status</th>
                <th>Reply & Update</th>
            </tr>
            </thead>
            <tbody>
            @forelse($tickets as $t)
                <tr>
                    <td>
                        <div style="font-weight:700;"><a href="{{ route(auth()->user()->hasRole('admin','manager') ? 'admin.tickets.show' : 'staff.tickets.show', $t) }}">{{ $t->ticket_number }}</a></div>
                        <div style="font-weight:600;margin-top:2px;">{{ $t->subject }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);max-width:300px;">{{ \Illuminate\Support\Str::limit($t->message, 90) }}</div>
                        <div style="font-size:11px;color:var(--bp-text-muted);margin-top:3px;">{{ $t->created_at?->diffForHumans() }}{{ $t->assignee ? ' · Assigned: '.$t->assignee->name : '' }}</div>
                        <a href="{{ route(auth()->user()->hasRole('admin','manager') ? 'admin.tickets.show' : 'staff.tickets.show', $t) }}" class="bp-btn bp-btn-sm bp-btn-soft" style="margin-top:6px;">Open Full Thread</a>
                    </td>
                    <td>
                        <div style="font-weight:600;">{{ $t->customer_name }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $t->customer_email }}</div>
                    </td>
                    <td>
                        <span class="bp-badge bp-badge-slate">{{ strtoupper($t->category) }}</span>
                        <span class="bp-badge {{ $t->priority === 'urgent' || $t->priority === 'high' ? 'bp-badge-rose' : 'bp-badge-amber' }}">{{ strtoupper($t->priority) }}</span>
                    </td>
                    <td>
                        <span class="bp-badge {{ $t->status === 'resolved' || $t->status === 'closed' ? 'bp-badge-emerald' : 'bp-badge-indigo' }}">{{ strtoupper($t->status) }}</span>
                    </td>
                    <td style="min-width:290px;">
                        <form method="POST" action="{{ route(auth()->user()->hasRole('admin','manager') ? 'admin.tickets.reply' : 'staff.tickets.reply', $t) }}" style="display:flex;flex-direction:column;gap:6px;">
                            @csrf @method('PATCH')
                            <div style="display:flex;gap:6px;">
                                <select name="status" class="bp-select" style="padding:4px 8px;font-size:12px;">
                                    @foreach(\App\Models\SupportTicket::STATUSES as $st)
                                        <option value="{{ $st }}" @selected($t->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                    @endforeach
                                </select>
                                <select name="priority" class="bp-select" style="padding:4px 8px;font-size:12px;">
                                    @foreach(\App\Models\SupportTicket::PRIORITIES as $pr)
                                        <option value="{{ $pr }}" @selected($t->priority === $pr)>{{ ucfirst($pr) }}</option>
                                    @endforeach
                                </select>
                                <select name="assigned_to" class="bp-select" style="padding:4px 8px;font-size:12px;">
                                    <option value="">Assign...</option>
                                    @foreach(($staffMembers ?? collect()) as $sm)
                                        <option value="{{ $sm->id }}" @selected((int)$t->assigned_to === (int)$sm->id)>{{ $sm->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <textarea name="admin_reply" rows="2" placeholder="Write official reply to customer..." class="bp-textarea" style="font-size:12px;padding:6px 8px;">{{ $t->admin_reply }}</textarea>
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">Save Reply & Status</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No support tickets yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $tickets->links() }}
</div>
@endsection
