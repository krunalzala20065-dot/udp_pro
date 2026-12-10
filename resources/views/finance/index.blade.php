@extends('layouts.app')
@section('title', 'Finance & Payments')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Finance & Payment Management</h1>
        <p class="bp-page-sub">Track cash inflows, receivables, operating expenses, and net profit</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button type="button" data-modal-open="bpPaymentModal" class="bp-btn bp-btn-emerald">+ Record Payment</button>
        <button type="button" data-modal-open="bpIncomeModal" class="bp-btn bp-btn-soft">+ Log Income</button>
        <button type="button" data-modal-open="bpExpenseModal" class="bp-btn bp-btn-primary">+ Log Expense</button>
    </div>
</div>

<div class="bp-grid bp-grid-4" style="margin-bottom:20px;">
    <div class="bp-kpi"><div><div class="bp-kpi-label">Gross Revenue</div><div class="bp-kpi-val">{{ $sym }}{{ number_format($totalRevenue, 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Cash Collected</div><div class="bp-kpi-val" style="color:var(--bp-emerald);">{{ $sym }}{{ number_format($totalCollected, 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Open Receivables</div><div class="bp-kpi-val" style="color:var(--bp-amber);">{{ $sym }}{{ number_format($receivables, 2) }}</div></div></div>
    <div class="bp-kpi"><div><div class="bp-kpi-label">Total Expenses</div><div class="bp-kpi-val" style="color:var(--bp-rose);">{{ $sym }}{{ number_format($totalExpenses, 2) }}</div></div></div>
</div>

<div class="bp-grid bp-grid-2">
    <!-- Payments Ledger -->
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Customer Payments</h2>
            <form method="GET" action="{{ route('finance.index') }}" style="display:flex;gap:6px;">
                <select name="method" class="bp-select" style="padding:5px 8px;font-size:12px;" onchange="this.form.submit()">
                    <option value="">All Methods</option>
                    @foreach(\App\Models\Payment::METHODS as $m)
                        <option value="{{ $m }}" @selected(request('method') === $m)>{{ strtoupper(str_replace('_', ' ', $m)) }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead>
                <tr>
                    <th><x-sort-link column="payment_number" label="Payment #" /></th>
                    <th>Customer / Invoice</th>
                    <th><x-sort-link column="payment_date" label="Date" /></th>
                    <th style="text-align:right;"><x-sort-link column="amount" label="Amount" /></th>
                </tr>
                </thead>
                <tbody>
                @forelse($payments as $pay)
                    <tr>
                        <td>
                            <div style="font-weight:700;">{{ $pay->payment_number }}</div>
                            <span class="bp-badge bp-badge-slate">{{ str_replace('_', ' ', $pay->payment_method) }}</span>
                        </td>
                        <td>
                            <div style="font-weight:600;">{{ $pay->customer?->name ?? 'General' }}</div>
                            @if($pay->invoice)
                                <a href="{{ route('invoices.show', $pay->invoice) }}" style="font-size:12px;">{{ $pay->invoice->invoice_number }}</a>
                            @endif
                        </td>
                        <td>{{ $pay->payment_date?->format('M d, Y') }}</td>
                        <td style="text-align:right;font-weight:700;color:var(--bp-emerald);">{{ $sym }}{{ number_format((float)$pay->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No payments recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $payments->links() }}
    </div>

    <!-- Expenses Ledger -->
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Operating Expenses</h2>
            <a href="{{ route('data-transfer.export', ['entity' => 'expenses', 'format' => 'csv']) }}" class="bp-btn bp-btn-sm bp-btn-outline">Export CSV</a>
        </div>
        <div class="bp-table-wrap">
            <table class="bp-table">
                <thead><tr><th>Expense</th><th>Category</th><th>Date</th><th style="text-align:right;">Amount</th><th></th></tr></thead>
                <tbody>
                @forelse($expenses as $exp)
                    <tr>
                        <td>
                            <div style="font-weight:600;">{{ $exp->title }}</div>
                            <div style="font-size:12px;color:var(--bp-text-muted);">{{ $exp->expense_number }} · {{ $exp->vendor ?: 'Vendor' }}</div>
                        </td>
                        <td><span class="bp-badge bp-badge-amber">{{ $exp->category }}</span></td>
                        <td>{{ $exp->expense_date?->format('M d, Y') }}</td>
                        <td style="text-align:right;font-weight:700;color:var(--bp-rose);">{{ $sym }}{{ number_format((float)$exp->amount, 2) }}</td>
                        <td style="text-align:right;">
                            @if(auth()->user()->hasRole('admin', 'manager'))
                                <form method="POST" action="{{ route('finance.expenses.destroy', $exp) }}" onsubmit="return confirm('Delete expense?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="color:var(--bp-rose);">×</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No expenses logged.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $expenses->links() }}
    </div>
</div>

<!-- Record Payment Modal -->
<div id="bpPaymentModal" class="bp-modal-backdrop">
    <div class="bp-modal">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Record Customer Payment</h2>
            <button type="button" data-modal-close style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" action="{{ route('finance.payments.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field">
                <label class="bp-label">Link Open Invoice (Optional)</label>
                <select name="invoice_id" class="bp-select">
                    <option value="">Direct Payment (No Invoice)</option>
                    @foreach($openInvoices as $inv)
                        <option value="{{ $inv->id }}">{{ $inv->invoice_number }} · {{ $inv->customer?->name }} (Due: {{ $sym }}{{ number_format($inv->balanceDue(), 2) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="bp-field">
                <label class="bp-label">Customer (if no invoice)</label>
                <select name="customer_id" class="bp-select">
                    <option value="">Select customer...</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Amount ({{ $sym }}) *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Payment Date *</label>
                    <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" class="bp-input" required>
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Method *</label>
                    <select name="payment_method" class="bp-select">
                        @foreach(\App\Models\Payment::METHODS as $m)
                            <option value="{{ $m }}">{{ strtoupper(str_replace('_', ' ', $m)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Reference</label>
                    <input type="text" name="reference" class="bp-input">
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
                <button type="button" data-modal-close class="bp-btn bp-btn-outline">Cancel</button>
                <button type="submit" class="bp-btn bp-btn-emerald">Save Payment</button>
            </div>
        </form>
    </div>
</div>

<!-- Log Expense Modal -->
<div id="bpExpenseModal" class="bp-modal-backdrop">
    <div class="bp-modal">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Log Business Expense</h2>
            <button type="button" data-modal-close style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" action="{{ route('finance.expenses.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field">
                <label class="bp-label">Expense Title *</label>
                <input type="text" name="title" placeholder="e.g. AWS Cloud Hosting" class="bp-input" required>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Category *</label>
                    <select name="category" class="bp-select">
                        @foreach(\App\Models\Expense::CATEGORIES as $cat)
                            <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Vendor</label>
                    <input type="text" name="vendor" class="bp-input">
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Amount ({{ $sym }}) *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Date *</label>
                    <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" class="bp-input" required>
                </div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Payment Method *</label>
                    <select name="payment_method" class="bp-select">
                        @foreach(\App\Models\Payment::METHODS as $m)
                            <option value="{{ $m }}">{{ strtoupper(str_replace('_', ' ', $m)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Status *</label>
                    <select name="status" class="bp-select">
                        <option value="paid">Paid</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
                <button type="button" data-modal-close class="bp-btn bp-btn-outline">Cancel</button>
                <button type="submit" class="bp-btn bp-btn-primary">Record Expense</button>
            </div>
        </form>
    </div>
</div>

<!-- Other Income Ledger -->
<div class="bp-card" style="margin-top:20px;">
    <div class="bp-card-head">
        <h2 class="bp-card-title">Other Business Income (Consulting, Services & Miscellaneous)</h2>
        <span class="bp-badge bp-badge-emerald">Total: {{ $sym }}{{ number_format($otherIncome ?? 0, 2) }}</span>
    </div>
    <div class="bp-table-wrap">
        <table class="bp-table">
            <thead><tr><th>Income</th><th>Category</th><th>Source</th><th>Date</th><th style="text-align:right;">Amount</th><th></th></tr></thead>
            <tbody>
            @forelse(($incomes ?? collect()) as $inc)
                <tr>
                    <td>
                        <div style="font-weight:600;">{{ $inc->title }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $inc->income_number }} · {{ str_replace('_', ' ', $inc->payment_method) }}</div>
                    </td>
                    <td><span class="bp-badge bp-badge-indigo">{{ $inc->category }}</span></td>
                    <td>{{ $inc->source ?: 'Client' }}</td>
                    <td>{{ $inc->income_date?->format('M d, Y') }}</td>
                    <td style="text-align:right;font-weight:700;color:var(--bp-emerald);">{{ $sym }}{{ number_format((float)$inc->amount, 2) }}</td>
                    <td style="text-align:right;">
                        @if(auth()->user()->hasRole('admin', 'manager'))
                            <form method="POST" action="{{ route('finance.incomes.destroy', $inc) }}" onsubmit="return confirm('Delete income entry?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline" style="color:var(--bp-rose);">×</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--bp-text-muted);">No additional income entries logged yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if(method_exists($incomes ?? null, 'links')) {{ $incomes->links() }} @endif
</div>

<!-- Log Income Modal -->
<div id="bpIncomeModal" class="bp-modal-backdrop">
    <div class="bp-modal">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Log Business Income</h2>
            <button type="button" data-modal-close style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" action="{{ route('finance.incomes.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="bp-field"><label class="bp-label">Income Title *</label><input type="text" name="title" placeholder="e.g. ERP Implementation Retainer" class="bp-input" required></div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Category *</label>
                    <select name="category" class="bp-select">
                        @foreach(\App\Models\Income::CATEGORIES as $cat)
                            <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bp-field"><label class="bp-label">Source / Client</label><input type="text" name="source" class="bp-input"></div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field"><label class="bp-label">Amount ({{ $sym }}) *</label><input type="number" step="0.01" min="0.01" name="amount" class="bp-input" required></div>
                <div class="bp-field"><label class="bp-label">Date *</label><input type="date" name="income_date" value="{{ date('Y-m-d') }}" class="bp-input" required></div>
            </div>
            <div class="bp-form-grid">
                <div class="bp-field">
                    <label class="bp-label">Payment Method *</label>
                    <select name="payment_method" class="bp-select">
                        @foreach(\App\Models\Payment::METHODS as $m)
                            <option value="{{ $m }}">{{ strtoupper(str_replace('_', ' ', $m)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Status *</label>
                    <select name="status" class="bp-select">
                        <option value="received">Received</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:4px;">
                <button type="button" data-modal-close class="bp-btn bp-btn-outline">Cancel</button>
                <button type="submit" class="bp-btn bp-btn-emerald">Record Income</button>
            </div>
        </form>
    </div>
</div>
@endsection
