@extends('layouts.app')
@section('title', 'Automated Business Tasks')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Automated Business Tasks</h1>
        <p class="bp-page-sub">Configure intelligent workflow rules and trigger scheduled or on-demand execution</p>
    </div>
    <div style="display:flex;gap:10px;">
        <form method="POST" action="{{ route('automations.run-all') }}">
            @csrf
            <button type="submit" class="bp-btn bp-btn-emerald">⚡ Run All Active Rules Now</button>
        </form>
        @if(auth()->user()->hasRole('admin', 'manager'))
            <button type="button" data-modal-open="bpRuleModal" class="bp-btn bp-btn-primary">+ New Automation Rule</button>
        @endif
    </div>
</div>

<div class="bp-card" style="margin-bottom:20px;">
    <div class="bp-card-head"><h2 class="bp-card-title">Configured Automation Rules</h2></div>
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th>Rule Name</th>
                <th>Trigger</th>
                <th>Status</th>
                <th>Runs</th>
                <th>Last Executed</th>
                <th style="text-align:right;">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($rules as $rule)
                <tr>
                    <td>
                        <div style="font-weight:700;">{{ $rule->name }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $rule->description }}</div>
                    </td>
                    <td><span class="bp-badge bp-badge-indigo">{{ \App\Models\AutomationRule::TRIGGERS[$rule->trigger_type] ?? $rule->trigger_type }}</span></td>
                    <td>
                        <span class="bp-badge {{ $rule->is_active ? 'bp-badge-emerald' : 'bp-badge-slate' }}">
                            {{ $rule->is_active ? 'Active' : 'Paused' }}
                        </span>
                    </td>
                    <td>{{ $rule->run_count }}</td>
                    <td style="font-size:12.5px;color:var(--bp-text-muted);">{{ $rule->last_run_at ? $rule->last_run_at->diffForHumans() : 'Never' }}</td>
                    <td style="text-align:right;white-space:nowrap;">
                        <form method="POST" action="{{ route('automations.run-single', $rule) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="bp-btn bp-btn-sm bp-btn-soft">Run Now</button>
                        </form>
                        @if(auth()->user()->hasRole('admin', 'manager'))
                            <form method="POST" action="{{ route('automations.toggle', $rule) }}" style="display:inline;">
                                @csrf @method('PATCH')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">{{ $rule->is_active ? 'Pause' : 'Enable' }}</button>
                            </form>
                            <form method="POST" action="{{ route('automations.destroy', $rule) }}" style="display:inline;" onsubmit="return confirm('Delete this rule?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="color:var(--bp-rose);">×</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No automation rules created yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="bp-card">
    <div class="bp-card-head"><h2 class="bp-card-title">Execution History & Task Logs</h2></div>
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>Rule</th><th>Outcome</th><th>Affected</th><th>Summary</th><th>Executed</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td style="font-weight:600;">{{ $log->rule?->name ?? 'Rule' }}</td>
                    <td><span class="bp-badge bp-badge-emerald">{{ $log->status }}</span></td>
                    <td><strong>{{ $log->affected_count }}</strong></td>
                    <td>{{ $log->summary }}</td>
                    <td style="font-size:12px;color:var(--bp-text-muted);">{{ $log->executed_at?->format('M d, Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--bp-text-muted);">Click "Run All Active Rules Now" to execute workflows and view logs here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->hasRole('admin', 'manager'))
<div id="bpRuleModal" class="bp-modal-backdrop">
    <div class="bp-modal">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Create Automation Rule</h2>
            <button type="button" data-modal-close style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" action="{{ route('automations.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field">
                <label class="bp-label">Rule Name *</label>
                <input type="text" name="name" placeholder="e.g. Weekly VIP Loyalty Upgrade" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Trigger Type *</label>
                <select name="trigger_type" class="bp-select" required>
                    @foreach(\App\Models\AutomationRule::TRIGGERS as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="bp-field">
                <label class="bp-label">Threshold Parameter (Optional: e.g. Min Spend ₹5000, Stock <= 10, Days 60)</label>
                <input type="number" step="1" min="0" name="threshold_value" class="bp-input">
            </div>
            <div class="bp-field">
                <label class="bp-label">Description</label>
                <textarea name="description" rows="2" class="bp-textarea"></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
                <button type="button" data-modal-close class="bp-btn bp-btn-outline">Cancel</button>
                <button type="submit" class="bp-btn bp-btn-primary">Create Rule</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
