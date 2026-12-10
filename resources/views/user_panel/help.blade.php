@extends('layouts.user')
@section('title', 'Help Center & Knowledge Base')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Help Center, FAQs &amp; User Guides</h1>
        <p class="bp-page-sub">Search step-by-step guides, billing tutorials, FAQs, Terms &amp; Privacy policies</p>
    </div>
    <a href="{{ route('user.inquiries') }}" class="bp-btn bp-btn-primary">Contact Us / Submit Inquiry</a>
</div>

<div class="bp-card" style="margin-bottom:18px;">
    <form method="GET" action="{{ route('user.help') }}" class="bp-filter-bar">
        <input type="text" name="q" value="{{ $q }}" placeholder="Search FAQs, tutorials, guides..." class="bp-input" style="max-width:300px;">
        <select name="type" class="bp-select" style="max-width:180px;">
            <option value="all" @selected($type==='all')>All Resources</option>
            <option value="faq" @selected($type==='faq')>FAQs</option>
            <option value="kb" @selected($type==='kb')>Knowledge Base</option>
            <option value="guide" @selected($type==='guide')>User Guides</option>
            <option value="tutorial" @selected($type==='tutorial')>Tutorials</option>
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Search</button>
    </form>
</div>

<div class="bp-grid bp-grid-2" style="margin-bottom:22px;">
    @forelse($contents as $item)
        <div class="bp-card">
            <div class="bp-card-head">
                <h2 class="bp-card-title">{{ $item->title }}</h2>
                <span class="bp-badge bp-badge-emerald">{{ strtoupper($item->type) }}</span>
            </div>
            <div class="bp-card-body">
                @if($item->summary)<div style="font-weight:600;margin-bottom:6px;">{{ $item->summary }}</div>@endif
                <div style="font-size:13.5px;color:var(--bp-text-muted);white-space:pre-wrap;">{{ $item->body }}</div>
            </div>
        </div>
    @empty
        <div class="bp-card" style="grid-column:1/-1;">
            <div class="bp-card-body">
                <h3 style="margin-top:0;">Quick Help &amp; FAQs</h3>
                <p><strong>How do I pay my GST Invoice?</strong> Open <em>My Orders &amp; Invoices</em> and click <strong>Pay / UPI QR</strong> to scan via Google Pay, PhonePe, or Paytm and submit your UTR.</p>
                <p><strong>How do I open a support ticket?</strong> Visit <em>Support Tickets</em>, pick your category &amp; priority, attach any screenshot/PDF, and reply anytime in the conversation thread.</p>
            </div>
        </div>
    @endforelse
</div>

<div class="bp-grid bp-grid-2">
    <div class="bp-card" id="terms">
        <div class="bp-card-head"><h2 class="bp-card-title">Terms &amp; Conditions</h2></div>
        <div class="bp-card-body" style="font-size:13px;color:var(--bp-text-muted);">
            Orders, GST tax invoices, and payments processed through {{ $profile->business_name ?? 'BizPilot' }} are subject to applicable Indian GST compliance and invoice due dates. Paid tax invoices are retained as required by accounting regulations.
        </div>
    </div>
    <div class="bp-card" id="privacy-policy">
        <div class="bp-card-head"><h2 class="bp-card-title">Privacy Policy</h2></div>
        <div class="bp-card-body" style="font-size:13px;color:var(--bp-text-muted);">
            Your account data is protected with role-based access control and session isolation. You may download your personal data JSON export or request account deletion anytime in <a href="{{ route('user.settings') }}">Settings &amp; Privacy</a>.
        </div>
    </div>
</div>
@endsection
