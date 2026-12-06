<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\QueryFilterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function index(Request $request): View
    {
        $paymentsQuery = Payment::with(['invoice', 'customer']);
        if ($search = trim((string) $request->query('q', ''))) {
            $paymentsQuery->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }
        if ($method = $request->query('method')) {
            $paymentsQuery->where('payment_method', $method);
        }
        QueryFilterService::applySort($paymentsQuery, $request, ['id', 'payment_number', 'amount', 'payment_date', 'payment_method'], 'payment_date', 'desc');
        $payments = $paymentsQuery->paginate(10, ['*'], 'payments_page')->withQueryString();

        $expensesQuery = Expense::query();
        if ($expCat = $request->query('expense_category')) {
            $expensesQuery->where('category', $expCat);
        }
        if ($search) {
            $expensesQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('vendor', 'like', "%{$search}%")
                    ->orWhere('expense_number', 'like', "%{$search}%");
            });
        }
        $expenses = $expensesQuery->latest('expense_date')->latest('id')->paginate(10, ['*'], 'expenses_page')->withQueryString();

        $totalRevenue = (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount');
        $totalCollected = (float) Payment::where('status', 'completed')->sum('amount');
        $totalExpenses = (float) Expense::sum('amount');
        $receivables = (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->sum(DB::raw('total_amount - paid_amount'));

        $openInvoices = Invoice::with('customer')
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->orderBy('due_date')
            ->get();

        $customers = Customer::orderBy('name')->get();

        $expenseBreakdown = Expense::select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        return view('finance.index', compact(
            'payments',
            'expenses',
            'totalRevenue',
            'totalCollected',
            'totalExpenses',
            'receivables',
            'openInvoices',
            'customers',
            'expenseBreakdown'
        ));
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'invoice_id' => ['nullable', 'exists:invoices,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', Rule::in(Payment::METHODS)],
            'payment_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($data) {
            $invoice = ! empty($data['invoice_id']) ? Invoice::lockForUpdate()->find($data['invoice_id']) : null;
            $customerId = $invoice?->customer_id ?? ($data['customer_id'] ?: null);

            $payment = Payment::create([
                'payment_number' => 'PAY-'.date('Y').'-'.strtoupper(Str::random(5)),
                'invoice_id' => $invoice?->id,
                'customer_id' => $customerId,
                'user_id' => auth()->id(),
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'payment_date' => $data['payment_date'],
                'reference' => $data['reference'] ?? null,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
            ]);

            if ($invoice) {
                $invoice->refreshPaymentStatus();
            }

            ActivityLog::record('finance', 'payment_recorded', "Recorded payment {$payment->payment_number} for {$payment->amount}.");
        });

        return back()->with('success', 'Payment recorded and ledger updated.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            'title' => ['required', 'string', 'max:150'],
            'vendor' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(Payment::METHODS)],
            'status' => ['required', Rule::in(['paid', 'pending'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $expense = Expense::create([
            ...$data,
            'expense_number' => 'EXP-'.date('Y').'-'.strtoupper(Str::random(5)),
            'user_id' => auth()->id(),
        ]);

        ActivityLog::record('finance', 'expense_created', "Recorded expense {$expense->expense_number}: {$expense->title} ({$expense->amount}).");

        return back()->with('success', "Expense {$expense->expense_number} recorded.");
    }

    public function destroyExpense(Expense $expense): RedirectResponse
    {
        $num = $expense->expense_number;
        $expense->delete();
        ActivityLog::record('finance', 'expense_deleted', "Deleted expense {$num}.");

        return back()->with('success', "Expense {$num} deleted.");
    }
}
