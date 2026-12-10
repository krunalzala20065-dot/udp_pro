<?php

namespace App\Http\Controllers;

use App\Mail\CustomerUpdateMail;
use App\Mail\InvoiceMail;
use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Services\GstCalculatorService;
use App\Services\MessagingService;
use App\Services\PdfInvoiceService;
use App\Services\QrCodeGenerator;
use App\Services\QueryFilterService;
use App\Services\UpiPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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
            'place_of_supply' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.hsn_sac' => ['nullable', 'string', 'max:20'],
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

            $profile = BusinessProfile::current();
            $customer = Customer::find($data['customer_id']);
            $gst = GstCalculatorService::splitTax($taxAmount, $profile, $customer, $data['place_of_supply'] ?? null);

            $prefix = $profile->invoice_prefix ?: 'INV-';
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
                'gst_type' => $gst['gst_type'],
                'cgst_amount' => $gst['cgst_amount'],
                'sgst_amount' => $gst['sgst_amount'],
                'igst_amount' => $gst['igst_amount'],
                'place_of_supply' => $gst['place_of_supply'],
                'discount_amount' => $discount,
                'total_amount' => $total,
                'paid_amount' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $line) {
                $qty = (int) $line['quantity'];
                $price = (float) $line['unit_price'];
                $lineTotal = round($qty * $price, 2);
                $prod = ! empty($line['product_id']) ? Product::find($line['product_id']) : null;
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => ! empty($line['product_id']) ? $line['product_id'] : null,
                    'description' => $line['description'],
                    'hsn_sac' => ($line['hsn_sac'] ?? null) ?: $prod?->hsn_sac,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'gst_rate' => $taxRate,
                    'tax_amount' => round($lineTotal * ($taxRate / 100), 2),
                    'total_price' => $lineTotal,
                ]);
            }

            ActivityLog::record('invoices', 'created', "Created invoice {$invoice->invoice_number} ({$total}).");

            return $invoice;
        });

        $invoice->load('customer');
        $cust = $invoice->customer ?: ($invoice->customer_id ? Customer::withoutGlobalScope('business')->find($invoice->customer_id) : null);
        $profile = BusinessProfile::current();
        $sym = $profile->currency_symbol ?: '₹';
        $payUrl = route('pay.show', $invoice->ensurePaymentToken());
        MessagingService::dispatchEmailEvent(
            'invoices',
            $cust?->email,
            new CustomerUpdateMail(
                "New Invoice {$invoice->invoice_number} from {$profile->business_name}",
                "Invoice {$invoice->invoice_number}",
                $cust?->name ?: 'Customer',
                "A new invoice ({$invoice->invoice_number}) has been issued by {$profile->business_name}.\nTotal Amount: {$sym}".number_format((float) $invoice->total_amount, 2)."\nDue Date: ".($invoice->due_date?->format('d M Y') ?? 'On Receipt'),
                'Pay Online via UPI / Download PDF',
                $payUrl,
                $profile
            ),
            "New invoice email ({$invoice->invoice_number})",
            $profile
        );
        MessagingService::dispatchWhatsAppEvent(
            'invoices',
            $cust?->phone,
            "New Invoice {$invoice->invoice_number} from {$profile->business_name}\nAmount: {$sym}".number_format((float) $invoice->total_amount, 2)."\nDue: ".($invoice->due_date?->format('d M Y') ?? 'On Receipt')."\nPay online: {$payUrl}",
            $cust?->email,
            $invoice->customer_id,
            $profile
        );

        return redirect()->route('invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_number} created.");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['customer', 'items', 'payments', 'sale']);
        $profile = BusinessProfile::current();
        $token = $invoice->ensurePaymentToken();
        $payUrl = route('pay.show', $token);
        $upiUri = UpiPaymentService::buildUpiUri($invoice, $profile);
        $qrSvg = QrCodeGenerator::svg(UpiPaymentService::qrPayloadForInvoice($invoice, $profile, $payUrl), 170);
        $whatsappUrl = UpiPaymentService::whatsappInvoiceUrl($invoice, $profile, $payUrl);

        return view('invoices.show', compact('invoice', 'profile', 'payUrl', 'upiUri', 'qrSvg', 'whatsappUrl'));
    }

    public function print(Invoice $invoice): View
    {
        $invoice->load(['customer', 'items', 'payments']);
        $profile = BusinessProfile::current();
        $token = $invoice->ensurePaymentToken();
        $payUrl = route('pay.show', $token);
        $upiUri = UpiPaymentService::buildUpiUri($invoice, $profile);
        $qrSvg = $upiUri ? QrCodeGenerator::svg($upiUri, 120) : null;

        return view('invoices.print', compact('invoice', 'profile', 'payUrl', 'upiUri', 'qrSvg'));
    }

    public function sendEmail(Invoice $invoice, PdfInvoiceService $pdfService): RedirectResponse
    {
        $invoice->load(['customer', 'items']);
        $recipient = trim((string) ($invoice->customer?->email ?? ''));
        if ($recipient === '') {
            return back()->with('error', 'Customer email address is missing. Add an email on the customer profile first.');
        }

        $profile = BusinessProfile::current();
        $payUrl = route('pay.show', $invoice->ensurePaymentToken());
        $pdfBinary = $pdfService->generateInvoicePdf($invoice);

        $res = MessagingService::sendMailable(
            $recipient,
            new InvoiceMail($invoice, $profile, $payUrl, $pdfBinary),
            "Tax Invoice {$invoice->invoice_number}"
        );
        if (! $res['ok']) {
            return back()->with('error', 'Failed to send invoice email: '.$res['message']);
        }

        $invoice->update(['emailed_at' => now()]);
        ActivityLog::record('invoices', 'emailed', "Emailed Tax Invoice {$invoice->invoice_number} PDF & payment link to {$recipient}.");

        return back()->with('success', "Invoice PDF & payment link sent to {$recipient}.");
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
