@extends('layouts.app')
@section('title', 'Inquiry Management')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Customer &amp; Business Inquiry Management</h1>
        <p class="bp-page-sub">Assign product/pricing/partnership inquiries to staff, respond, schedule follow-ups &amp; convert leads to CRM Customers</p>
    </div>
    @if(auth()->user()->hasRole('admin', 'manager'))
        <a href="{{ route('admin.inquiries.export') }}" class="bp-btn bp-btn-outline">Export Inquiries CSV</a>
    @endif
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">New Inquiries</div><div class="bp-kpi-val">{{ $stats['new'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Follow-Ups Due</div><div class="bp-kpi-val" style="color:var(--bp-amber);">{{ $stats['follow_up'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Responded</div><div class="bp-kpi-val" style="color:var(--bp-primary);">{{ $stats['responded'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Converted to CRM</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $stats['converted'] }}</div></div></div>
</div>

<div class="bp-card">
    <form method="GET" action="{{ route(auth()->user()->hasRole('admin','manager') ? 'admin.inquiries' : 'staff.inquiries') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search inquiry #, name, email..." class="bp-input" style="max-width:250px;">
        <select name="category" class="bp-select" style="max-width:150px;">
            <option value="">All Categories</option>
            @foreach(\App\Models\Inquiry::CATEGORIES as $c)
                <option value="{{ $c }}" @selected(request('category') === $c)>{{ ucfirst($c) }}</option>
            @endforeach
        </select>
        <select name="status" class="bp-select" style="max-width:150px;">
            <option value="">All Statuses</option>
            @foreach(\App\Models\Inquiry::STATUSES as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
            @endforeach
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>Inquiry</th><th>Contact</th><th>Status &amp; Assignment</th><th>Response / Action</th></tr></thead>
            <tbody>
            @forelse($inquiries as $inq)
                <tr>
                    <td>
                        <div style="font-weight:700;">{{ $inq->inquiry_number }} <span class="bp-badge bp-badge-slate">{{ ucfirst($inq->category) }}</span></div>
                        <div style="font-weight:600;margin-top:2px;">{{ $inq->subject }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);max-width:280px;">{{ $inq->message }}</div>
                    </td>
                    <td>
                        <div style="font-weight:600;">{{ $inq->name }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $inq->email }} {{ $inq->phone ? '· '.$inq->phone : '' }}</div>
                        @if($inq->company)<div style="font-size:11.5px;">{{ $inq->company }}</div>@endif
                    </td>
                    <td style="min-width:290px;">
                        <form method="POST" action="{{ route(auth()->user()->hasRole('admin','manager') ? 'admin.inquiries.update' : 'staff.inquiries.update', $inq) }}" style="display:flex;flex-direction:column;gap:6px;">
                            @csrf @method('PATCH')
                            <div style="display:flex;gap:6px;">
                                <select name="status" class="bp-select" style="padding:4px 8px;font-size:12px;">
                                    @foreach(\App\Models\Inquiry::STATUSES as $st)
                                        <option value="{{ $st }}" @selected($inq->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                    @endforeach
                                </select>
                                <select name="assigned_to" class="bp-select" style="padding:4px 8px;font-size:12px;">
                                    <option value="">Assign...</option>
                                    @foreach($staffMembers as $sm)
                                        <option value="{{ $sm->id }}" @selected((int)$inq->assigned_to === (int)$sm->id)>{{ $sm->name }}</option>
                                    @endforeach
                                </select>
                                <input type="date" name="follow_up_date" value="{{ $inq->follow_up_date?->toDateString() }}" class="bp-input" style="padding:4px 8px;font-size:12px;max-width:130px;" title="Follow-Up Date">
                            </div>
                            <textarea name="admin_response" rows="2" placeholder="Official response to user..." class="bp-textarea" style="padding:6px 8px;font-size:12px;">{{ $inq->admin_response }}</textarea>
                            <input type="text" name="internal_notes" value="{{ $inq->internal_notes }}" placeholder="Internal notes..." class="bp-input" style="padding:5px 8px;font-size:12px;">
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">Save Inquiry</button>
                        </form>
                    </td>
                    <td style="white-space:nowrap;">
                        @if(! $inq->customer_id && auth()->user()->hasRole('admin', 'manager'))
                            <form method="POST" action="{{ route('admin.inquiries.convert', $inq) }}">@csrf
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-emerald">Convert to Customer</button>
                            </form>
                        @elseif($inq->customer_id)
                            <a href="{{ route('customers.show', $inq->customer_id) }}" class="bp-btn bp-btn-sm bp-btn-soft">View CRM Customer</a>
                        @else
                            <span style="font-size:12px;color:var(--bp-text-muted);">Assigned view</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="bp-empty"><div class="bp-empty-icon">📩</div><div>No inquiries found.</div></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $inquiries->links() }}
</div>
@endsection
