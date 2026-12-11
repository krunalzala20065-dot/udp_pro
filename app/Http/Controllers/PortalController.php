<?php

namespace App\Http\Controllers;

use App\Mail\CustomerUpdateMail;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\BusinessProfile;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\SupportTicket;
use App\Services\GstCalculatorService;
use App\Services\MessagingService;
use App\Services\PdfInvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function index(Request $request): View
    {
        $profile = BusinessProfile::current();
        $query = Product::where('status', 'active')->where('stock_quantity', '>', 0);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($cat = $request->query('category')) {
            $query->where('category', $cat);
        }

        if (Schema::hasTable('product_reviews')) {
            $query->with(['approvedReviews' => fn ($q) => $q->limit(8)])
                ->withCount(['reviews as approved_reviews_count' => fn ($q) => $q->where('is_approved', true)])
                ->withAvg(['reviews as approved_rating_avg' => fn ($q) => $q->where('is_approved', true)], 'rating');
        }

        $products = $query->orderBy('name')->get();
        $categories = Product::where('status', 'active')->select('category')->distinct()->orderBy('category')->pluck('category');

        $announcements = Schema::hasTable('announcements')
            ? Announcement::where('is_active', true)->whereIn('target', ['portal', 'both'])->latest()->limit(3)->get()
            : collect();

        $activeCoupons = Schema::hasTable('coupons')
            ? Coupon::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()->toDateString()))
                ->latest()
                ->limit(4)
                ->get()
            : collect();

        return view('portal.index', compact('profile', 'products', 'categories', 'announcements', 'activeCoupons'));
    }

    public function checkCoupon(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->query('code', '')));
        $subtotal = (float) $request->query('subtotal', 0);

        if ($code === '' || ! Schema::hasTable('coupons')) {
            return response()->json(['valid' => false, 'discount' => 0, 'message' => 'Enter a promo code.']);
        }

        $coupon = Coupon::where('code', $code)->first();
        if (! $coupon) {
            return response()->json(['valid' => false, 'discount' => 0, 'message' => 'Invalid promo code.']);
        }

        $check = $coupon->validateForSubtotal($subtotal);
        if (! $check['valid']) {
            return response()->json(['valid' => false, 'discount' => 0, 'message' => $check['message']]);
        }

        $discount = $coupon->calculateDiscount($subtotal);

        return response()->json([
            'valid' => true,
            'discount' => $discount,
            'code' => $coupon->code,
            'message' => $check['message'],
        ]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0'],
        ]);

        $selected = collect($data['quantities'])
            ->map(fn ($q) => (int) $q)
            ->filter(fn ($q) => $q > 0);

        if ($selected->isEmpty()) {
            throw ValidationException::withMessages([
                'quantities' => 'Please select quantity (>= 1) for at least one product or service.',
            ]);
        }

        $profile = BusinessProfile::current();

        $invoice = DB::transaction(function () use ($data, $selected, $profile) {
            $customer = Customer::where('email', $data['email'])->first();
            if (! $customer) {
                $customer = Customer::create([
                    'name' => $data['name'],
                    'company' => $data['company'] ?? null,
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'address' => $data['address'] ?? null,
                    'city' => $data['city'] ?? null,
                    'country' => $profile->country ?: 'India',
                    'segment' => 'regular',
                    'status' => 'active',
                    'created_by' => auth()->id(),
                ]);
            }

            $subtotal = 0;
            $prepared = [];

            foreach ($selected as $productId => $qty) {
                $product = Product::where('status', 'active')->lockForUpdate()->findOrFail($productId);
                if ($product->stock_quantity < $qty) {
                    throw ValidationException::withMessages([
                        'quantities' => "Only {$product->stock_quantity} unit(s) available for {$product->name}.",
                    ]);
                }

                $unitPrice = (float) $product->selling_price;
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;
                $prepared[] = compact('product', 'qty', 'unitPrice', 'lineTotal');
            }

            $discountAmount = 0.0;
            $couponCode = strtoupper(trim((string) ($data['coupon_code'] ?? '')));
            if ($couponCode !== '' && Schema::hasTable('coupons')) {
                $coupon = Coupon::where('code', $couponCode)->lockForUpdate()->first();
                if (! $coupon) {
                    throw ValidationException::withMessages(['coupon_code' => 'Invalid promo coupon code.']);
                }
                $check = $coupon->validateForSubtotal($subtotal);
                if (! $check['valid']) {
                    throw ValidationException::withMessages(['coupon_code' => $check['message']]);
                }
                $discountAmount = $coupon->calculateDiscount($subtotal);
                $coupon->increment('used_count');
            }

            $taxable = max(0, $subtotal - $discountAmount);
            $taxRate = (float) ($profile->default_tax_rate ?? 18.00);
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $totalAmount = round($taxable + $taxAmount, 2);
            $gst = GstCalculatorService::splitTax($taxAmount, $profile, $customer);

            $orderNotes = ($data['notes'] ?? null) ?: 'Placed via User Self-Service Portal';
            if ($couponCode !== '' && $discountAmount > 0) {
                $orderNotes .= " [Coupon: {$couponCode}]";
            }

            $sale = Sale::create([
                'sale_number' => 'SAL-'.date('Y').'-'.strtoupper(Str::random(5)),
                'customer_id' => $customer->id,
                'user_id' => auth()->id(),
                'sale_date' => now()->toDateString(),
                'status' => 'pending',
                'fulfillment_status' => 'placed',
                'estimated_delivery_date' => now()->addDays(4)->toDateString(),
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'gst_type' => $gst['gst_type'],
                'cgst_amount' => $gst['cgst_amount'],
                'sgst_amount' => $gst['sgst_amount'],
                'igst_amount' => $gst['igst_amount'],
                'place_of_supply' => $gst['place_of_supply'],
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'notes' => $orderNotes,
            ]);

            $prefix = $profile->invoice_prefix ?: 'INV-';
            $invoice = Invoice::create([
                'invoice_number' => $prefix.date('Y').'-'.strtoupper(Str::random(5)),
                'sale_id' => $sale->id,
                'customer_id' => $customer->id,
                'user_id' => auth()->id(),
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(14)->toDateString(),
                'status' => 'unpaid',
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'gst_type' => $gst['gst_type'],
                'cgst_amount' => $gst['cgst_amount'],
                'sgst_amount' => $gst['sgst_amount'],
                'igst_amount' => $gst['igst_amount'],
                'place_of_supply' => $gst['place_of_supply'],
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'notes' => $profile->invoice_footer_notes ?: 'Self-service portal order.',
            ]);

            foreach ($prepared as $item) {
                /** @var Product $product */
                $product = $item['product'];
                $prev = $product->stock_quantity;
                $new = $prev - $item['qty'];
                $product->update(['stock_quantity' => $new]);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'hsn_sac' => $product->hsn_sac,
                    'quantity' => $item['qty'],
                    'unit_price' => $item['unitPrice'],
                    'total_price' => $item['lineTotal'],
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $product->id,
                    'description' => $product->name,
                    'hsn_sac' => $product->hsn_sac,
                    'quantity' => $item['qty'],
                    'unit_price' => $item['unitPrice'],
                    'gst_rate' => $taxRate,
                    'tax_amount' => round($item['lineTotal'] * ($taxRate / 100), 2),
                    'total_price' => $item['lineTotal'],
                ]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'type' => 'out',
                    'quantity' => $item['qty'],
                    'previous_stock' => $prev,
                    'new_stock' => $new,
                    'reference' => $sale->sale_number,
                    'notes' => 'User Portal self-service order',
                ]);
            }

            ActivityLog::record('portal', 'self_service_order', "Portal order {$sale->sale_number} placed by {$customer->email} ({$totalAmount}).");

            return $invoice;
        });

        $invoice->load(['customer', 'sale']);
        $sym = $profile->currency_symbol ?: '₹';
        $payUrl = route('pay.show', $invoice->ensurePaymentToken());
        MessagingService::dispatchEmailEvent(
            'orders',
            $data['email'] ?? $invoice->customer?->email,
            new CustomerUpdateMail(
                "Order Confirmed ({$invoice->invoice_number}) · {$profile->business_name}",
                "Order Confirmation · {$invoice->invoice_number}",
                $data['name'] ?? ($invoice->customer?->name ?: 'Customer'),
                "Thank you for placing your order with {$profile->business_name}.\nInvoice: {$invoice->invoice_number}\nTotal Amount: {$sym}".number_format((float) $invoice->total_amount, 2)."\nDue Date: ".($invoice->due_date?->format('d M Y') ?? 'On Receipt'),
                'Pay Online / View Invoice',
                $payUrl,
                $profile
            ),
            "Portal order confirmation email ({$invoice->invoice_number})",
            $profile
        );
        MessagingService::dispatchWhatsAppEvent(
            'orders',
            $data['phone'] ?? $invoice->customer?->phone,
            "Thank you for your order with {$profile->business_name}!\nInvoice: {$invoice->invoice_number}\nTotal: {$sym}".number_format((float) $invoice->total_amount, 2)."\nPay via UPI/QR: {$payUrl}",
            $data['email'] ?? $invoice->customer?->email,
            $invoice->customer_id,
            $profile
        );

        if ($request->boolean('from_user_panel') && auth()->check()) {
            return redirect()->route('user.orders')
                ->with('success', "Order placed successfully! Invoice {$invoice->invoice_number} is now in your Orders.");
        }

        return redirect()->route('portal.lookup', [
            'invoice_number' => $invoice->invoice_number,
            'email' => $data['email'],
        ])->with('success', "Order placed successfully! Your invoice {$invoice->invoice_number} is ready.");
    }

    public function lookup(Request $request): View|RedirectResponse
    {
        $invoiceNumber = trim((string) $request->query('invoice_number', ''));
        $email = trim((string) $request->query('email', ''));

        if ($invoiceNumber === '' || $email === '') {
            return redirect()->route('portal.index')->with('error', 'Enter both Invoice Number and Email to view your invoice.');
        }

        $invoice = Invoice::with(['customer', 'items', 'sale', 'payments'])
            ->where('invoice_number', $invoiceNumber)
            ->whereHas('customer', fn ($q) => $q->where('email', $email))
            ->first();

        if (! $invoice) {
            return redirect()->route('portal.index')->with('error', 'No matching invoice was found for that invoice number and email.');
        }

        $profile = BusinessProfile::current();

        return view('portal.invoice', compact('invoice', 'profile', 'email'));
    }

    public function history(Request $request): View
    {
        $profile = BusinessProfile::current();
        $email = trim((string) $request->query('email', ''));
        $customer = null;
        $invoices = collect();
        $sales = collect();
        $tickets = collect();

        if ($email !== '') {
            $customer = Customer::where('email', $email)->first();
            if ($customer) {
                $invoices = Invoice::with('sale')->where('customer_id', $customer->id)->latest('issue_date')->latest('id')->get();
                $sales = Sale::with('items')->where('customer_id', $customer->id)->latest('sale_date')->latest('id')->get();
            }
            if (Schema::hasTable('support_tickets')) {
                $tickets = SupportTicket::where('customer_email', $email)->latest()->get();
            }
        }

        return view('portal.history', compact('profile', 'email', 'customer', 'invoices', 'sales', 'tickets'));
    }

    public function submitTicket(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:150'],
            'subject' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(SupportTicket::CATEGORIES)],
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'message' => ['required', 'string', 'max:2500'],
        ]);

        $customer = Customer::where('email', $data['customer_email'])->first();

        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-'.date('Y').'-'.strtoupper(Str::random(5)),
            'customer_id' => $customer?->id,
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'],
            'subject' => $data['subject'],
            'category' => $data['category'],
            'priority' => $data['priority'],
            'status' => 'open',
            'message' => $data['message'],
        ]);

        ActivityLog::record('portal', 'support_ticket_created', "Customer {$ticket->customer_email} opened ticket {$ticket->ticket_number}.");

        return redirect()->route('portal.history', ['email' => $ticket->customer_email])
            ->with('success', "Support Ticket {$ticket->ticket_number} submitted! Track status and admin replies below.");
    }

    public function downloadPdf(Request $request, Invoice $invoice, PdfInvoiceService $pdfService): Response
    {
        $email = trim((string) $request->query('email', ''));
        $invoice->loadMissing('customer');

        if (! auth()->check() && (! $invoice->customer || strcasecmp($invoice->customer->email ?? '', $email) !== 0)) {
            abort(403, 'Email verification is required to download this invoice.');
        }

        $pdfBinary = $pdfService->generateInvoicePdf($invoice);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$invoice->invoice_number.'.pdf"',
            'Content-Length' => strlen($pdfBinary),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }
}
