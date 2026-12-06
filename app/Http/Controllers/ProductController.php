<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\QueryFilterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query();

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($request->query('filter') === 'low_stock') {
            $query->where('status', 'active')->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
        }

        QueryFilterService::applySort(
            $query,
            $request,
            ['id', 'sku', 'name', 'category', 'selling_price', 'stock_quantity', 'status', 'created_at'],
            'id',
            'desc'
        );

        $products = $query->paginate(12)->withQueryString();
        $categories = Product::select('category')->distinct()->orderBy('category')->pluck('category');

        $stats = [
            'total' => Product::count(),
            'low_stock' => Product::where('status', 'active')->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(),
            'out_of_stock' => Product::where('status', 'active')->where('stock_quantity', '<=', 0)->count(),
            'inventory_value' => (float) Product::where('status', 'active')->sum(DB::raw('cost_price * stock_quantity')),
        ];

        $recentMovements = StockMovement::with(['product', 'user'])->latest()->limit(8)->get();

        return view('products.index', compact('products', 'categories', 'stats', 'recentMovements'));
    }

    public function create(): View
    {
        return view('products.form', [
            'product' => new Product(['status' => 'active', 'unit' => 'pcs', 'low_stock_threshold' => 10]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:60', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:20'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['active', 'discontinued'])],
        ]);

        DB::transaction(function () use ($data) {
            $product = Product::create($data);
            if ($product->stock_quantity > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'type' => 'in',
                    'quantity' => $product->stock_quantity,
                    'previous_stock' => 0,
                    'new_stock' => $product->stock_quantity,
                    'reference' => 'INITIAL-STOCK',
                    'notes' => 'Opening inventory balance',
                ]);
            }
            ActivityLog::record('inventory', 'created', "Added product {$product->name} ({$product->sku}).");
        });

        return redirect()->route('products.index')->with('success', 'Product added to inventory.');
    }

    public function edit(Product $product): View
    {
        $movements = $product->stockMovements()->with('user')->latest()->limit(12)->get();

        return view('products.form', compact('product', 'movements'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($product->id)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:20'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['active', 'discontinued'])],
        ]);

        $product->update($data);
        ActivityLog::record('inventory', 'updated', "Updated product {$product->name} ({$product->sku}).");

        return redirect()->route('products.index')->with('success', 'Product updated.');
    }

    public function adjustStock(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['in', 'out', 'adjustment'])],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($product, $data) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            $prev = $locked->stock_quantity;

            if ($data['type'] === 'in') {
                $new = $prev + $data['quantity'];
            } elseif ($data['type'] === 'out') {
                $new = max(0, $prev - $data['quantity']);
            } else {
                $new = $data['quantity'];
            }

            $locked->update(['stock_quantity' => $new]);

            StockMovement::create([
                'product_id' => $locked->id,
                'user_id' => auth()->id(),
                'type' => $data['type'],
                'quantity' => $data['quantity'],
                'previous_stock' => $prev,
                'new_stock' => $new,
                'reference' => 'MANUAL-ADJ',
                'notes' => $data['notes'] ?: 'Manual stock adjustment',
            ]);

            ActivityLog::record('inventory', 'stock_adjusted', "Adjusted {$locked->sku} stock from {$prev} to {$new}.");
        });

        return back()->with('success', "Stock updated for {$product->name}.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->saleItems()->exists()) {
            return back()->with('error', 'Product is referenced in existing sales. Mark it Discontinued instead.');
        }

        $sku = $product->sku;
        $product->delete();
        ActivityLog::record('inventory', 'deleted', "Deleted product {$sku}.");

        return redirect()->route('products.index')->with('success', 'Product removed.');
    }
}
