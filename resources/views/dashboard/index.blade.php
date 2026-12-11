@extends('layouts.app')
@section('title', 'Operations Dashboard')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">
            @if($user->isAdmin())
                {{ __('Executive Operations & Control Dashboard') }}
            @elseif($user->isManager())
                {{ __('Operations Manager & Team Dashboard') }}
            @else
                {{ __('Staff Workspace & Daily Execution Dashboard') }}
            @endif
        </h1>
        <p class="bp-page-sub">{{ $businessProfile->business_name }} · Signed in as <strong>{{ strtoupper($user->role) }}</strong> · Today: <strong>{{ $fulfillmentCounts['today_orders'] ?? 0 }}</strong> orders · Live database metrics</p>
    </div>
    <div class="bp-mobile-action-row">
        <a href="{{ route('sales.create') }}" class="bp-btn bp-btn-sm bp-btn-primary">{{ __('+ Create Sale') }}</a>
        <a href="{{ route('invoices.create') }}" class="bp-btn bp-btn-sm bp-btn-outline">{{ __('+ Create Invoice') }}</a>
        <a href="{{ route('tasks.index') }}" class="bp-btn bp-btn-sm bp-btn-outline">{{ __('My Tasks') }} ({{ ($myTasks ?? collect())->count() }})</a>
        @if($user->isAdmin())
            <a href="{{ route('admin.index') }}" class="bp-btn bp-btn-sm bp-btn-soft">Admin Console</a>
            <a href="{{ route('admin.settings') }}" class="bp-btn bp-btn-sm bp-btn-outline">Settings &amp; Backups</a>
        @elseif($user->isManager())
            <a href="{{ route('admin.tickets') }}" class="bp-btn bp-btn-sm bp-btn-soft">Support Queue ({{ $teamOpenTicketsCount ?? 0 }})</a>
        @else
            <a href="{{ route('ai.agents') }}" class="bp-btn bp-btn-sm bp-btn-soft">AI Agents Hub</a>
        @endif
    </div>
</div>

<!-- Store Order Fulfillment Pipeline Strip -->
<div class="bp-pipeline-strip">
    <a href="{{ route('sales.index') }}" class="bp-pipeline-card">
        <div>
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--bp-text-muted);">Ready to Pack</div>
            <div style="font-size:20px;font-weight:800;color:var(--bp-primary);">{{ $fulfillmentCounts['placed'] ?? 0 }}</div>
        </div>
        <span class="bp-badge bp-badge-indigo">Queue</span>
    </a>
    <a href="{{ route('sales.index') }}" class="bp-pipeline-card">
        <div>
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--bp-text-muted);">Shipped / In Transit</div>
            <div style="font-size:20px;font-weight:800;color:var(--bp-sky);">{{ $fulfillmentCounts['shipped'] ?? 0 }}</div>
        </div>
        <span class="bp-badge bp-badge-sky">Live</span>
    </a>
    <a href="{{ route('sales.index') }}" class="bp-pipeline-card">
        <div>
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--bp-text-muted);">Delivered Orders</div>
            <div style="font-size:20px;font-weight:800;color:var(--bp-emerald);">{{ $fulfillmentCounts['delivered'] ?? 0 }}</div>
        </div>
        <span class="bp-badge bp-badge-emerald">Done</span>
    </a>
    <a href="{{ route('admin.tickets') }}" class="bp-pipeline-card">
        <div>
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--bp-text-muted);">Open Support Desk</div>
            <div style="font-size:20px;font-weight:800;color:var(--bp-amber);">{{ $teamOpenTicketsCount ?? 0 }}</div>
        </div>
        <span class="bp-badge bp-badge-amber">SLA</span>
    </a>
</div>

