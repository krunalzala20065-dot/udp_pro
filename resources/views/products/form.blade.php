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
            <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data" class="bp-form-grid">
                @csrf
                @if($product->exists) @method('PUT') @endif

                <div class="bp-field">
                    <label class="bp-label">SKU *</label>
                    <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" placeholder="e.g. BP-1009" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Item Type *</label>
                    <select name="type" class="bp-select">
                        <option value="product" @selected(old('type', $product->type ?: 'product') === 'product')>Physical Product</option>
                        <option value="service" @selected(old('type', $product->type) === 'service')>Service / Subscription</option>
                    </select>
                </div>
                <div class="bp-field bp-field-full">
                    <label class="bp-label">Product / Service Name *</label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" class="bp-input" required>
                </div>

                <div class="bp-field">
                    <label class="bp-label">Category *</label>
                    <input type="text" name="category" value="{{ old('category', $product->category ?: 'General') }}" class="bp-input" required>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Brand / Manufacturer</label>
                    <input type="text" name="brand" value="{{ old('brand', $product->brand) }}" placeholder="e.g. ProSound Audio" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">Warranty (Months)</label>
                    <input type="number" min="0" max="120" name="warranty_months" value="{{ old('warranty_months', $product->warranty_months ?? 12) }}" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">HSN / SAC Code</label>
                    <input type="text" name="hsn_sac" maxlength="20" placeholder="e.g. 998314 or 8471" value="{{ old('hsn_sac', $product->hsn_sac) }}" class="bp-input">
                </div>
                <div class="bp-field">
                    <label class="bp-label">GST Rate (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="gst_rate" placeholder="e.g. 18" value="{{ old('gst_rate', $product->gst_rate) }}" class="bp-input">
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
                    <label class="bp-label">Product Photo (JPG / PNG / WEBP, max 3MB)</label>
                    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                        <img id="bpProductPreview"
                             src="{{ $product->imageUrl() ?: '' }}"
                             alt="{{ $product->name ?: 'Preview' }}"
                             style="{{ $product->imageUrl() ? '' : 'display:none;' }}width:72px;height:72px;border-radius:12px;object-fit:cover;border:1px solid var(--bp-border);background:var(--bp-surface-alt);">
                        <div style="flex:1;min-width:220px;">
                            <input type="file" name="image_file" accept="image/*" class="bp-input" onchange="if(this.files && this.files[0]){var img=document.getElementById('bpProductPreview');img.src=URL.createObjectURL(this.files[0]);img.style.display='block';}">
                            @if($product->exists && $product->imageUrl())
                                <label style="display:inline-flex;align-items:center;gap:6px;margin-top:6px;font-size:12px;color:var(--bp-rose);cursor:pointer;">
                                    <input type="checkbox" name="remove_image" value="1"> Remove existing product photo
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="bp-field bp-field-full">
                    <label class="bp-label">Description</label>
                    <textarea name="description" rows="2" class="bp-textarea">{{ old('description', $product->description) }}</textarea>
                </div>
                <div class="bp-field bp-field-full">
                    <label class="bp-label">Key Specifications / Highlights (one per line for storefront Spec Modal)</label>
                    <textarea name="highlights" rows="3" placeholder="e.g.&#10;42dB Active Noise Cancellation&#10;40h Battery + USB-C Fast Charge" class="bp-textarea">{{ old('highlights', $product->highlights) }}</textarea>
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
