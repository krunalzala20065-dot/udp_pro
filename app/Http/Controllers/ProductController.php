<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\QueryFilterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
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

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        if ($request->query('filter') === 'low_stock') {
            $query->where('status', 'active')->where('type', 'product')->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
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
            'product' => new Product(['status' => 'active', 'type' => 'product', 'unit' => 'pcs', 'low_stock_threshold' => 10]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:60', 'unique:products,sku'],
            'type' => ['nullable', Rule::in(['product', 'service'])],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'brand' => ['nullable', 'string', 'max:80'],
            'hsn_sac' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
            'highlights' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:20'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'gst_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:120'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['active', 'discontinued'])],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:3072'],
        ]);

        $data['type'] = $data['type'] ?? 'product';
        unset($data['image_file']);
        if ($imagePath = $this->handleImageUpload($request)) {
            $data['image_path'] = $imagePath;
        }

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
            'type' => ['nullable', Rule::in(['product', 'service'])],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'brand' => ['nullable', 'string', 'max:80'],
            'hsn_sac' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
            'highlights' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:20'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'gst_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:120'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['active', 'discontinued'])],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:3072'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        unset($data['image_file'], $data['remove_image']);
        if ($request->boolean('remove_image') && ! $request->hasFile('image_file')) {
            $this->deleteStoredImage($product->image_path);
            $data['image_path'] = null;
        } elseif ($imagePath = $this->handleImageUpload($request, $product)) {
            $data['image_path'] = $imagePath;
        }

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
        $this->deleteStoredImage($product->image_path);
        $product->delete();
        ActivityLog::record('inventory', 'deleted', "Deleted product {$sku}.");

        return redirect()->route('products.index')->with('success', 'Product removed.');
    }

    private function handleImageUpload(Request $request, ?Product $existing = null): ?string
    {
        if (! $request->hasFile('image_file')) {
            return null;
        }

        $dir = public_path('uploads/products');
        File::ensureDirectoryExists($dir);

        if ($existing?->image_path) {
            $this->deleteStoredImage($existing->image_path);
        }

        $file = $request->file('image_file');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $name = 'prod_'.date('YmdHis').'_'.Str::lower(Str::random(6)).'.'.$ext;
        $file->move($dir, $name);

        return 'uploads/products/'.$name;
    }

    private function deleteStoredImage(?string $path): void
    {
        if ($path && File::exists(public_path($path))) {
            File::delete(public_path($path));
        }
    }
}