@if(! $user->hasRole('admin', 'manager'))
    <!-- Dedicated Staff Execution Queue -->
    <div class="bp-grid bp-grid-3" style="margin-bottom:20px;">
        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">My Active Tasks ({{ ($myTasks ?? collect())->count() }})</h2><a href="{{ route('tasks.index') }}" class="bp-btn bp-btn-sm bp-btn-soft">Open</a></div>
            <div class="bp-card-body" style="padding:12px 16px;">
                @forelse(($myTasks ?? collect()) as $mt)
                    <div style="padding:8px 0;border-bottom:1px solid var(--bp-border);display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <div>
                            <div style="font-weight:600;font-size:13px;">{{ $mt->title }}</div>
                            <div style="font-size:11.5px;color:var(--bp-text-muted);">{{ $mt->due_date ? 'Due '.$mt->due_date->format('M d') : 'No deadline' }} · {{ strtoupper($mt->priority) }}</div>
                        </div>
                        <span class="bp-badge bp-badge-amber">{{ strtoupper($mt->status) }}</span>
                    </div>
                @empty
                    <div style="padding:14px;text-align:center;color:var(--bp-text-muted);font-size:12.5px;">No pending tasks assigned.</div>
                @endforelse
            </div>
        </div>
        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Assigned Support Tickets ({{ ($assignedTickets ?? collect())->count() }})</h2><a href="{{ route('staff.tickets') }}" class="bp-btn bp-btn-sm bp-btn-soft">Desk</a></div>
            <div class="bp-card-body" style="padding:12px 16px;">
                @forelse(($assignedTickets ?? collect()) as $at)
                    <div style="padding:8px 0;border-bottom:1px solid var(--bp-border);">
                        <a href="{{ route('staff.tickets.show', $at) }}" style="font-weight:700;font-size:13px;">{{ $at->ticket_number }} — {{ $at->subject }}</a>
                        <div style="font-size:11.5px;color:var(--bp-text-muted);">{{ $at->customer_name }} · {{ strtoupper($at->priority) }}</div>
                    </div>
                @empty
                    <div style="padding:14px;text-align:center;color:var(--bp-text-muted);font-size:12.5px;">No support tickets assigned to you.</div>
                @endforelse
            </div>
        </div>
        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Assigned Inquiries ({{ ($assignedInquiries ?? collect())->count() }})</h2><a href="{{ route('staff.inquiries') }}" class="bp-btn bp-btn-sm bp-btn-soft">View</a></div>
            <div class="bp-card-body" style="padding:12px 16px;">
                @forelse(($assignedInquiries ?? collect()) as $ai)
                    <div style="padding:8px 0;border-bottom:1px solid var(--bp-border);">
                        <div style="font-weight:700;font-size:13px;">{{ $ai->inquiry_number }} — {{ $ai->subject }}</div>
                        <div style="font-size:11.5px;color:var(--bp-text-muted);">{{ $ai->name }} · Follow-up: {{ $ai->follow_up_date?->format('M d') ?? 'ASAP' }}</div>
                    </div>
                @empty
                    <div style="padding:14px;text-align:center;color:var(--bp-text-muted);font-size:12.5px;">No inquiries assigned to you.</div>
                @endforelse
            </div>
        </div>
    </div>
@elseif($user->isManager() && ! $user->isAdmin())
    <!-- Manager Operations & SLA Strip -->
    <div class="bp-grid bp-grid-3" style="margin-bottom:20px;">
        <a href="{{ route('tasks.index') }}" class="bp-kpi" style="text-decoration:none;"><div><div class="bp-kpi-label">Team Open Tasks</div><div class="bp-kpi-val">{{ $teamPendingTasksCount ?? 0 }}</div><div class="bp-kpi-sub">Assign &amp; track deadlines</div></div><div class="bp-kpi-icon" style="background:var(--bp-emerald-soft);color:var(--bp-primary);">✅</div></a>
        <a href="{{ route('admin.tickets') }}" class="bp-kpi" style="text-decoration:none;"><div><div class="bp-kpi-label">Open Support Queue</div><div class="bp-kpi-val">{{ $teamOpenTicketsCount ?? 0 }}</div><div class="bp-kpi-sub">Escalations &amp; SLAs</div></div><div class="bp-kpi-icon" style="background:var(--bp-amber-soft);color:var(--bp-amber);">💬</div></a>
        <a href="{{ route('admin.inquiries') }}" class="bp-kpi" style="text-decoration:none;"><div><div class="bp-kpi-label">Pending Inquiries</div><div class="bp-kpi-val">{{ $teamPendingInquiriesCount ?? 0 }}</div><div class="bp-kpi-sub">CRM lead follow-ups</div></div><div class="bp-kpi-icon" style="background:var(--bp-sky-soft);color:var(--bp-sky);">📩</div></a>
    </div>
