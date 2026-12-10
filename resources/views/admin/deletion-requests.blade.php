@extends('layouts.app')
@section('title', 'Account Deletion Requests')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Privacy &amp; Account Deletion Requests</h1>
        <p class="bp-page-sub">Approve or reject user deletion requests while retaining statutory GST invoices and financial audit trails</p>
    </div>
    <a href="{{ route('admin.index') }}" class="bp-btn bp-btn-outline">← User Management</a>
</div>

<div class="bp-card">
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>User Account</th><th>Reason</th><th>Status</th><th>Requested</th><th>Admin Decision</th></tr></thead>
            <tbody>
            @forelse($requests as $req)
                <tr>
                    <td>
                        <div style="font-weight:700;">{{ $req->user?->name ?? 'Deleted User' }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $req->user?->email }}</div>
                    </td>
                    <td style="font-size:13px;max-width:260px;">{{ $req->reason ?: '—' }}</td>
                    <td><span class="bp-badge {{ $req->status === 'approved' ? 'bp-badge-emerald' : ($req->status === 'rejected' || $req->status === 'cancelled' ? 'bp-badge-slate' : 'bp-badge-amber') }}">{{ strtoupper($req->status) }}</span></td>
                    <td style="font-size:12px;color:var(--bp-text-muted);">{{ $req->requested_at?->format('M d, Y H:i') }}</td>
                    <td style="min-width:260px;">
                        @if($req->status === 'pending')
                            <form method="POST" action="{{ route('admin.deletions.review', $req) }}" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                @csrf @method('PATCH')
                                <input type="text" name="admin_decision_notes" placeholder="Decision note..." class="bp-input" style="max-width:170px;padding:5px 8px;font-size:12px;">
                                <button type="submit" name="decision" value="approved" class="bp-btn bp-btn-sm bp-btn-danger">Approve</button>
                                <button type="submit" name="decision" value="rejected" class="bp-btn bp-btn-sm bp-btn-outline">Reject</button>
                            </form>
                        @else
                            <div style="font-size:12px;color:var(--bp-text-muted);">
                                Reviewed by {{ $req->reviewer?->name ?? 'Admin' }} ({{ $req->reviewed_at?->diffForHumans() }})
                                @if($req->admin_decision_notes)<div>"{{ $req->admin_decision_notes }}"</div>@endif
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="bp-empty"><div class="bp-empty-icon">🛡️</div><div>No account deletion requests queued.</div></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $requests->links() }}
</div>
@endsection
