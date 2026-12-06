@extends('layouts.app')
@section('title', 'Excel / CSV Import & Export')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Excel & CSV Import / Export Center</h1>
        <p class="bp-page-sub">Bulk import CRM customers or inventory SKUs and export operational datasets</p>
    </div>
</div>

<div class="bp-grid bp-grid-2">
    <!-- Export Datasets -->
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Export Live Business Datasets</h2></div>
        <div class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @foreach([
                ['key' => 'customers', 'label' => 'CRM Customers', 'count' => $counts['customers']],
                ['key' => 'products', 'label' => 'Inventory Products', 'count' => $counts['products']],
                ['key' => 'sales', 'label' => 'Sales Orders', 'count' => $counts['sales']],
                ['key' => 'invoices', 'label' => 'Invoices & Balances', 'count' => $counts['invoices']],
                ['key' => 'expenses', 'label' => 'Operating Expenses', 'count' => $counts['expenses']],
            ] as $item)
                <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border:1px solid var(--bp-border);border-radius:10px;">
                    <div>
                        <div style="font-weight:700;">{{ $item['label'] }}</div>
                        <div style="font-size:12px;color:var(--bp-text-muted);">{{ $item['count'] }} record(s) ready</div>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <a href="{{ route('data-transfer.export', ['entity' => $item['key'], 'format' => 'csv']) }}" class="bp-btn bp-btn-sm bp-btn-outline">CSV</a>
                        <a href="{{ route('data-transfer.export', ['entity' => $item['key'], 'format' => 'xlsx']) }}" class="bp-btn bp-btn-sm bp-btn-primary">Excel (.xlsx)</a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Import Data -->
    <div class="bp-card">
        <div class="bp-card-head"><h2 class="bp-card-title">Bulk Import from CSV or Excel (.xlsx)</h2></div>
        <div class="bp-card-body">
            <form method="POST" action="{{ route('data-transfer.import') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px;">
                @csrf
                <div class="bp-field">
                    <label class="bp-label">Target Module *</label>
                    <select name="entity" class="bp-select" required>
                        <option value="customers">CRM Customers (Upserts by Email)</option>
                        <option value="products">Inventory Products (Upserts by SKU)</option>
                    </select>
                </div>

                <div class="bp-field">
                    <label class="bp-label">Spreadsheet File (.csv or .xlsx) *</label>
                    <input type="file" name="file" accept=".csv,.xlsx,.txt" class="bp-input" required>
                </div>

                <button type="submit" class="bp-btn bp-btn-emerald">Upload & Import Data</button>
            </form>

            <div style="margin-top:22px;padding:14px;background:var(--bp-surface-alt);border:1px solid var(--bp-border);border-radius:10px;">
                <div style="font-weight:700;font-size:13px;margin-bottom:8px;">Download Sample Import Templates</div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <a href="{{ route('data-transfer.template', 'customers') }}" class="bp-btn bp-btn-sm bp-btn-outline">Customers Template (.csv)</a>
                    <a href="{{ route('data-transfer.template', 'products') }}" class="bp-btn bp-btn-sm bp-btn-outline">Products Template (.csv)</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