@endif

<!-- KPI Row -->
<div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">Total Sales Revenue</div>
            <div class="bp-kpi-val">{{ $sym }}{{ number_format($totalRevenue, 2) }}</div>
            <div class="bp-kpi-sub">This month: {{ $sym }}{{ number_format($monthRevenue, 2) }}</div>
        </div>
        <div class="bp-kpi-icon" style="background:var(--bp-primary-soft);color:var(--bp-primary);">💼</div>
    </div>

    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">Net Profit (Gross - Exp.)</div>
            <div class="bp-kpi-val" style="color:{{ ($totalRevenue - $totalExpenses) >= 0 ? 'var(--bp-emerald)' : 'var(--bp-rose)' }};">
                {{ $sym }}{{ number_format($totalRevenue - $totalExpenses, 2) }}
            </div>
            <div class="bp-kpi-sub">Collected cash: {{ $sym }}{{ number_format($cashCollected, 2) }}</div>
        </div>
        <div class="bp-kpi-icon" style="background:var(--bp-emerald-soft);color:var(--bp-emerald);">📈</div>
    </div>

    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">Receivables Pending</div>
            <div class="bp-kpi-val">{{ $sym }}{{ number_format($receivables, 2) }}</div>
            <div class="bp-kpi-sub">{{ $overdueInvoices->count() }} overdue invoice(s)</div>
        </div>
        <div class="bp-kpi-icon" style="background:var(--bp-amber-soft);color:var(--bp-amber);">🧾</div>
    </div>

    <div class="bp-kpi">
        <div>
            <div class="bp-kpi-label">CRM & Active SKUs</div>
            <div class="bp-kpi-val">{{ $customerCount }} <span style="font-size:14px;font-weight:500;color:var(--bp-text-muted);">/ {{ $productCount }} SKUs</span></div>
            <div class="bp-kpi-sub">{{ $vipCount }} VIP · {{ $activeAutomations }} active automations</div>
        </div>
        <div class="bp-kpi-icon" style="background:var(--bp-sky-soft);color:var(--bp-sky);">⚡</div>
    </div>
</div>

<!-- Mobile Clean Section Switcher (keeps desktop full-grid intact) -->
<div class="bp-dash-mobile-tabs" role="tablist" aria-label="Dashboard Sections">
    <button type="button" class="bp-dash-tab-btn active" data-dash-tab="ops">Orders &amp; AI</button>
    <button type="button" class="bp-dash-tab-btn" data-dash-tab="charts">Analytics Charts</button>
</div>

<!-- Charts Row -->
<div class="bp-grid bp-grid-sidebar bp-dash-pane" data-dash-pane="charts" style="margin-bottom:20px;">
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">6-Month Revenue vs Operating Expenses</h2>
            <a href="{{ route('reports.index') }}" class="bp-btn bp-btn-sm bp-btn-outline">Full Analytics →</a>
        </div>
        <div class="bp-card-body">
            <div id="bpRevenueExpenseChart"></div>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Invoice Health Distribution</h2>
            <a href="{{ route('invoices.index') }}" class="bp-btn bp-btn-sm bp-btn-outline">Billing</a>
        </div>
        <div class="bp-card-body">
            <div id="bpInvoiceDonutChart"></div>
        </div>
    </div>
</div>

