<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SearchController extends Controller
{
    public function global(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $results = [];

        foreach (Customer::where('name', 'like', "%{$q}%")
            ->orWhere('company', 'like', "%{$q}%")
            ->orWhere('email', 'like', "%{$q}%")
            ->limit(4)->get() as $c) {
            $results[] = [
                'type' => 'Customer',
                'title' => $c->name,
                'subtitle' => $c->company ?: ($c->email ?: ucfirst($c->segment)),
                'url' => route('customers.show', $c),
            ];
        }

        foreach (Product::where('name', 'like', "%{$q}%")
            ->orWhere('sku', 'like', "%{$q}%")
            ->orWhere('category', 'like', "%{$q}%")
            ->limit(4)->get() as $p) {
            $results[] = [
                'type' => 'Product',
                'title' => $p->name,
                'subtitle' => "SKU: {$p->sku} · Stock: {$p->stock_quantity}",
                'url' => route('products.edit', $p),
            ];
        }

        foreach (Sale::with('customer')
            ->where('sale_number', 'like', "%{$q}%")
            ->limit(3)->get() as $s) {
            $results[] = [
                'type' => 'Sale',
                'title' => $s->sale_number,
                'subtitle' => ($s->customer?->name ?? 'Customer').' · '.number_format((float) $s->total_amount, 2),
                'url' => route('sales.show', $s),
            ];
        }

        foreach (Invoice::with('customer')
            ->where('invoice_number', 'like', "%{$q}%")
            ->limit(3)->get() as $inv) {
            $results[] = [
                'type' => 'Invoice',
                'title' => $inv->invoice_number,
                'subtitle' => ($inv->customer?->name ?? 'Customer').' · '.strtoupper($inv->status),
                'url' => route('invoices.show', $inv),
            ];
        }

        if (Schema::hasTable('quotations')) {
            foreach (Quotation::with('customer')
                ->where('quote_number', 'like', "%{$q}%")
                ->limit(3)->get() as $qt) {
                $results[] = [
                    'type' => 'Quotation',
                    'title' => $qt->quote_number,
                    'subtitle' => ($qt->customer?->name ?? 'Customer').' · '.strtoupper($qt->status),
                    'url' => route('quotations.show', $qt),
                ];
            }
        }

        if (Schema::hasTable('support_tickets') && auth()->user()?->hasRole('admin', 'manager')) {
            foreach (SupportTicket::where('ticket_number', 'like', "%{$q}%")
                ->orWhere('subject', 'like', "%{$q}%")
                ->limit(3)->get() as $tkt) {
                $results[] = [
                    'type' => 'Ticket',
                    'title' => $tkt->ticket_number,
                    'subtitle' => $tkt->subject.' · '.strtoupper($tkt->status),
                    'url' => route('admin.tickets', ['q' => $tkt->ticket_number]),
                ];
            }
        }

        return response()->json(['results' => $results]);
    }
}
