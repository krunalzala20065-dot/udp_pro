<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataTransferController extends Controller
{
    public function index(): View
    {
        $counts = [
            'customers' => Customer::count(),
            'products' => Product::count(),
            'sales' => Sale::count(),
            'invoices' => Invoice::count(),
            'expenses' => Expense::count(),
        ];

        return view('data_transfer.index', compact('counts'));
    }

    public function export(string $entity, Request $request, SpreadsheetService $sheets): StreamedResponse
    {
        $format = strtolower((string) $request->query('format', 'csv'));
        if (! in_array($format, ['csv', 'xlsx'], true)) {
            $format = 'csv';
        }

        [$headers, $rows, $title] = match ($entity) {
            'customers' => [
                ['Name', 'Company', 'Email', 'Phone', 'City', 'Country', 'Segment', 'Status', 'Credit Limit'],
                Customer::orderBy('id')->get()->map(fn (Customer $c) => [
                    $c->name, $c->company, $c->email, $c->phone, $c->city, $c->country, $c->segment, $c->status, (float) $c->credit_limit,
                ])->all(),
                'Customers',
            ],
            'products' => [
                ['SKU', 'Name', 'Category', 'Unit', 'Cost Price', 'Selling Price', 'Stock Quantity', 'Low Stock Threshold', 'Status'],
                Product::orderBy('id')->get()->map(fn (Product $p) => [
                    $p->sku, $p->name, $p->category, $p->unit, (float) $p->cost_price, (float) $p->selling_price, $p->stock_quantity, $p->low_stock_threshold, $p->status,
                ])->all(),
                'Inventory Products',
            ],
            'sales' => [
                ['Sale Number', 'Date', 'Customer', 'Status', 'Subtotal', 'Tax', 'Discount', 'Total Amount'],
                Sale::with('customer')->orderBy('id')->get()->map(fn (Sale $s) => [
                    $s->sale_number, $s->sale_date?->toDateString(), $s->customer?->name, $s->status, (float) $s->subtotal, (float) $s->tax_amount, (float) $s->discount_amount, (float) $s->total_amount,
                ])->all(),
                'Sales Orders',
            ],
            'invoices' => [
                ['Invoice Number', 'Customer', 'Issue Date', 'Due Date', 'Status', 'Total Amount', 'Paid Amount', 'Balance Due'],
                Invoice::with('customer')->orderBy('id')->get()->map(fn (Invoice $i) => [
                    $i->invoice_number, $i->customer?->name, $i->issue_date?->toDateString(), $i->due_date?->toDateString(), $i->status, (float) $i->total_amount, (float) $i->paid_amount, $i->balanceDue(),
                ])->all(),
                'Invoices',
            ],
            'expenses' => [
                ['Expense Number', 'Title', 'Category', 'Vendor', 'Date', 'Amount', 'Method', 'Status'],
                Expense::orderBy('id')->get()->map(fn (Expense $e) => [
                    $e->expense_number, $e->title, $e->category, $e->vendor, $e->expense_date?->toDateString(), (float) $e->amount, $e->payment_method, $e->status,
                ])->all(),
                'Expenses',
            ],
            default => abort(404),
        };

        ActivityLog::record('data_transfer', 'exported', "Exported {$entity} as {$format}.");
        $filename = "bizpilot_{$entity}_".date('Ymd_His').".{$format}";

        return $format === 'xlsx'
            ? $sheets->streamXlsx($filename, $headers, $rows, $title)
            : $sheets->streamCsv($filename, $headers, $rows);
    }

    public function downloadTemplate(string $entity, SpreadsheetService $sheets): StreamedResponse
    {
        if ($entity === 'customers') {
            return $sheets->streamCsv('bizpilot_customers_template.csv', [
                'name', 'company', 'email', 'phone', 'city', 'country', 'segment', 'status', 'credit_limit',
            ], [
                ['Elena Vance', 'Vance Global Ltd', 'elena@vanceglobal.com', '+1-555-0181', 'New York', 'USA', 'enterprise', 'active', '15000'],
                ['Marcus Chen', 'BrightWave Retail', 'marcus@brightwave.io', '+1-555-0182', 'Austin', 'USA', 'vip', 'active', '25000'],
            ]);
        }

        if ($entity === 'products') {
            return $sheets->streamCsv('bizpilot_products_template.csv', [
                'sku', 'name', 'category', 'unit', 'cost_price', 'selling_price', 'stock_quantity', 'low_stock_threshold', 'status',
            ], [
                ['BP-9001', 'Smart POS Terminal X1', 'Hardware', 'pcs', '180.00', '320.00', '40', '8', 'active'],
                ['BP-9002', 'Cloud ERP Annual Seat', 'Software', 'license', '90.00', '240.00', '100', '15', 'active'],
            ]);
        }

        abort(404);
    }

    public function import(Request $request, SpreadsheetService $sheets): RedirectResponse
    {
        $request->validate([
            'entity' => ['required', Rule::in(['customers', 'products'])],
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
        ]);

        $file = $request->file('file');
        $ext = $file->getClientOriginalExtension();
        $parsed = $sheets->parseUploadedFile($file->getRealPath(), $ext);

        if (count($parsed['rows']) === 0) {
            return back()->with('error', 'The uploaded file had no data rows to import.');
        }

        $entity = $request->input('entity');
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($entity, $parsed, &$imported, &$updated, &$skipped, &$errors) {
            foreach ($parsed['rows'] as $index => $row) {
                $rowNum = $index + 2;

                if ($entity === 'customers') {
                    $name = $row['name'] ?? '';
                    if ($name === '') {
                        $skipped++;
                        $errors[] = "Row {$rowNum}: Missing customer name.";
                        continue;
                    }

                    $email = ($row['email'] ?? '') !== '' ? $row['email'] : null;
                    $segment = strtolower($row['segment'] ?? 'regular');
                    if (! in_array($segment, Customer::SEGMENTS, true)) {
                        $segment = 'regular';
                    }
                    $status = strtolower($row['status'] ?? 'active');
                    if (! in_array($status, ['active', 'inactive'], true)) {
                        $status = 'active';
                    }

                    $payload = [
                        'name' => $name,
                        'company' => $row['company'] ?? null,
                        'email' => $email,
                        'phone' => $row['phone'] ?? null,
                        'city' => $row['city'] ?? null,
                        'country' => $row['country'] ?? null,
                        'segment' => $segment,
                        'status' => $status,
                        'credit_limit' => is_numeric($row['credit_limit'] ?? null) ? (float) $row['credit_limit'] : 0,
                        'created_by' => auth()->id(),
                    ];

                    $existing = $email ? Customer::where('email', $email)->first() : null;
                    if ($existing) {
                        $existing->update($payload);
                        $updated++;
                    } else {
                        Customer::create($payload);
                        $imported++;
                    }
                } else {
                    $sku = $row['sku'] ?? '';
                    $name = $row['name'] ?? '';
                    if ($sku === '' || $name === '') {
                        $skipped++;
                        $errors[] = "Row {$rowNum}: SKU and Name are required.";
                        continue;
                    }

                    $stock = is_numeric($row['stock_quantity'] ?? null) ? max(0, (int) $row['stock_quantity']) : 0;
                    $payload = [
                        'sku' => $sku,
                        'name' => $name,
                        'category' => ($row['category'] ?? '') !== '' ? $row['category'] : 'General',
                        'unit' => ($row['unit'] ?? '') !== '' ? $row['unit'] : 'pcs',
                        'cost_price' => is_numeric($row['cost_price'] ?? null) ? max(0, (float) $row['cost_price']) : 0,
                        'selling_price' => is_numeric($row['selling_price'] ?? null) ? max(0, (float) $row['selling_price']) : 0,
                        'stock_quantity' => $stock,
                        'low_stock_threshold' => is_numeric($row['low_stock_threshold'] ?? null) ? max(0, (int) $row['low_stock_threshold']) : 10,
                        'status' => in_array(strtolower($row['status'] ?? 'active'), ['active', 'discontinued'], true)
                            ? strtolower($row['status'])
                            : 'active',
                    ];

                    $existing = Product::where('sku', $sku)->first();
                    if ($existing) {
                        $prev = $existing->stock_quantity;
                        $existing->update($payload);
                        if ($prev !== $stock) {
                            StockMovement::create([
                                'product_id' => $existing->id,
                                'user_id' => auth()->id(),
                                'type' => 'adjustment',
                                'quantity' => abs($stock - $prev),
                                'previous_stock' => $prev,
                                'new_stock' => $stock,
                                'reference' => 'IMPORT-SYNC',
                                'notes' => 'Updated via spreadsheet import',
                            ]);
                        }
                        $updated++;
                    } else {
                        $product = Product::create($payload);
                        if ($stock > 0) {
                            StockMovement::create([
                                'product_id' => $product->id,
                                'user_id' => auth()->id(),
                                'type' => 'in',
                                'quantity' => $stock,
                                'previous_stock' => 0,
                                'new_stock' => $stock,
                                'reference' => 'IMPORT-INIT',
                                'notes' => 'Imported via spreadsheet',
                            ]);
                        }
                        $imported++;
                    }
                }
            }
        });

        ActivityLog::record('data_transfer', 'imported', "Imported {$entity}: {$imported} created, {$updated} updated, {$skipped} skipped.");

        $message = "Import finished for {$entity}: {$imported} created, {$updated} updated, {$skipped} skipped.";
        if ($errors) {
            $message .= ' Notes: '.implode(' ', array_slice($errors, 0, 3));
        }

        return back()->with('success', $message);
    }
}
