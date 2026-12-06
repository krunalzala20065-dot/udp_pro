@extends('layouts.app')
@section('title', 'Specialized AI Agents')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Specialized AI Agents</h1>
        <p class="bp-page-sub">Autonomous Sales, Finance, and CRM analysts powered by live database intelligence</p>
    </div>
    <a href="{{ route('ai.assistant') }}" class="bp-btn bp-btn-primary">Open Command Chat →</a>
</div>

<div class="bp-grid bp-grid-3">
    <!-- Sales AI Agent -->
    <div class="bp-card" style="display:flex;flex-direction:column;">
        <div class="bp-card-head" style="background:linear-gradient(135deg,#eef2ff,#ffffff);">
            <div>
                <div style="font-size:11px;font-weight:700;color:var(--bp-primary);text-transform:uppercase;">Agent 01</div>
                <h2 class="bp-card-title">Sales AI Agent</h2>
            </div>
            <span class="bp-badge bp-badge-indigo">Pipeline</span>
        </div>
        <div class="bp-card-body" style="flex:1;display:flex;flex-direction:column;gap:14px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div style="padding:10px;background:var(--bp-surface-alt);border-radius:8px;">
                    <div style="font-size:11px;color:var(--bp-text-muted);">This Month Sales</div>
                    <div style="font-size:17px;font-weight:700;">{{ $sym }}{{ number_format($snapshots['sales']['month_sales'], 2) }}</div>
                </div>
                <div style="padding:10px;background:var(--bp-surface-alt);border-radius:8px;">
                    <div style="font-size:11px;color:var(--bp-text-muted);">Pending Orders</div>
                    <div style="font-size:17px;font-weight:700;color:var(--bp-amber);">{{ $snapshots['sales']['pending_orders'] }}</div>
                </div>
            </div>

            <div>
                <div style="font-size:12px;font-weight:700;color:var(--bp-text-muted);text-transform:uppercase;margin-bottom:8px;">Top Revenue Products</div>
                @forelse($snapshots['sales']['top_products'] as $tp)
                    <div style="display:flex;justify-content:space-between;font-size:13px;padding:6px 0;border-bottom:1px solid #f1f5f9;">
                        <span>{{ $tp->product_name }} ({{ $tp->qty }})</span>
                        <strong>{{ $sym }}{{ number_format((float)($tp->revenue ?? 0), 2) }}</strong>
                    </div>
                @empty
                    <div style="font-size:13px;color:var(--bp-text-muted);">No product sales yet.</div>
                @endforelse
            </div>

            <div style="margin-top:auto;padding-top:10px;">
                <a href="{{ route('ai.assistant', ['agent' => 'sales']) }}" class="bp-btn bp-btn-primary" style="width:100%;">Consult Sales Agent →</a>
            </div>
        </div>
    </div>

    <!-- Finance AI Agent -->
    <div class="bp-card" style="display:flex;flex-direction:column;">
        <div class="bp-card-head" style="background:linear-gradient(135deg,#ecfdf5,#ffffff);">
            <div>
                <div style="font-size:11px;font-weight:700;color:var(--bp-emerald);text-transform:uppercase;">Agent 02</div>
                <h2 class="bp-card-title">Finance AI Agent</h2>
            </div>
            <span class="bp-badge bp-badge-emerald">Cashflow</span>
        </div>
        <div class="bp-card-body" style="flex:1;display:flex;flex-direction:column;gap:14px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div style="padding:10px;background:var(--bp-surface-alt);border-radius:8px;">
                    <div style="font-size:11px;color:var(--bp-text-muted);">Net Profit</div>
                    <div style="font-size:17px;font-weight:700;color:var(--bp-emerald);">{{ $sym }}{{ number_format($snapshots['finance']['net_profit'], 2) }}</div>
                </div>
                <div style="padding:10px;background:var(--bp-surface-alt);border-radius:8px;">
                    <div style="font-size:11px;color:var(--bp-text-muted);">Collection Rate</div>
                    <div style="font-size:17px;font-weight:700;">{{ $snapshots['finance']['collection_rate'] }}%</div>
                </div>
            </div>

            <div style="padding:12px;border-radius:9px;background:{{ $snapshots['finance']['overdue_count'] > 0 ? 'var(--bp-rose-soft)' : 'var(--bp-emerald-soft)' }};font-size:13px;">
                <strong>Overdue Exposure:</strong>
                {{ $snapshots['finance']['overdue_count'] }} invoice(s) totaling
                <strong>{{ $sym }}{{ number_format($snapshots['finance']['overdue_amount'], 2) }}</strong>
            </div>

            <div style="font-size:13px;color:var(--bp-text-muted);">
                Gross Revenue: <strong style="color:var(--bp-text);">{{ $sym }}{{ number_format($snapshots['finance']['total_revenue'], 2) }}</strong><br>
                Operating Expenses: <strong style="color:var(--bp-text);">{{ $sym }}{{ number_format($snapshots['finance']['total_expenses'], 2) }}</strong>
            </div>

            <div style="margin-top:auto;padding-top:10px;">
                <a href="{{ route('ai.assistant', ['agent' => 'finance']) }}" class="bp-btn bp-btn-emerald" style="width:100%;">Consult Finance Agent →</a>
            </div>
        </div>
    </div>

    <!-- CRM AI Agent -->
    <div class="bp-card" style="display:flex;flex-direction:column;">
        <div class="bp-card-head" style="background:linear-gradient(135deg,#f0f9ff,#ffffff);">
            <div>
                <div style="font-size:11px;font-weight:700;color:var(--bp-sky);text-transform:uppercase;">Agent 03</div>
                <h2 class="bp-card-title">CRM AI Agent</h2>
            </div>
            <span class="bp-badge bp-badge-sky">Retention</span>
        </div>
        <div class="bp-card-body" style="flex:1;display:flex;flex-direction:column;gap:14px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div style="padding:10px;background:var(--bp-surface-alt);border-radius:8px;">
                    <div style="font-size:11px;color:var(--bp-text-muted);">Total Accounts</div>
                    <div style="font-size:17px;font-weight:700;">{{ $snapshots['crm']['total_customers'] }}</div>
                </div>
                <div style="padding:10px;background:var(--bp-surface-alt);border-radius:8px;">
                    <div style="font-size:11px;color:var(--bp-text-muted);">VIP Tier</div>
                    <div style="font-size:17px;font-weight:700;color:var(--bp-primary);">{{ $snapshots['crm']['vip_count'] }}</div>
                </div>
            </div>

            <div>
                <div style="font-size:12px;font-weight:700;color:var(--bp-text-muted);text-transform:uppercase;margin-bottom:8px;">Top LTV Customers</div>
                @forelse($snapshots['crm']['top_customers'] as $tc)
                    <div style="display:flex;justify-content:space-between;font-size:13px;padding:6px 0;border-bottom:1px solid #f1f5f9;">
                        <span>{{ $tc->name }} <small style="color:var(--bp-text-muted);">({{ strtoupper($tc->segment) }})</small></span>
                        <strong>{{ $sym }}{{ number_format((float)($tc->total_spent ?? 0), 2) }}</strong>
                    </div>
                @empty
                    <div style="font-size:13px;color:var(--bp-text-muted);">No customers yet.</div>
                @endforelse
            </div>

            <div style="margin-top:auto;padding-top:10px;">
                <a href="{{ route('ai.assistant', ['agent' => 'crm']) }}" class="bp-btn bp-btn-soft" style="width:100%;">Consult CRM Agent →</a>
            </div>
        </div>
    </div>
</div>
@endsection
