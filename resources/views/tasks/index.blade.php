@extends('layouts.app')
@section('title', 'Tasks & Follow-Ups')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">{{ $isPrivileged ? 'Team Tasks & Follow-Ups' : 'My Tasks & Follow-Ups' }}</h1>
        <p class="bp-page-sub">{{ $isPrivileged ? 'Assign and track operational follow-ups across your team' : 'Manage your personal and assigned operational follow-ups' }}</p>
    </div>
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Pending</div><div class="bp-kpi-val" style="color:var(--bp-amber);">{{ $stats['pending'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">In Progress</div><div class="bp-kpi-val" style="color:var(--bp-primary);">{{ $stats['in_progress'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Completed</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $stats['completed'] }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Overdue</div><div class="bp-kpi-val" style="color:var(--bp-rose);">{{ $stats['overdue'] }}</div></div></div>
</div>

<div class="bp-grid bp-grid-sidebar">
    <!-- Tasks List -->
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Task Board</h2></div>
        <form method="GET" action="{{ route('tasks.index') }}" class="bp-filter-bar">
            <select name="status" class="bp-select" style="max-width:150px;">
                <option value="">All Statuses</option>
                @foreach(\App\Models\Task::STATUSES as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
            <select name="priority" class="bp-select" style="max-width:140px;">
                <option value="">All Priorities</option>
                @foreach(\App\Models\Task::PRIORITIES as $pr)
                    <option value="{{ $pr }}" @selected(request('priority') === $pr)>{{ ucfirst($pr) }}</option>
                @endforeach
            </select>
            @if($isPrivileged)
                <select name="assigned_to" class="bp-select" style="max-width:170px;">
                    <option value="">All Team Members</option>
                    @foreach($teamUsers as $tu)
                        <option value="{{ $tu->id }}" @selected(request('assigned_to') == $tu->id)>{{ $tu->name }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="bp-btn bp-btn-primary">Filter</button>
        </form>

        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead>
                <tr>
                    <th>Task</th>
                    <th>Assignee</th>
                    <th>Priority</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th style="text-align:right;">Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse($tasks as $task)
                    <tr>
                        <td>
                            <div style="font-weight:700;{{ $task->status === 'completed' ? 'text-decoration:line-through;color:var(--bp-text-muted);' : '' }}">{{ $task->title }}</div>
                            @if($task->description)
                                <div style="font-size:12px;color:var(--bp-text-muted);">{{ $task->description }}</div>
                            @endif
                            @if($task->customer)
                                <div style="font-size:11.5px;color:var(--bp-primary);">Client: {{ $task->customer->name }}</div>
                            @endif
                        </td>
                        <td>{{ $task->assignee?->name ?? 'Unassigned' }}</td>
                        <td><span class="bp-badge {{ $task->priority === 'high' ? 'bp-badge-rose' : ($task->priority === 'medium' ? 'bp-badge-amber' : 'bp-badge-slate') }}">{{ strtoupper($task->priority) }}</span></td>
                        <td style="font-size:12.5px;">{{ $task->due_date?->format('M d, Y') ?? '-' }}</td>
                        <td>
                            <form method="POST" action="{{ route('tasks.update-status', $task) }}" style="display:inline-flex;gap:4px;">
                                @csrf @method('PATCH')
                                <select name="status" onchange="this.form.submit()" class="bp-select" style="width:125px;padding:4px 8px;font-size:12px;">
                                    @foreach(\App\Models\Task::STATUSES as $st)
                                        <option value="{{ $st }}" @selected($task->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td style="text-align:right;">
                            @if($isPrivileged || $task->created_by === auth()->id())
                                <form method="POST" action="{{ route('tasks.destroy', $task) }}" style="display:inline;" onsubmit="return confirm('Delete this task?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="color:var(--bp-rose);">×</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No tasks yet. Add a follow-up task on the right!</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $tasks->links() }}
    </div>

    <!-- Add New Task -->
    <div class="bp-card" style="height:fit-content;">
        <div class="bp-card-head"><h2 class="bp-card-title">New Follow-Up Task</h2></div>
        <form method="POST" action="{{ route('tasks.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field">
                <label class="bp-label">Task Title *</label>
                <input type="text" name="title" placeholder="e.g. Call client for invoice follow-up" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Description</label>
                <textarea name="description" rows="3" class="bp-textarea" placeholder="Optional details..."></textarea>
            </div>
            @if($isPrivileged)
                <div class="bp-field">
                    <label class="bp-label">Assign To</label>
                    <select name="assigned_to" class="bp-select">
                        @foreach($teamUsers as $tu)
                            <option value="{{ $tu->id }}" @selected($tu->id === auth()->id())>{{ $tu->name }} ({{ ucfirst($tu->role) }})</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="bp-field">
                <label class="bp-label">Related Customer (Optional)</label>
                <select name="customer_id" class="bp-select">
                    <option value="">None</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Priority</label>
                    <select name="priority" class="bp-select">
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Due Date</label>
                    <input type="date" name="due_date" value="{{ date('Y-m-d', strtotime('+2 days')) }}" class="bp-input">
                </div>
            </div>
            <button type="submit" class="bp-btn bp-btn-primary" style="width:100%;">Create Task</button>
        </form>
    </div>
</div>
@endsection
