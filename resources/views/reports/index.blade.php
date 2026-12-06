@extends('layouts.app')
@section('title', 'Reports & Analytics')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Reports & Business Analytics</h1>
        <p class="bp-page-sub">Period financial performance, top revenue drivers, and inventory valuation</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('reports.export', ['start_date' => $start, 'end_date' => $end, 'format' => 'csv']) }}" class="bp-btn bp-btn-outline">Export CSV</a>
        <a href="{{ route('reports.export', ['start_date' => $start, 'end_date' => $end, 'format' => 'xlsx']) }}" class="bp-btn bp-btn-primary">Export Excel (.xlsx)</a>
    </div>
</div>

<div class="bp-card" style="margin-bottom:18px;">
    <form method="GET" action="{{ route('reports.index') }}" class="bp-filter-bar">
        <label class="bp-label">From</label>
        <input type="date" name="start_date" value="{{ $start }}" class="bp-input" style="max-width:165px;">
        <label class="bp-label">To</label>
        <input type="date" name="end_date" value="{{ $end }}" class="bp-input" style="max-width:165px;">
        <button type="submit" class="bp-btn bp-btn-primary">Apply Date Range</button>
    </form>
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Period Revenue</div><div class="bp-kpi-val">{{ $sym }}{{ number_format($salesRevenue, 2) }}</div><div class="bp-kpi-sub">{{ $ordersCount }} active order(s)</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Period Expenses</div><div class="bp-kpi-val" style="color:var(--bp-rose);">{{ $sym }}{{ number_format($expensesTotal, 2) }}</div><div class="bp-kpi-sub">Cash collected: {{ $sym }}{{ number_format($paymentsCollected, 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Period Net Profit</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $sym }}{{ number_format($netProfit, 2) }}</div><div class="bp-kpi-sub">Margin: {{ $profitMargin }}%</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Inventory Valuation</div><div class="bp-kpi-val">{{ $sym }}{{ number_format($inventoryValuation, 2) }}</div><div class="bp-kpi-sub">Retail value: {{ $sym }}{{ number_format($potentialRetail, 2) }}</div></div></div>
</div>

<div class="bp-grid bp-grid-sidebar" style="margin-bottom:20px;">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Monthly Revenue vs Expenses</h2></div>
        <div class="bp-card-body"><div id="bpReportTrendChart"></div></div>
    </div>
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Expense Breakdown by Category</h2></div>
        <div class="bp-card-body"><div id="bpExpenseDonut"></div></div>
    </div>
</div>

<div class="bp-grid bp-grid-2">
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Top Selling Products</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Product</th><th>Units Sold</th><th style="text-align:right;">Revenue</th></tr></thead>
                <tbody>
                @forelse($topProducts as $tp)
                    <tr>
                        <td style="font-weight:600;">{{ $tp->product_name }}</td>
                        <td>{{ $tp->total_qty }}</td>
                        <td style="text-align:right;font-weight:700;">{{ $sym }}{{ number_format((float)$tp->total_revenue, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;color:var(--bp-text-muted);padding:20px;">No sales in selected period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Top Customers by Period Spend</h2></div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Customer</th><th>Segment</th><th style="text-align:right;">Total Spend</th></tr></thead>
                <tbody>
                @forelse($topCustomers as $tc)
                    <tr>
                        <td><a href="{{ route('customers.show', $tc) }}" style="font-weight:600;">{{ $tc->name }}</a></td>
                        <td><span class="bp-badge bp-badge-indigo">{{ strtoupper($tc->segment) }}</span></td>
                        <td style="text-align:right;font-weight:700;">{{ $sym }}{{ number_format((float)$tc->period_spend, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;color:var(--bp-text-muted);padding:20px;">No customer purchases in selected period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const sym = @json($sym);
    BizPilotCharts.renderBarComparison(
        'bpReportTrendChart',
        @json($monthlyLabels),
        @json($monthlyRevenue),
        @json($monthlyExpense),
        { nameA: 'Revenue', nameB: 'Expenses', prefix: sym }
    );

    const palette = ['#4f46e5', '#059669', '#d97706', '#0284c7', '#dc2626', '#7c3aed', '#64748b'];
    const expItems = @json($expenseByCategory->values()).map((row, idx) => ({
        label: row.category.charAt(0).toUpperCase() + row.category.slice(1),
        value: Number(row.total),
        color: palette[idx % palette.length]
    }));
    BizPilotCharts.renderDonut('bpExpenseDonut', expItems);
});
</script>
@endpush
