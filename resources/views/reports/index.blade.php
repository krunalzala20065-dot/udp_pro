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
        <a href="{{ route('reports.export', ['start_date' => $start, 'end_date' => $end, 'format' => 'pdf']) }}" class="bp-btn bp-btn-emerald">Export PDF</a>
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
    <div class="bp-kpi"><div><div class="bp-kpi-label">Period Revenue</div><div class="bp-kpi-val">{{ $sym }}{{ number_format($salesRevenue + ($otherIncome ?? 0), 2) }}</div><div class="bp-kpi-sub">{{ $ordersCount }} orders · Income: {{ $sym }}{{ number_format($otherIncome ?? 0, 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Period Expenses</div><div class="bp-kpi-val" style="color:var(--bp-rose);">{{ $sym }}{{ number_format($expensesTotal, 2) }}</div><div class="bp-kpi-sub">Purchases: {{ $sym }}{{ number_format($purchaseSpend ?? 0, 2) }}</div></div></div>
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

<div class="bp-card" style="margin-top:20px;">
    <div class="bp-card-head" style="flex-wrap:wrap;gap:10px;">
        <div>
            <h2 class="bp-card-title">GSTR-1 Outward Supplies Summary (GST Tax Register)</h2>
            <p style="font-size:12px;color:var(--bp-text-muted);margin:2px 0 0;">Intra-state CGST + SGST &amp; Inter-state IGST breakdown for issued invoices</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('reports.gst-export', ['start_date' => $start, 'end_date' => $end, 'format' => 'csv']) }}" class="bp-btn bp-btn-sm bp-btn-outline">Export GSTR-1 CSV</a>
            <a href="{{ route('reports.gst-export', ['start_date' => $start, 'end_date' => $end, 'format' => 'xlsx']) }}" class="bp-btn bp-btn-sm bp-btn-primary">Export GSTR-1 Excel (.xlsx)</a>
        </div>
    </div>
    <div class="bp-card-body" style="padding-bottom:10px;">
        <div class="bp-grid bp-grid-4" style="gap:12px;margin-bottom:14px;">
            <div style="padding:10px 12px;border-radius:10px;background:var(--bp-surface-alt);">
                <div style="font-size:11px;color:var(--bp-text-muted);font-weight:700;text-transform:uppercase;">Taxable Value</div>
                <div style="font-size:16px;font-weight:800;margin-top:2px;">{{ $sym }}{{ number_format($gstSummary['taxable_value'] ?? 0, 2) }}</div>
            </div>
            <div style="padding:10px 12px;border-radius:10px;background:var(--bp-surface-alt);">
                <div style="font-size:11px;color:var(--bp-text-muted);font-weight:700;text-transform:uppercase;">CGST + SGST</div>
                <div style="font-size:16px;font-weight:800;margin-top:2px;">{{ $sym }}{{ number_format(($gstSummary['cgst'] ?? 0) + ($gstSummary['sgst'] ?? 0), 2) }}</div>
            </div>
            <div style="padding:10px 12px;border-radius:10px;background:var(--bp-surface-alt);">
                <div style="font-size:11px;color:var(--bp-text-muted);font-weight:700;text-transform:uppercase;">IGST</div>
                <div style="font-size:16px;font-weight:800;margin-top:2px;">{{ $sym }}{{ number_format($gstSummary['igst'] ?? 0, 2) }}</div>
            </div>
            <div style="padding:10px 12px;border-radius:10px;background:var(--bp-surface-alt);">
                <div style="font-size:11px;color:var(--bp-text-muted);font-weight:700;text-transform:uppercase;">Total GST Output</div>
                <div style="font-size:16px;font-weight:800;color:var(--bp-primary);margin-top:2px;">{{ $sym }}{{ number_format($gstSummary['total_tax'] ?? 0, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th>Invoice #</th>
                <th>Date</th>
                <th>Customer &amp; GSTIN</th>
                <th>Place of Supply</th>
                <th>Supply Type</th>
                <th style="text-align:right;">Taxable</th>
                <th style="text-align:right;">CGST</th>
                <th style="text-align:right;">SGST</th>
                <th style="text-align:right;">IGST</th>
                <th style="text-align:right;">Total</th>
            </tr>
            </thead>
            <tbody>
            @forelse($gstInvoices as $inv)
                @php $taxable = max(0, (float)$inv->subtotal - (float)$inv->discount_amount); @endphp
                <tr>
                    <td><a href="{{ route('invoices.show', $inv) }}" style="font-weight:700;">{{ $inv->invoice_number }}</a></td>
                    <td>{{ $inv->issue_date?->format('M d, Y') }}</td>
                    <td>
                        <div style="font-weight:600;">{{ $inv->customer?->name ?? 'Walk-in' }}</div>
                        <div style="font-size:11px;color:var(--bp-text-muted);">{{ $inv->customer?->gstin ?: 'Unregistered / B2C' }}</div>
                    </td>
                    <td>{{ $inv->place_of_supply ?: $inv->customer?->state ?: '—' }}</td>
                    <td><span class="bp-badge {{ $inv->gst_type === 'inter_state' ? 'bp-badge-amber' : 'bp-badge-emerald' }}">{{ $inv->gst_type === 'inter_state' ? 'IGST (Inter)' : ($inv->gst_type === 'intra_state' ? 'CGST+SGST' : 'NO TAX') }}</span></td>
                    <td style="text-align:right;">{{ $sym }}{{ number_format($taxable, 2) }}</td>
                    <td style="text-align:right;">{{ $sym }}{{ number_format((float)$inv->cgst_amount, 2) }}</td>
                    <td style="text-align:right;">{{ $sym }}{{ number_format((float)$inv->sgst_amount, 2) }}</td>
                    <td style="text-align:right;">{{ $sym }}{{ number_format((float)$inv->igst_amount, 2) }}</td>
                    <td style="text-align:right;font-weight:700;">{{ $sym }}{{ number_format((float)$inv->total_amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center;color:var(--bp-text-muted);padding:20px;">No invoices recorded in selected period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Overdue Due-Aging Report & 1-Click Bulk Reminders -->
<div class="bp-card" style="margin-top:20px;">
    <div class="bp-card-head">
        <div>
            <h2 class="bp-card-title">Overdue Due-Aging Report &amp; Bulk Reminders</h2>
            <div style="font-size:12px;color:var(--bp-text-muted);">Customer receivables grouped by overdue bucket with 1-click Statement PDF &amp; WhatsApp/Email reminders</div>
        </div>
        @if(($overdueCustomerAccounts ?? collect())->isNotEmpty())
            <form method="POST" action="{{ route('reports.overdue-reminders') }}" onsubmit="return confirm('Send overdue reminder alerts via Email & WhatsApp to all overdue customers?')">
                @csrf
                <button type="submit" class="bp-btn bp-btn-sm bp-btn-primary">📣 Send Bulk Overdue Reminders ({{ $overdueCustomerAccounts->count() }})</button>
            </form>
        @endif
    </div>
    <div class="bp-card-body" style="padding:14px 20px;">
        <div class="bp-grid bp-grid-4" style="gap:10px;">
            <div style="padding:10px 12px;border-radius:10px;background:var(--bp-surface-alt);">
                <div style="font-size:11px;color:var(--bp-text-muted);font-weight:700;text-transform:uppercase;">Current (Not Due)</div>
                <div style="font-size:16px;font-weight:800;margin-top:2px;">{{ $sym }}{{ number_format($agingBuckets['current'] ?? 0, 2) }}</div>
            </div>
            <div style="padding:10px 12px;border-radius:10px;background:var(--bp-amber-soft);">
                <div style="font-size:11px;color:var(--bp-amber);font-weight:700;text-transform:uppercase;">1–30 Days Overdue</div>
                <div style="font-size:16px;font-weight:800;color:var(--bp-amber);margin-top:2px;">{{ $sym }}{{ number_format($agingBuckets['days_1_30'] ?? 0, 2) }}</div>
            </div>
            <div style="padding:10px 12px;border-radius:10px;background:var(--bp-rose-soft);">
                <div style="font-size:11px;color:var(--bp-rose);font-weight:700;text-transform:uppercase;">31–60 Days Overdue</div>
                <div style="font-size:16px;font-weight:800;color:var(--bp-rose);margin-top:2px;">{{ $sym }}{{ number_format($agingBuckets['days_31_60'] ?? 0, 2) }}</div>
            </div>
            <div style="padding:10px 12px;border-radius:10px;background:var(--bp-rose-soft);border:1px solid rgba(220,38,38,0.25);">
                <div style="font-size:11px;color:var(--bp-rose);font-weight:700;text-transform:uppercase;">61+ Days Overdue</div>
                <div style="font-size:16px;font-weight:800;color:var(--bp-rose);margin-top:2px;">{{ $sym }}{{ number_format($agingBuckets['days_61_plus'] ?? 0, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead>
            <tr>
                <th>Customer</th>
                <th>Contact</th>
                <th>Overdue Invoices</th>
                <th>Aging Bucket</th>
                <th style="text-align:right;">Overdue Amount</th>
                <th style="text-align:right;">Quick Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse(($overdueCustomerAccounts ?? collect()) as $row)
                @php $oc = $row['customer']; @endphp
                <tr>
                    <td>
                        <a href="{{ route('customers.show', $oc) }}" style="font-weight:700;">{{ $oc->name }}</a>
                        <div style="font-size:11.5px;color:var(--bp-text-muted);">{{ $oc->company ?: 'Individual' }}</div>
                    </td>
                    <td style="font-size:12.5px;">
                        <div>{{ $oc->email ?: '—' }}</div>
                        <div style="color:var(--bp-text-muted);">{{ $oc->phone ?: '' }}</div>
                    </td>
                    <td>{{ $row['invoices_count'] }} ({{ implode(', ', array_slice($row['invoice_numbers'], 0, 3)) }})</td>
                    <td><span class="bp-badge {{ $row['max_days_overdue'] > 30 ? 'bp-badge-rose' : 'bp-badge-amber' }}">{{ $row['bucket_label'] }} ({{ $row['max_days_overdue'] }}d)</span></td>
                    <td style="text-align:right;font-weight:800;color:var(--bp-rose);">{{ $sym }}{{ number_format($row['overdue_amount'], 2) }}</td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a href="{{ route('customers.statement-pdf', $oc) }}" class="bp-btn bp-btn-sm bp-btn-emerald">📄 Statement PDF</a>
                        @if($row['wa_link'])
                            <a href="{{ $row['wa_link'] }}" target="_blank" class="bp-btn bp-btn-sm bp-btn-outline">WhatsApp</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;color:var(--bp-text-muted);padding:20px;">No overdue receivables right now.</td></tr>
            @endforelse
            </tbody>
        </table>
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
        { nameA: 'Revenue', nameB: 'Expenses', colorA: '#B45309', colorB: '#71717A', prefix: sym }
    );

    const palette = ['#B45309', '#059669', '#D97706', '#52525B', '#DC2626', '#9A3412', '#71717A'];
    const expItems = @json($expenseByCategory->values()).map((row, idx) => ({
        label: row.category.charAt(0).toUpperCase() + row.category.slice(1),
        value: Number(row.total),
        color: palette[idx % palette.length]
    }));
    BizPilotCharts.renderDonut('bpExpenseDonut', expItems);
});
</script>
@endpush
