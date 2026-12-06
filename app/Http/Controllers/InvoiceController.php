<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Services\PdfInvoiceService;
use App\Services\QueryFilterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = Invoice::with(['customer', 'sale']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('company', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        QueryFilterService::applySort($query, $request, ['id', 'invoice_number', 'issue_date', 'due_date', 'status', 'total_amount'], 'issue_date', 'desc');

        $invoices = $query->paginate(12)->withQueryString();

        $summary = [
            'total_billed' => (float) Invoice::where('status', '!=', 'cancelled')->sum('total_amount'),
            'total_paid' => (float) Invoice::where('status', '!=', 'cancelled')->sum('paid_amount'),
            'outstanding' => (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum(DB::raw('total_amount - paid_amount')),
            'overdue_count' => Invoice::where('status', 'overdue')->count(),
        ];

        return view('invoices.index', compact('invoices', 'summary'));
    }

    public function create(): View
    {
        $customers = Customer::where('status', 'active')->orderBy('name')->get();
        $products = Product::where('status', 'active')->orderBy('name')->get();
        $profile = BusinessProfile::current();

        return view('invoices.create', compact('customers', 'products', 'profile'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $invoice = DB::transaction(function () use ($data) {
            $subtotal = 0;
            foreach ($data['items'] as $line) {
                $subtotal += round((int) $line['quantity'] * (float) $line['unit_price'], 2);
            }

            $discount = min((float) ($data['discount_amount'] ?? 0), $subtotal);
            $taxable = max(0, $subtotal - $discount);
            $taxRate = (float) $data['tax_rate'];
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $total = round($taxable + $taxAmount, 2);

            $prefix = BusinessProfile::current()->invoice_prefix ?: 'INV-';
            $status = \Carbon\Carbon::parse($data['due_date'])->isPast() ? 'overdue' : 'unpaid';

            $invoice = Invoice::create([
                'invoice_number' => $prefix.date('Y').'-'.strtoupper(Str::random(5)),
                'customer_id' => $data['customer_id'],
                'user_id' => auth()->id(),
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'status' => $status,
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'paid_amount' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $line) {
                $qty = (int) $line['quantity'];
                $price = (float) $line['unit_price'];
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $line['product_id'] ?: null,
                    'description' => $line['description'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'total_price' => round($qty * $price, 2),
                ]);
            }

            ActivityLog::record('invoices', 'created', "Created invoice {$invoice->invoice_number} ({$total}).");

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_number} created.");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['customer', 'items', 'payments', 'sale']);
        $profile = BusinessProfile::current();

        return view('invoices.show', compact('invoice', 'profile'));
    }

    public function print(Invoice $invoice): View
    {
        $invoice->load(['customer', 'items', 'payments']);
        $profile = BusinessProfile::current();

        return view('invoices.print', compact('invoice', 'profile'));
    }

    public function downloadPdf(Invoice $invoice, PdfInvoiceService $pdfService): Response
    {
        $pdfBinary = $pdfService->generateInvoicePdf($invoice);
        ActivityLog::record('invoices', 'pdf_downloaded', "Downloaded PDF for invoice {$invoice->invoice_number}.");

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$invoice->invoice_number.'.pdf"',
            'Content-Length' => strlen($pdfBinary),
        ]);
    }

    public function updateStatus(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['draft', 'unpaid', 'overdue', 'cancelled'])],
        ]);

        $invoice->update(['status' => $data['status']]);
        ActivityLog::record('invoices', 'status_updated', "Invoice {$invoice->invoice_number} status set to {$data['status']}.");

        return back()->with('success', 'Invoice status updated.');
    }
}
