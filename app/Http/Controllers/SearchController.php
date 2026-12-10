<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Feedback;
use App\Models\Income;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function global(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $results = $this->runSearch($q, 3);

        return response()->json(['results' => $results]);
    }

    public function results(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $typeFilter = (string) $request->query('type', '');
        $results = strlen($q) >= 2 ? $this->runSearch($q, 12) : [];

        if ($typeFilter !== '') {
            $results = array_values(array_filter($results, fn ($r) => strcasecmp($r['type'], $typeFilter) === 0));
        }

        $types = collect($results)->pluck('type')->unique()->values();

        return view('search.results', compact('q', 'typeFilter', 'results', 'types'));
    }

    private function runSearch(string $q, int $limit): array
    {
        $results = [];
        $user = auth()->user();

        foreach (Customer::where('name', 'like', "%{$q}%")
            ->orWhere('company', 'like', "%{$q}%")
            ->orWhere('email', 'like', "%{$q}%")
            ->limit($limit)->get() as $c) {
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
            ->limit($limit)->get() as $p) {
            $results[] = [
                'type' => 'Product',
                'title' => $p->name,
                'subtitle' => "SKU: {$p->sku} · Stock: {$p->stock_quantity}",
                'url' => route('products.edit', $p),
            ];
        }

        foreach (Sale::with('customer')
            ->where('sale_number', 'like', "%{$q}%")
            ->limit($limit)->get() as $s) {
            $results[] = [
                'type' => 'Sale',
                'title' => $s->sale_number,
                'subtitle' => ($s->customer?->name ?? 'Customer').' · '.number_format((float) $s->total_amount, 2),
                'url' => route('sales.show', $s),
            ];
        }

        foreach (Invoice::with('customer')
            ->where('invoice_number', 'like', "%{$q}%")
            ->limit($limit)->get() as $inv) {
            $results[] = [
                'type' => 'Invoice',
                'title' => $inv->invoice_number,
                'subtitle' => ($inv->customer?->name ?? 'Customer').' · '.strtoupper($inv->status),
                'url' => route('invoices.show', $inv),
            ];
        }

        foreach (Payment::where('payment_number', 'like', "%{$q}%")
            ->orWhere('reference', 'like', "%{$q}%")
            ->limit($limit)->get() as $pay) {
            $results[] = [
                'type' => 'Payment',
                'title' => $pay->payment_number,
                'subtitle' => strtoupper($pay->payment_method).' · '.number_format((float) $pay->amount, 2),
                'url' => $pay->invoice_id ? route('invoices.show', $pay->invoice_id) : route('finance.index'),
            ];
        }

        if (Schema::hasTable('quotations')) {
            foreach (Quotation::with('customer')
                ->where('quote_number', 'like', "%{$q}%")
                ->limit($limit)->get() as $qt) {
                $results[] = [
                    'type' => 'Quotation',
                    'title' => $qt->quote_number,
                    'subtitle' => ($qt->customer?->name ?? 'Customer').' · '.strtoupper($qt->status),
                    'url' => route('quotations.show', $qt),
                ];
            }
        }

        if (Schema::hasTable('purchases')) {
            foreach (Purchase::with('supplier')
                ->where('purchase_number', 'like', "%{$q}%")
                ->limit($limit)->get() as $pur) {
                $results[] = [
                    'type' => 'Purchase',
                    'title' => $pur->purchase_number,
                    'subtitle' => ($pur->supplier?->name ?? 'Supplier').' · '.strtoupper($pur->status),
                    'url' => route('purchases.show', $pur),
                ];
            }
        }

        if (Schema::hasTable('suppliers')) {
            foreach (Supplier::where('name', 'like', "%{$q}%")
                ->orWhere('company', 'like', "%{$q}%")
                ->limit($limit)->get() as $sup) {
                $results[] = [
                    'type' => 'Supplier',
                    'title' => $sup->name,
                    'subtitle' => $sup->company ?: ($sup->email ?: 'Supplier'),
                    'url' => route('purchases.index'),
                ];
            }
        }

        if (Schema::hasTable('tasks')) {
            foreach (Task::where('title', 'like', "%{$q}%")->limit($limit)->get() as $tsk) {
                $results[] = [
                    'type' => 'Task',
                    'title' => $tsk->title,
                    'subtitle' => strtoupper($tsk->priority).' · '.strtoupper($tsk->status),
                    'url' => route('tasks.index'),
                ];
            }
        }

        foreach (Expense::where('title', 'like', "%{$q}%")->limit($limit)->get() as $exp) {
            $results[] = [
                'type' => 'Expense',
                'title' => $exp->title,
                'subtitle' => ucfirst($exp->category).' · '.number_format((float) $exp->amount, 2),
                'url' => route('finance.index'),
            ];
        }

        if (Schema::hasTable('incomes')) {
            foreach (Income::where('title', 'like', "%{$q}%")->limit($limit)->get() as $inc) {
                $results[] = [
                    'type' => 'Income',
                    'title' => $inc->title,
                    'subtitle' => ucfirst($inc->category).' · '.number_format((float) $inc->amount, 2),
                    'url' => route('finance.index'),
                ];
            }
        }

        if ($user && $user->hasRole('admin', 'manager')) {
            if (Schema::hasTable('support_tickets')) {
                foreach (SupportTicket::where('ticket_number', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%")
                    ->limit($limit)->get() as $tkt) {
                    $results[] = [
                        'type' => 'Ticket',
                        'title' => $tkt->ticket_number,
                        'subtitle' => $tkt->subject.' · '.strtoupper($tkt->status),
                        'url' => route('admin.tickets.show', $tkt),
                    ];
                }
            }
            if (Schema::hasTable('inquiries')) {
                foreach (Inquiry::where('inquiry_number', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->limit($limit)->get() as $inq) {
                    $results[] = [
                        'type' => 'Inquiry',
                        'title' => $inq->inquiry_number,
                        'subtitle' => $inq->subject.' · '.strtoupper($inq->status),
                        'url' => route('admin.inquiries', ['q' => $inq->inquiry_number]),
                    ];
                }
            }
            if (Schema::hasTable('feedbacks')) {
                foreach (Feedback::where('subject', 'like', "%{$q}%")->limit($limit)->get() as $fb) {
                    $results[] = [
                        'type' => 'Feedback',
                        'title' => $fb->subject,
                        'subtitle' => $fb->rating.'★ · '.strtoupper($fb->status),
                        'url' => route('admin.feedback'),
                    ];
                }
            }
        }

        if ($user && $user->isAdmin()) {
            foreach (User::where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->limit($limit)->get() as $u) {
                $results[] = [
                    'type' => 'User',
                    'title' => $u->name,
                    'subtitle' => $u->email.' · '.strtoupper($u->role),
                    'url' => route('admin.users.show', $u),
                ];
            }
            foreach (ActivityLog::where('description', 'like', "%{$q}%")->latest()->limit($limit)->get() as $log) {
                $results[] = [
                    'type' => 'Audit Log',
                    'title' => $log->module.': '.$log->action,
                    'subtitle' => $log->description,
                    'url' => route('admin.audit-logs', ['q' => $q]),
                ];
            }
        }

        return $results;
    }
}
