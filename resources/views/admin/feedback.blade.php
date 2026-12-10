@extends('layouts.app')
@section('title', 'Feedback & Reviews')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Customer Feedback &amp; Product Suggestions</h1>
        <p class="bp-page-sub">Review user ratings (Average: <strong>{{ $avgRating }}/5 ★</strong>), respond, approve suggestions &amp; convert into tasks</p>
    </div>
</div>

<div class="bp-card">
    <form method="GET" action="{{ route('admin.feedback') }}" class="bp-filter-bar">
        <select name="category" class="bp-select" style="max-width:160px;">
            <option value="">All Categories</option>
            @foreach(\App\Models\Feedback::CATEGORIES as $c)
                <option value="{{ $c }}" @selected(request('category') === $c)>{{ ucfirst($c) }}</option>
            @endforeach
        </select>
        <select name="rating" class="bp-select" style="max-width:130px;">
            <option value="">Any Rating</option>
            @for($r = 5; $r >= 1; $r--)
                <option value="{{ $r }}" @selected((int)request('rating') === $r)>{{ $r }} Stars</option>
            @endfor
        </select>
        <select name="status" class="bp-select" style="max-width:160px;">
            <option value="">All Statuses</option>
            @foreach(\App\Models\Feedback::STATUSES as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
            @endforeach
        </select>
        <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
    </form>

    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>User &amp; Rating</th><th>Feedback Details</th><th>Status &amp; Response</th><th>Development Task</th></tr></thead>
            <tbody>
            @forelse($feedbacks as $fb)
                <tr>
                    <td>
                        <div style="font-weight:700;">{{ $fb->user?->name ?? 'Customer' }}</div>
                        <div class="bp-star">{{ str_repeat('★', $fb->rating) }}{{ str_repeat('☆', 5 - $fb->rating) }}</div>
                        <span class="bp-badge bp-badge-slate">{{ ucfirst($fb->category) }}</span>
                    </td>
                    <td>
                        <div style="font-weight:700;">{{ $fb->subject }}</div>
                        @if($fb->service_name)<div style="font-size:11.5px;color:var(--bp-primary);">Service: {{ $fb->service_name }}</div>@endif
                        <div style="font-size:12.5px;color:var(--bp-text-muted);max-width:300px;">{{ $fb->message }}</div>
                    </td>
                    <td style="min-width:280px;">
                        <form method="POST" action="{{ route('admin.feedback.update', $fb) }}" style="display:flex;flex-direction:column;gap:6px;">
                            @csrf @method('PATCH')
                            <select name="status" class="bp-select" style="padding:4px 8px;font-size:12px;">
                                @foreach(\App\Models\Feedback::STATUSES as $st)
                                    <option value="{{ $st }}" @selected($fb->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                @endforeach
                            </select>
                            <textarea name="admin_response" rows="2" placeholder="Reply to user..." class="bp-textarea" style="padding:5px 8px;font-size:12px;">{{ $fb->admin_response }}</textarea>
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">Save</button>
                        </form>
                    </td>
                    <td style="white-space:nowrap;">
                        @if($fb->linked_task_id)
                            <a href="{{ route('tasks.index') }}" class="bp-btn bp-btn-sm bp-btn-soft">Task #{{ $fb->linked_task_id }}</a>
                        @else
                            <form method="POST" action="{{ route('admin.feedback.convert-task', $fb) }}">@csrf
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-emerald">Convert to Task</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="bp-empty"><div class="bp-empty-icon">⭐</div><div>No feedback matching your filters.</div></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $feedbacks->links() }}
</div>
@endsection
