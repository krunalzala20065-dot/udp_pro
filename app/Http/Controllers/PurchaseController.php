<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\QueryFilterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $query = Purchase::with(['supplier', 'user']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('purchase_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('company', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        QueryFilterService::applySort($query, $request, ['id', 'purchase_number', 'purchase_date', 'status', 'total_amount'], 'purchase_date', 'desc');
        $purchases = $query->paginate(10)->withQueryString();

        $suppliers = Supplier::orderBy('name')->get();

        $summary = [
            'total_orders' => Purchase::count(),
            'total_spend' => (float) Purchase::where('status', '!=', 'cancelled')->sum('total_amount'),
            'received_orders' => Purchase::where('status', 'received')->count(),
            'suppliers_count' => Supplier::where('status', 'active')->count(),
        ];

        return view('purchases.index', compact('purchases', 'suppliers', 'summary'));
    }

    public function create(): View
    {
        $suppliers = Supplier::where('status', 'active')->orderBy('name')->get();
        $products = Product::where('status', 'active')->orderBy('name')->get();
        $profile = BusinessProfile::current();

        return view('purchases.create', compact('suppliers', 'products', 'profile'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['ordered', 'received'])],
            'payment_status' => ['required', Rule::in(['paid', 'partial', 'unpaid'])],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $purchase = DB::transaction(function () use ($data) {
            $subtotal = 0;
            $prepared = [];
            foreach ($data['items'] as $line) {
                $product = Product::lockForUpdate()->findOrFail($line['product_id']);
                $qty = (int) $line['quantity'];
                $unitCost = (float) $line['unit_cost'];
                $lineTotal = round($qty * $unitCost, 2);
                $subtotal += $lineTotal;
                $prepared[] = compact('product', 'qty', 'unitCost', 'lineTotal');
            }

            $discount = min((float) ($data['discount_amount'] ?? 0), $subtotal);
            $taxable = max(0, $subtotal - $discount);
            $taxRate = (float) $data['tax_rate'];
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $total = round($taxable + $taxAmount, 2);
            $paid = $data['payment_status'] === 'paid' ? $total : 0;

            $purchase = Purchase::create([
                'purchase_number' => 'PUR-'.date('Y').'-'.strtoupper(Str::random(5)),
                'supplier_id' => $data['supplier_id'],
                'user_id' => auth()->id(),
                'purchase_date' => $data['purchase_date'],
                'status' => $data['status'],
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'payment_status' => $data['payment_status'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($prepared as $item) {
                /** @var Product $product */
                $product = $item['product'];
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $item['qty'],
                    'unit_cost' => $item['unitCost'],
                    'total_cost' => $item['lineTotal'],
                ]);

                if ($purchase->status === 'received' && $product->type === 'product') {
                    $prev = $product->stock_quantity;
                    $new = $prev + $item['qty'];
                    $product->update([
                        'stock_quantity' => $new,
                        'cost_price' => $item['unitCost'],
                    ]);

                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => auth()->id(),
                        'type' => 'in',
                        'quantity' => $item['qty'],
                        'previous_stock' => $prev,
                        'new_stock' => $new,
                        'reference' => $purchase->purchase_number,
                        'notes' => 'Stock received via purchase order',
                    ]);
                }
            }

            if ($purchase->payment_status === 'paid' && $total > 0) {
                $supplier = Supplier::find($purchase->supplier_id);
                Expense::create([
                    'expense_number' => 'EXP-'.date('Y').'-'.strtoupper(Str::random(5)),
                    'category' => 'inventory',
                    'title' => "Purchase {$purchase->purchase_number}",
                    'vendor' => $supplier?->company ?: $supplier?->name,
                    'amount' => $total,
                    'expense_date' => $purchase->purchase_date,
                    'payment_method' => 'bank_transfer',
                    'status' => 'paid',
                    'notes' => 'Auto-logged from Purchase Order',
                    'user_id' => auth()->id(),
                ]);
            }

            ActivityLog::record('purchases', 'created', "Created purchase order {$purchase->purchase_number} ({$total}).");

            return $purchase;
        });

        return redirect()->route('purchases.show', $purchase)->with('success', "Purchase order {$purchase->purchase_number} recorded.");
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['supplier', 'items.product', 'user']);

        return view('purchases.show', compact('purchase'));
    }

    public function updateStatus(Request $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['ordered', 'received', 'cancelled'])],
        ]);

        if ($purchase->status === $data['status']) {
            return back();
        }

        DB::transaction(function () use ($purchase, $data) {
            $purchase->load('items');
            $old = $purchase->status;
            $newStatus = $data['status'];

            if ($old !== 'received' && $newStatus === 'received') {
                foreach ($purchase->items as $item) {
                    if ($item->product_id) {
                        $product = Product::lockForUpdate()->find($item->product_id);
                        if ($product && $product->type === 'product') {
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
                                'reference' => $purchase->purchase_number.'-RCV',
                                'notes' => 'Stock received on purchase status update',
                            ]);
                        }
                    }
                }
            } elseif ($old === 'received' && $newStatus === 'cancelled') {
                foreach ($purchase->items as $item) {
                    if ($item->product_id) {
                        $product = Product::lockForUpdate()->find($item->product_id);
                        if ($product && $product->type === 'product') {
                            $prev = $product->stock_quantity;
                            $new = max(0, $prev - $item->quantity);
                            $product->update(['stock_quantity' => $new]);

                            StockMovement::create([
                                'product_id' => $product->id,
                                'user_id' => auth()->id(),
                                'type' => 'out',
                                'quantity' => $item->quantity,
                                'previous_stock' => $prev,
                                'new_stock' => $new,
                                'reference' => $purchase->purchase_number.'-CANCEL',
                                'notes' => 'Stock reversed on purchase cancellation',
                            ]);
                        }
                    }
                }
            }

            $purchase->update(['status' => $newStatus]);
            ActivityLog::record('purchases', 'status_updated', "Purchase {$purchase->purchase_number} marked {$newStatus}.");
        });

        return back()->with('success', 'Purchase order status updated.');
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'gst_number' => ['nullable', 'string', 'max:60'],
        ]);

        $supplier = Supplier::create([...$data, 'status' => 'active']);
        ActivityLog::record('purchases', 'supplier_created', "Added supplier {$supplier->name}.");

        return back()->with('success', "Supplier {$supplier->name} added.");
    }

    public function destroySupplier(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            return back()->with('error', 'Cannot delete a supplier linked to existing purchase orders.');
        }

        $name = $supplier->name;
        $supplier->delete();
        ActivityLog::record('purchases', 'supplier_deleted', "Deleted supplier {$name}.");

        return back()->with('success', 'Supplier removed.');
    }
}
