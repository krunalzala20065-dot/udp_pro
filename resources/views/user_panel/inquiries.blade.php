@extends('layouts.user')
@section('title', 'My Inquiries')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Product, Pricing &amp; Business Inquiries</h1>
        <p class="bp-page-sub">Submit pre-sales, pricing, or partnership inquiries and track responses in real time</p>
    </div>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Inquiry Tracking History</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Inquiry #</th><th>Category</th><th>Status</th><th>Response</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($inquiries as $inq)
                    <tr>
                        <td>
                            <div style="font-weight:700;">{{ $inq->inquiry_number }}</div>
                            <div style="font-weight:600;">{{ $inq->subject }}</div>
                            <div style="font-size:12px;color:var(--bp-text-muted);">{{ \Illuminate\Support\Str::limit($inq->message, 90) }}</div>
                        </td>
                        <td><span class="bp-badge bp-badge-slate">{{ ucfirst($inq->category) }}</span></td>
                        <td><span class="bp-badge {{ in_array($inq->status, ['responded','converted','closed']) ? 'bp-badge-emerald' : 'bp-badge-amber' }}">{{ ucwords(str_replace('_', ' ', $inq->status)) }}</span></td>
                        <td style="font-size:12.5px;">
                            @if($inq->admin_response)
                                <div style="padding:8px 10px;border-radius:8px;background:var(--bp-emerald-soft);color:var(--bp-text);">
                                    {{ $inq->admin_response }}
                                </div>
                            @else
                                <span style="color:var(--bp-text-muted);">Pending review...</span>
                            @endif
                        </td>
                        <td>
                            @if($inq->status !== 'closed' && $inq->status !== 'follow_up')
                                <form method="POST" action="{{ route('user.inquiries.followup', $inq) }}">
                                    @csrf
                                    <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">Request Follow-Up</button>
                                </form>
                            @else
                                <span style="font-size:12px;color:var(--bp-text-muted);">{{ $inq->follow_up_date?->format('M d') ?? '—' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="bp-empty"><div class="bp-empty-icon">📩</div><div>No inquiries submitted yet.</div></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $inquiries->links() }}
    </div>

    <div class="bp-card" style="height:fit-content;">
        <div class="bp-card-head"><h2 class="bp-card-title">Submit New Inquiry</h2></div>
        <form method="POST" action="{{ route('user.inquiries.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field">
                <label class="bp-label">Inquiry Category *</label>
                <select name="category" class="bp-select">
                    <option value="product">Product Inquiry</option>
                    <option value="service">Service Inquiry</option>
                    <option value="pricing">Pricing &amp; Bulk Quote</option>
                    <option value="partnership">Business Partnership</option>
                    <option value="general">General Inquiry</option>
                </select>
            </div>
            <div class="bp-field">
                <label class="bp-label">Subject *</label>
                <input type="text" name="subject" placeholder="What would you like to inquire about?" class="bp-input" required>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Company (Optional)</label>
                    <input type="text" name="company" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">Phone (Optional)</label>
                    <input type="text" name="phone" value="{{ $user->phone }}" class="bp-input">
                </div>
            </div>
            <div class="bp-field">
                <label class="bp-label">Message *</label>
                <textarea name="message" rows="4" class="bp-textarea" placeholder="Share quantities, requirements, or timeline..." required></textarea>
            </div>
            <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;">Submit Inquiry</button>
        </form>
    </div>
</div>
@endsection
