@extends('layouts.app')
@section('title', 'Help Center, FAQs & Release Notes CMS')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Content, FAQs, Tutorials &amp; What's New Manager</h1>
        <p class="bp-page-sub">Publish customer-facing FAQs, Knowledge Base articles, Guides, Tutorials, and Version Release Notes</p>
    </div>
    <a href="{{ route('admin.announcements') }}" class="bp-btn bp-btn-outline">Manage Banners &amp; Announcements</a>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Published Resources</h2>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                @foreach(['all' => 'All', 'faq' => 'FAQs', 'kb' => 'KB', 'guide' => 'Guides', 'tutorial' => 'Tutorials', 'changelog' => "What's New"] as $key => $label)
                    <a href="{{ route('admin.content', ['type' => $key]) }}" class="bp-btn bp-btn-sm {{ $type === $key ? 'bp-btn-primary' : 'bp-btn-outline' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Title &amp; Body</th><th>Type</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>
                            <div style="font-weight:700;">{{ $item->title }} @if($item->version)<span class="bp-badge bp-badge-emerald">{{ $item->version }}</span>@endif</div>
                            <div style="font-size:12px;color:var(--bp-text-muted);">{{ \Illuminate\Support\Str::limit($item->body, 110) }}</div>
                        </td>
                        <td><span class="bp-badge bp-badge-slate">{{ strtoupper($item->type) }}</span></td>
                        <td><span class="bp-badge {{ $item->is_published ? 'bp-badge-emerald' : 'bp-badge-amber' }}">{{ $item->is_published ? 'Published' : 'Draft' }}</span></td>
                        <td style="text-align:right;white-space:nowrap;">
                            <form method="POST" action="{{ route('admin.content.toggle', $item) }}" style="display:inline;">@csrf @method('PATCH')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">{{ $item->is_published ? 'Unpublish' : 'Publish' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.content.destroy', $item) }}" style="display:inline;" onsubmit="return confirm('Delete content item?')">@csrf @method('DELETE')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="color:var(--bp-rose);">×</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="bp-empty"><div class="bp-empty-icon">📚</div><div>No articles or release notes published yet.</div></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $items->links() }}
    </div>

    <div class="bp-card" style="height:fit-content;">
        <div class="bp-card-head"><h2 class="bp-card-title">Publish New Content</h2></div>
        <form method="POST" action="{{ route('admin.content.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Content Type *</label>
                    <select name="type" class="bp-select">
                        <option value="faq">FAQ</option>
                        <option value="kb">Knowledge Base</option>
                        <option value="guide">User Guide</option>
                        <option value="tutorial">Tutorial</option>
                        <option value="changelog">What's New / Release Note</option>
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Version (for Release Notes)</label>
                    <input type="text" name="version" placeholder="e.g. v2.0.0" class="bp-input">
                </div>
            </div>
            <div class="bp-field">
                <label class="bp-label">Title *</label>
                <input type="text" name="title" placeholder="Clear heading..." class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Category (Optional)</label>
                <input type="text" name="category" placeholder="Billing, Security, Orders..." class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Body / Release Details *</label>
                <textarea name="body" rows="5" class="bp-textarea" required></textarea>
            </div>
            <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;">Publish Resource</button>
        </form>
    </div>
</div>
@endsection
