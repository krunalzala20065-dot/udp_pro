@extends('layouts.app')
@section('title', $product->exists ? 'Edit Product' : 'Add Product')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">{{ $product->exists ? 'Edit Product: '.$product->name : 'Add New Product' }}</h1>
        <p class="bp-page-sub">Configure pricing, SKU, and reorder thresholds</p>
    </div>
    <a href="{{ route('products.index') }}" class="bp-btn bp-btn-outline">← Back to Inventory</a>
</div>

<div class="bp-grid {{ $product->exists ? 'bp-grid-sidebar' : '' }}">
    <div class="bp-card">
        <div class="bp-card-body">
            <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="bp-form-grid">
                @csrf
                @if($product->exists) @method('PUT') @endif

                <div class="bp-field">
                    <label class="bp-label">SKU *</label>
                    <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" placeholder="e.g. BP-1009" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Product Name *</label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" class="bp-input" required>
                </div>

                <div class="bp-field">
                    <label class="bp-label">Category *</label>
                    <input type="text" name="category" value="{{ old('category', $product->category ?: 'General') }}" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Unit *</label>
                    <select name="unit" class="bp-select">
                        @foreach(['pcs', 'box', 'kg', 'hr', 'license'] as $u)
                            <option value="{{ $u }}" @selected(old('unit', $product->unit) === $u)>{{ $u }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="bp-field">
                    <label class="bp-label">Cost Price *</label>
                    <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $product->cost_price ?? 0) }}" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Selling Price *</label>
                    <input type="number" step="0.01" min="0" name="selling_price" value="{{ old('selling_price', $product->selling_price ?? 0) }}" class="bp-input" required>
                </div>

                @if(!$product->exists)
                    <div class="bp-field">
                        <label class="bp-label">Opening Stock Quantity *</label>
                        <input type="number" min="0" name="stock_quantity" value="{{ old('stock_quantity', 0) }}" class="bp-input" required>
                    </div>
                @endif
                <div class="bp-field">
                    <label class="bp-label">Low Stock Threshold *</label>
                    <input type="number" min="0" name="low_stock_threshold" value="{{ old('low_stock_threshold', $product->low_stock_threshold ?? 10) }}" class="bp-input" required>
                </div>

                <div class="bp-field">
                    <label class="bp-label">Status *</label>
                    <select name="status" class="bp-select">
                        <option value="active" @selected(old('status', $product->status) === 'active')>Active</option>
                        <option value="discontinued" @selected(old('status', $product->status) === 'discontinued')>Discontinued</option>
                    </select>
                </div>

                <div class="bp-field bp-field-full">
                    <label class="bp-label">Description</label>
                    <textarea name="description" rows="3" class="bp-textarea">{{ old('description', $product->description) }}</textarea>
                </div>

                <div class="bp-field-full" style="display:flex;justify-content:flex-end;gap:10px;">
                    <a href="{{ route('products.index') }}" class="bp-btn bp-btn-outline">Cancel</a>
                    <button type="submit" class="bp-btn bp-btn-primary">{{ $product->exists ? 'Save Product' : 'Create Product' }}</button>
                </div>
            </form>
        </div>
    </div>

    @if($product->exists)
        <div style="display:flex;flex-direction:column;gap:18px;">
            <div class="bp-card">
                <div class="bp-card-head"><h2 class="bp-card-title">Stock Adjustment</h2></div>
                <div class="bp-card-body">
                    <div style="font-size:13px;margin-bottom:12px;">Current Stock: <strong>{{ $product->stock_quantity }} {{ $product->unit }}</strong></div>
                    <form method="POST" action="{{ route('products.adjust-stock', $product) }}" style="display:flex;flex-direction:column;gap:10px;">
                        @csrf
                        <select name="type" class="bp-select">
                            <option value="in">Stock In (+ Add)</option>
                            <option value="out">Stock Out (- Deduct)</option>
                            <option value="adjustment">Set Exact Count</option>
                        </select>
                        <input type="number" name="quantity" min="1" value="10" class="bp-input" required>
                        <input type="text" name="notes" placeholder="Reason / PO reference" class="bp-input">
                        <button type="submit" class="bp-btn bp-btn-emerald">Apply Stock Change</button>
                    </form>
                </div>
            </div>

            <div class="bp-card">
                <div class="bp-card-head"><h2 class="bp-card-title">Danger Zone</h2></div>
                <div class="bp-card-body">
                    <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Delete this product?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="bp-btn bp-btn-danger" style="width:100%;">Delete Product</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