<!-- Operational Tables & Alerts -->
<div class="bp-grid bp-grid-sidebar bp-dash-pane is-mobile-active" data-dash-pane="ops">
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Recent Sales Orders</h2>
            <a href="{{ route('sales.index') }}" class="bp-btn bp-btn-sm bp-btn-outline">View All</a>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th style="text-align:right;">Total</th>
                </tr>
                </thead>
                <tbody>
                @forelse($recentSales as $sale)
                    <tr>
                        <td><a href="{{ route('sales.show', $sale) }}" style="font-weight:600;">{{ $sale->sale_number }}</a></td>
                        <td>{{ $sale->customer?->name ?? 'Customer' }}</td>
                        <td>{{ $sale->sale_date?->format('M d, Y') }}</td>
                        <td>
                            @php
                                $badge = match($sale->status) {
                                    'completed' => 'bp-badge-emerald',
                                    'confirmed' => 'bp-badge-indigo',
                                    'cancelled' => 'bp-badge-rose',
                                    default => 'bp-badge-amber',
                                };
                            @endphp
                            <span class="bp-badge {{ $badge }}">{{ $sale->status }}</span>
                        </td>
                        <td style="text-align:right;font-weight:600;">{{ $sym }}{{ number_format((float)$sale->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:var(--bp-text-muted);padding:24px;">No sales orders yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:18px;">
        <!-- Quick AI Command Card -->
        <div class="bp-card" style="background:linear-gradient(135deg, #141417, #27272A);color:#fff;border-color:#B45309;">
            <div class="bp-card-body">
                <div style="font-size:12px;text-transform:uppercase;letter-spacing:0.08em;color:#FCD34D;font-weight:700;">BizPilot AI Copilot</div>
                <div style="font-size:15px;font-weight:600;margin:6px 0 12px;">Execute instant operations with natural language</div>
                <form method="POST" action="{{ route('ai.send') }}" style="display:flex;gap:8px;">
                    @csrf
                    <input type="hidden" name="agent_type" value="assistant">
                    <input type="text" name="message" class="bp-input" placeholder="e.g. show low stock products" style="background:rgba(255,255,255,0.1);border-color:rgba(255,255,255,0.2);color:#fff;" required>
                    <button type="submit" class="bp-btn bp-btn-primary">Ask</button>
                </form>
            </div>
        </div>

        <!-- Low Stock Watchlist -->
        <div class="bp-card">
            <div class="bp-card-head">
                <h2 class="bp-card-title">Low Stock Watchlist</h2>
                <a href="{{ route('products.index', ['filter' => 'low_stock']) }}" class="bp-btn bp-btn-sm bp-btn-outline">Restock</a>
            </div>
            <div class="bp-card-body" style="padding:12px 18px;">
                @forelse($lowStockProducts as $prod)
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--bp-border);">
                        <div>
                            <div style="font-weight:600;font-size:13px;">{{ $prod->name }}</div>
                            <div style="font-size:11.5px;color:var(--bp-text-muted);">{{ $prod->sku }} · Min {{ $prod->low_stock_threshold }}</div>
                        </div>
                        <span class="bp-badge bp-badge-rose">{{ $prod->stock_quantity }} left</span>
                    </div>
                @empty
                    <div style="padding:16px;text-align:center;color:var(--bp-text-muted);font-size:13px;">Inventory levels are healthy.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const sym = @json($sym);
    function renderCharts() {
        BizPilotCharts.renderBarComparison(
            'bpRevenueExpenseChart',
            @json($months),
            @json($revenueSeries),
            @json($expenseSeries),
            { nameA: 'Sales Revenue', nameB: 'Expenses', colorA: '#B45309', colorB: '#71717A', prefix: sym }
        );

        BizPilotCharts.renderDonut('bpInvoiceDonutChart', [
            { label: 'Paid', value: {{ (int)($invoiceStatusCounts['paid'] ?? 0) }}, color: '#059669' },
            { label: 'Partial', value: {{ (int)($invoiceStatusCounts['partial'] ?? 0) }}, color: '#B45309' },
            { label: 'Unpaid', value: {{ (int)($invoiceStatusCounts['unpaid'] ?? 0) }}, color: '#D97706' },
            { label: 'Overdue', value: {{ (int)($invoiceStatusCounts['overdue'] ?? 0) }}, color: '#DC2626' }
        ]);
    }
    renderCharts();

    document.querySelectorAll('[data-dash-tab]').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.dashTab;
            document.querySelectorAll('[data-dash-tab]').forEach(b => b.classList.toggle('active', b === btn));
            document.querySelectorAll('[data-dash-pane]').forEach(p => {
                p.classList.toggle('is-mobile-active', p.dataset.dashPane === target);
            });
            if (target === 'charts') setTimeout(renderCharts, 30);
        });
    });
});
</script>
@endpush
