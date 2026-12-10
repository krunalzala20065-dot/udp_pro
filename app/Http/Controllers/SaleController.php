<?php

namespace App\Http\Controllers;

use App\Mail\CustomerUpdateMail;
use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Services\GstCalculatorService;
use App\Services\MessagingService;
use App\Services\QueryFilterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Sale::with(['customer', 'invoice', 'user']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('sale_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('company', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($from = $request->query('from')) {
            $query->whereDate('sale_date', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('sale_date', '<=', $to);
        }

        QueryFilterService::applySort($query, $request, ['id', 'sale_number', 'sale_date', 'status', 'total_amount'], 'sale_date', 'desc');

        $sales = $query->paginate(12)->withQueryString();

        $summary = [
            'total_orders' => Sale::count(),
            'completed_revenue' => (float) Sale::where('status', '!=', 'cancelled')->sum('total_amount'),
            'pending_orders' => Sale::where('status', 'pending')->count(),
            'avg_order' => (float) (Sale::where('status', '!=', 'cancelled')->avg('total_amount') ?? 0),
        ];

        return view('sales.index', compact('sales', 'summary'));
    }

    public function create(): View
    {
        $customers = Customer::where('status', 'active')->orderBy('name')->get();
        $products = Product::where('status', 'active')->orderBy('name')->get();
        $profile = BusinessProfile::current();

        return view('sales.create', compact('customers', 'products', 'profile'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'sale_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['pending', 'confirmed', 'completed'])],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'generate_invoice' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $sale = DB::transaction(function () use ($data, $request) {
            $subtotal = 0;
            $preparedItems = [];

            foreach ($data['items'] as $idx => $line) {
                $product = Product::lockForUpdate()->findOrFail($line['product_id']);
                $qty = (int) $line['quantity'];
                $unitPrice = (float) $line['unit_price'];

                if ($product->stock_quantity < $qty) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.quantity" => "Insufficient stock for {$product->name} (available: {$product->stock_quantity}).",
                    ]);
                }

                $lineTotal = round($qty * $unitPrice, 2);
                $subtotal += $lineTotal;

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                ];
            }

            $discount = min((float) ($data['discount_amount'] ?? 0), $subtotal);
            $taxable = max(0, $subtotal - $discount);
            $taxRate = (float) $data['tax_rate'];
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $total = round($taxable + $taxAmount, 2);

            $customer = Customer::find($data['customer_id']);
            $gst = GstCalculatorService::splitTax($taxAmount, BusinessProfile::current(), $customer);

            $sale = Sale::create([
                'sale_number' => 'SAL-'.date('Y').'-'.strtoupper(Str::random(5)),
                'customer_id' => $data['customer_id'],
                'user_id' => auth()->id(),
                'sale_date' => $data['sale_date'],
                'status' => $data['status'],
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
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($preparedItems as $item) {
                /** @var Product $product */
                $product = $item['product'];
                $prevStock = $product->stock_quantity;
                $newStock = $prevStock - $item['quantity'];
                $product->update(['stock_quantity' => $newStock]);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'hsn_sac' => $product->hsn_sac,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['total_price'],
                ]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'type' => 'out',
                    'quantity' => $item['quantity'],
                    'previous_stock' => $prevStock,
                    'new_stock' => $newStock,
                    'reference' => $sale->sale_number,
                    'notes' => 'Deducted by sales order',
                ]);
            }

            if ($request->boolean('generate_invoice')) {
                $this->createInvoiceFromSaleModel($sale);
            }

            ActivityLog::record('sales', 'created', "Created sales order {$sale->sale_number} for {$total}.");

            return $sale;
        });

        $sale->load(['customer', 'invoice']);
        $cust = $sale->customer ?: ($sale->customer_id ? Customer::withoutGlobalScope('business')->find($sale->customer_id) : null);
        $profile = BusinessProfile::current();
        $sym = $profile->currency_symbol ?: '₹';
        $payUrl = $sale->invoice ? route('pay.show', $sale->invoice->ensurePaymentToken()) : route('portal.index');
        $emailMsg = "Your sales order {$sale->sale_number} with {$profile->business_name} has been confirmed.\nOrder Total: {$sym}".number_format((float) $sale->total_amount, 2);
        if ($sale->invoice) {
            $emailMsg .= "\nInvoice: {$sale->invoice->invoice_number}";
        }
        MessagingService::dispatchEmailEvent(
            'orders',
            $cust?->email,
            new CustomerUpdateMail(
                "Order Confirmed ({$sale->sale_number}) · {$profile->business_name}",
                "Order {$sale->sale_number}",
                $cust?->name ?: 'Customer',
                $emailMsg,
                $sale->invoice ? 'View Invoice & Pay Online' : 'Open Customer Portal',
                $payUrl,
                $profile
            ),
            "Order confirmation email ({$sale->sale_number})",
            $profile
        );
        $waMsg = "Order Confirmed ({$sale->sale_number}) with {$profile->business_name}\nTotal: {$sym}".number_format((float) $sale->total_amount, 2);
        if ($sale->invoice) {
            $waMsg .= "\nInvoice {$sale->invoice->invoice_number} · Pay: ".route('pay.show', $sale->invoice->ensurePaymentToken());
        }
        MessagingService::dispatchWhatsAppEvent(
            'orders',
            $cust?->phone,
            $waMsg,
            $cust?->email,
            $sale->customer_id,
            $profile
        );

        return redirect()->route('sales.show', $sale)->with('success', "Sales order {$sale->sale_number} created.");
    }

    public function show(Sale $sale): View
    {
        $sale->load(['customer', 'items.product', 'invoice', 'user']);

        return view('sales.show', compact('sale'));
    }

    public function updateStatus(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'confirmed', 'completed', 'cancelled'])],
        ]);

        if ($sale->status === 'cancelled' && $data['status'] !== 'cancelled') {
            return back()->with('error', 'Cancelled orders cannot be reopened directly; create a new order instead.');
        }

        DB::transaction(function () use ($sale, $data) {
            if ($data['status'] === 'cancelled' && $sale->status !== 'cancelled') {
                $sale->load('items');
                foreach ($sale->items as $item) {
                    if ($item->product_id) {
                        $product = Product::lockForUpdate()->find($item->product_id);
                        if ($product) {
                            $prev = $product->stock_quantity;
                            $new = $prev + $item->quantity;
                            $product->update(['stock_quantity' => $new]);

                            StockMovement::create([
                                'product_id' => $product->id,
                                'user_id' => auth()->id(),
                                'type' => 'in',
                                'quantity' => $item->quantity,
                                'previous_stock' => $prev,
                                'new_stock' => $new,
                                'reference' => $sale->sale_number.'-CANCEL',
                                'notes' => 'Stock restored upon sale cancellation',
                            ]);
                        }
                    }
                }
            }

            $sale->update(['status' => $data['status']]);
            ActivityLog::record('sales', 'status_updated', "Sale {$sale->sale_number} marked as {$data['status']}.");
        });

        return back()->with('success', 'Order status updated.');
    }

    public function generateInvoice(Sale $sale): RedirectResponse
    {
        if ($sale->invoice) {
            return redirect()->route('invoices.show', $sale->invoice);
        }

        if ($sale->status === 'cancelled') {
            return back()->with('error', 'Cannot generate an invoice for a cancelled sale.');
        }

        $invoice = DB::transaction(fn () => $this->createInvoiceFromSaleModel($sale));

        return redirect()->route('invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_number} generated.");
    }

    private function createInvoiceFromSaleModel(Sale $sale): Invoice
    {
        $sale->loadMissing('items');
        $prefix = BusinessProfile::current()->invoice_prefix ?: 'INV-';

        $invoice = Invoice::create([
            'invoice_number' => $prefix.date('Y').'-'.strtoupper(Str::random(5)),
            'sale_id' => $sale->id,
            'customer_id' => $sale->customer_id,
            'user_id' => auth()->id(),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'status' => 'unpaid',
            'subtotal' => $sale->subtotal,
            'tax_rate' => $sale->tax_rate,
            'tax_amount' => $sale->tax_amount,
            'gst_type' => $sale->gst_type ?? 'intra_state',
            'cgst_amount' => $sale->cgst_amount ?? 0,
            'sgst_amount' => $sale->sgst_amount ?? 0,
            'igst_amount' => $sale->igst_amount ?? 0,
            'place_of_supply' => $sale->place_of_supply,
            'discount_amount' => $sale->discount_amount,
            'total_amount' => $sale->total_amount,
            'paid_amount' => 0,
            'notes' => $sale->notes,
        ]);

        foreach ($sale->items as $item) {
            $lineTax = round((float) $item->total_price * ((float) $sale->tax_rate / 100), 2);
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'product_id' => $item->product_id,
                'description' => $item->product_name,
                'hsn_sac' => $item->hsn_sac ?: $item->product?->hsn_sac,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'gst_rate' => $sale->tax_rate,
                'tax_amount' => $lineTax,
                'total_price' => $item->total_price,
            ]);
        }

        ActivityLog::record('invoices', 'generated', "Generated invoice {$invoice->invoice_number} from {$sale->sale_number}.");

        return $invoice;
    }
}
