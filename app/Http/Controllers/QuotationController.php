<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Services\GstCalculatorService;
use App\Services\QueryFilterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuotationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Quotation::with(['customer', 'user', 'convertedSale']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('quote_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('company', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        QueryFilterService::applySort($query, $request, ['id', 'quote_number', 'quote_date', 'valid_until', 'status', 'total_amount'], 'quote_date', 'desc');
        $quotations = $query->paginate(12)->withQueryString();

        $summary = [
            'total' => Quotation::count(),
            'open_value' => (float) Quotation::whereIn('status', ['draft', 'sent', 'accepted'])->sum('total_amount'),
            'accepted' => Quotation::where('status', 'accepted')->count(),
            'converted' => Quotation::where('status', 'converted')->count(),
        ];

        return view('quotations.index', compact('quotations', 'summary'));
    }

    public function create(): View
    {
        $customers = Customer::where('status', 'active')->orderBy('name')->get();
        $products = Product::where('status', 'active')->orderBy('name')->get();
        $profile = BusinessProfile::current();

        return view('quotations.create', compact('customers', 'products', 'profile'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'quote_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:quote_date'],
            'status' => ['required', Rule::in(['draft', 'sent', 'accepted'])],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $quotation = DB::transaction(function () use ($data) {
            $subtotal = 0;
            foreach ($data['items'] as $line) {
                $subtotal += round((int) $line['quantity'] * (float) $line['unit_price'], 2);
            }

            $discount = min((float) ($data['discount_amount'] ?? 0), $subtotal);
            $taxable = max(0, $subtotal - $discount);
            $taxRate = (float) $data['tax_rate'];
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $total = round($taxable + $taxAmount, 2);

            $quotation = Quotation::create([
                'quote_number' => 'QT-'.date('Y').'-'.strtoupper(Str::random(5)),
                'customer_id' => $data['customer_id'],
                'user_id' => auth()->id(),
                'quote_date' => $data['quote_date'],
                'valid_until' => $data['valid_until'] ?? now()->addDays(14)->toDateString(),
                'status' => $data['status'],
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $line) {
                $qty = (int) $line['quantity'];
                $price = (float) $line['unit_price'];
                QuotationItem::create([
                    'quotation_id' => $quotation->id,
                    'product_id' => ! empty($line['product_id']) ? $line['product_id'] : null,
                    'description' => $line['description'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'total_price' => round($qty * $price, 2),
                ]);
            }

            ActivityLog::record('quotations', 'created', "Created quotation {$quotation->quote_number} for {$total}.");

            return $quotation;
        });

        return redirect()->route('quotations.show', $quotation)->with('success', "Quotation {$quotation->quote_number} created.");
    }

    public function show(Quotation $quotation): View
    {
        $quotation->load(['customer', 'user', 'items.product', 'convertedSale']);

        return view('quotations.show', compact('quotation'));
    }

    public function updateStatus(Request $request, Quotation $quotation): RedirectResponse
    {
        if ($quotation->status === 'converted') {
            return back()->with('error', 'Converted quotations cannot change status.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['draft', 'sent', 'accepted', 'declined'])],
        ]);

        $quotation->update(['status' => $data['status']]);
        ActivityLog::record('quotations', 'status_updated', "Updated {$quotation->quote_number} to {$data['status']}.");

        return back()->with('success', "Quotation status updated to {$data['status']}.");
    }

    public function convertToSale(Quotation $quotation): RedirectResponse
    {
        if ($quotation->status === 'converted' && $quotation->converted_sale_id) {
            return redirect()->route('sales.show', $quotation->converted_sale_id)
                ->with('error', 'This quotation has already been converted to a sale.');
        }

        $quotation->load('items');
        if ($quotation->items->isEmpty()) {
            return back()->with('error', 'Cannot convert an empty quotation.');
        }

        $sale = DB::transaction(function () use ($quotation) {
            $profile = BusinessProfile::current();
            $quotation->loadMissing('customer');
            $gst = GstCalculatorService::splitTax((float) $quotation->tax_amount, $profile, $quotation->customer);

            foreach ($quotation->items as $item) {
                if ($item->product_id) {
                    $product = Product::lockForUpdate()->findOrFail($item->product_id);
                    if ($product->stock_quantity < $item->quantity) {
                        throw ValidationException::withMessages([
                            'stock' => "Insufficient stock for {$product->name} (available: {$product->stock_quantity}, required: {$item->quantity}).",
                        ]);
                    }
                }
            }

            $sale = Sale::create([
                'sale_number' => 'SAL-'.date('Y').'-'.strtoupper(Str::random(5)),
                'customer_id' => $quotation->customer_id,
                'user_id' => auth()->id(),
                'sale_date' => now()->toDateString(),
                'status' => 'confirmed',
                'subtotal' => $quotation->subtotal,
                'tax_rate' => $quotation->tax_rate,
                'tax_amount' => $quotation->tax_amount,
                'gst_type' => $gst['gst_type'],
                'cgst_amount' => $gst['cgst_amount'],
                'sgst_amount' => $gst['sgst_amount'],
                'igst_amount' => $gst['igst_amount'],
                'place_of_supply' => $gst['place_of_supply'],
                'discount_amount' => $quotation->discount_amount,
                'total_amount' => $quotation->total_amount,
                'notes' => trim("Converted from {$quotation->quote_number}. ".($quotation->notes ?? '')),
            ]);

            $prefix = $profile->invoice_prefix ?: 'INV-';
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
                'gst_type' => $gst['gst_type'],
                'cgst_amount' => $gst['cgst_amount'],
                'sgst_amount' => $gst['sgst_amount'],
                'igst_amount' => $gst['igst_amount'],
                'place_of_supply' => $gst['place_of_supply'],
                'discount_amount' => $sale->discount_amount,
                'total_amount' => $sale->total_amount,
                'paid_amount' => 0,
                'notes' => $profile->invoice_footer_notes ?: 'Generated from quotation conversion.',
            ]);

            foreach ($quotation->items as $item) {
                $prod = $item->product_id ? Product::find($item->product_id) : null;
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->description,
                    'hsn_sac' => $prod?->hsn_sac,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'total_price' => $item->total_price,
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $item->product_id,
                    'description' => $item->description,
                    'hsn_sac' => $prod?->hsn_sac,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'gst_rate' => $sale->tax_rate,
                    'tax_amount' => round((float) $item->total_price * ((float) $sale->tax_rate / 100), 2),
                    'total_price' => $item->total_price,
                ]);

                if ($item->product_id) {
                    $product = Product::lockForUpdate()->findOrFail($item->product_id);
                    $prev = $product->stock_quantity;
                    $new = $prev - $item->quantity;
                    $product->update(['stock_quantity' => $new]);

                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => auth()->id(),
                        'type' => 'out',
                        'quantity' => $item->quantity,
                        'previous_stock' => $prev,
                        'new_stock' => $new,
                        'reference' => $sale->sale_number,
                        'notes' => "Converted from {$quotation->quote_number}",
                    ]);
                }
            }

            $quotation->update([
                'status' => 'converted',
                'converted_sale_id' => $sale->id,
            ]);

            ActivityLog::record('quotations', 'converted', "Converted {$quotation->quote_number} to {$sale->sale_number} & {$invoice->invoice_number}.");

            return $sale;
        });

        return redirect()->route('sales.show', $sale)->with('success', "Quotation converted into Sale {$sale->sale_number} & Invoice!");
    }
}
