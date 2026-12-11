<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Services\PdfInvoiceService;
use App\Services\QueryFilterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = Customer::query()
            ->withSum(['sales as total_spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_amount')
            ->withCount('sales');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($segment = $request->query('segment')) {
            $query->where('segment', $segment);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        QueryFilterService::applySort($query, $request, ['id', 'name', 'company', 'segment', 'status', 'created_at'], 'created_at', 'desc');

        $customers = $query->paginate(12)->withQueryString();

        $summary = [
            'total' => Customer::count(),
            'active' => Customer::where('status', 'active')->count(),
            'vip' => Customer::where('segment', 'vip')->count(),
            'enterprise' => Customer::where('segment', 'enterprise')->count(),
        ];

        return view('customers.index', compact('customers', 'summary'));
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer(['status' => 'active', 'segment' => 'regular'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:150'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'state_code' => ['nullable', 'string', 'max:10'],
            'country' => ['nullable', 'string', 'max:80'],
            'segment' => ['required', Rule::in(Customer::SEGMENTS)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['credit_limit'] = $data['credit_limit'] ?? 0;
        $data['created_by'] = auth()->id();

        $customer = Customer::create($data);
        ActivityLog::record('customers', 'created', "Created customer {$customer->name}.");

        return redirect()->route('customers.show', $customer)->with('success', 'Customer added successfully.');
    }

    public function show(Customer $customer): View
    {
        $customer->load([
            'sales' => fn ($q) => $q->latest('sale_date')->limit(10),
            'invoices' => fn ($q) => $q->latest('issue_date')->limit(10),
            'payments' => fn ($q) => $q->latest('payment_date')->limit(10),
            'quotations' => fn ($q) => $q->latest('quote_date')->limit(10),
            'supportTickets' => fn ($q) => $q->latest()->limit(10),
            'inquiries' => fn ($q) => $q->latest()->limit(10),
            'tasks' => fn ($q) => $q->latest()->limit(10),
        ]);

        $lifetimeSpend = (float) $customer->sales()->where('status', '!=', 'cancelled')->sum('total_amount');
        $outstandingBalance = (float) $customer->invoices()
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->sum(DB::raw('total_amount - paid_amount'));
        $loyaltyPoints = (int) floor($lifetimeSpend / 100);

        return view('customers.show', compact('customer', 'lifetimeSpend', 'outstandingBalance', 'loyaltyPoints'));
    }

    public function downloadStatementPdf(Customer $customer, PdfInvoiceService $pdfService): Response
    {
        $pdfBinary = $pdfService->generateCustomerStatementPdf($customer);
        $safeSlug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', strtolower($customer->name)) ?: 'customer';
        $filename = "statement_{$safeSlug}_{$customer->id}.pdf";
        ActivityLog::record('customers', 'statement_pdf', "Downloaded account statement PDF for {$customer->name}.");

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Length' => strlen($pdfBinary),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:150'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('customers', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'state_code' => ['nullable', 'string', 'max:10'],
            'country' => ['nullable', 'string', 'max:80'],
            'segment' => ['required', Rule::in(Customer::SEGMENTS)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['credit_limit'] = $data['credit_limit'] ?? 0;
        $customer->update($data);
        ActivityLog::record('customers', 'updated', "Updated customer {$customer->name}.");

        return redirect()->route('customers.show', $customer)->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->sales()->exists() || $customer->invoices()->exists()) {
            return back()->with('error', 'Cannot delete a customer with existing sales or invoices. Mark them inactive instead.');
        }

        $name = $customer->name;
        $customer->delete();
        ActivityLog::record('customers', 'deleted', "Deleted customer {$name}.");

        return redirect()->route('customers.index')->with('success', 'Customer deleted.');
    }
}
