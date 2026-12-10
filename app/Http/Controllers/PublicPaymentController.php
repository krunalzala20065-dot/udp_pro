<?php

namespace App\Http\Controllers;

use App\Mail\CustomerUpdateMail;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\MessagingService;
use App\Services\NotificationService;
use App\Services\PdfInvoiceService;
use App\Services\QrCodeGenerator;
use App\Services\UpiPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicPaymentController extends Controller
{
    public function show(string $token): View
    {
        $invoice = $this->resolveInvoice($token);
        $profile = $this->resolveProfile($invoice);

        if (! $invoice->payment_link_viewed_at) {
            $invoice->update(['payment_link_viewed_at' => now()]);
        }

        $payUrl = route('pay.show', $token);
        $upiUri = UpiPaymentService::buildUpiUri($invoice, $profile);
        $qrSvg = QrCodeGenerator::svg(UpiPaymentService::qrPayloadForInvoice($invoice, $profile, $payUrl), 190);

        return view('invoices.pay-link', compact('invoice', 'profile', 'payUrl', 'upiUri', 'qrSvg'));
    }

    public function pdf(string $token, PdfInvoiceService $pdfService): Response
    {
        $invoice = $this->resolveInvoice($token);
        $pdfBinary = $pdfService->generateInvoicePdf($invoice);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$invoice->invoice_number.'.pdf"',
            'Content-Length' => strlen($pdfBinary),
        ]);
    }

    public function confirmUpiPayment(Request $request, string $token): RedirectResponse
    {
        $invoice = $this->resolveInvoice($token);
        $balance = $invoice->balanceDue();

        if ($balance <= 0 || $invoice->status === 'cancelled') {
            return redirect()->route('pay.show', $token)->with('error', 'This invoice is already settled or cancelled.');
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.$balance],
            'upi_reference' => ['required', 'string', 'min:4', 'max:80'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        DB::transaction(function () use ($invoice, $data) {
            Payment::create([
                'business_id' => $invoice->business_id,
                'payment_number' => 'PAY-'.date('Y').'-'.strtoupper(Str::random(5)),
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'user_id' => $invoice->user_id,
                'amount' => $data['amount'],
                'payment_method' => 'upi',
                'payment_date' => now()->toDateString(),
                'reference' => $data['upi_reference'],
                'status' => 'completed',
                'notes' => trim('Customer UPI Payment Link UTR: '.$data['upi_reference'].(! empty($data['notes']) ? ' — '.$data['notes'] : '')),
            ]);

            $invoice->update(['upi_utr_submitted' => $data['upi_reference']]);
            $invoice->refreshPaymentStatus();

            NotificationService::notify(
                'payment_received',
                "UPI Payment Received for {$invoice->invoice_number}",
                "Customer submitted UPI payment of {$data['amount']} (UTR: {$data['upi_reference']}).",
                route('invoices.show', $invoice),
                $invoice->user_id,
                $invoice->business_id
            );

            ActivityLog::create([
                'business_id' => $invoice->business_id,
                'user_id' => $invoice->user_id,
                'module' => 'payments',
                'action' => 'upi_link_paid',
                'description' => "UPI payment {$data['amount']} recorded via payment link for {$invoice->invoice_number} (UTR: {$data['upi_reference']}).",
                'ip_address' => request()?->ip(),
            ]);
        });

        $invoice->load('customer');
        $cust = $invoice->customer ?: ($invoice->customer_id ? Customer::withoutGlobalScope('business')->find($invoice->customer_id) : null);
        $profile = ($invoice->business_id ? BusinessProfile::find($invoice->business_id) : null) ?? BusinessProfile::current();
        $sym = $profile->currency_symbol ?: '₹';
        MessagingService::dispatchEmailEvent(
            'payments',
            $cust?->email,
            new CustomerUpdateMail(
                "UPI Payment Confirmed ({$invoice->invoice_number}) · {$profile->business_name}",
                "Payment Confirmed ({$sym}".number_format((float) $data['amount'], 2).')',
                $cust?->name ?: 'Customer',
                "Thank you! Your UPI payment for Invoice {$invoice->invoice_number} has been recorded.\nPaid Amount: {$sym}".number_format((float) $data['amount'], 2)."\nUTR Reference: {$data['upi_reference']}",
                'Download Paid Invoice',
                route('pay.show', $token),
                $profile
            ),
            "UPI payment confirmation email ({$invoice->invoice_number})",
            $profile
        );
        MessagingService::dispatchWhatsAppEvent(
            'payments',
            $cust?->phone,
            "Payment Confirmed by {$profile->business_name}\nInvoice: {$invoice->invoice_number}\nPaid: {$sym}".number_format((float) $data['amount'], 2)."\nUTR: {$data['upi_reference']}",
            $cust?->email,
            $invoice->customer_id,
            $profile
        );

        return redirect()->route('pay.show', $token)->with('success', 'Thank you! Your UPI payment (UTR: '.$data['upi_reference'].') has been recorded.');
    }

    private function resolveInvoice(string $token): Invoice
    {
        return Invoice::withoutGlobalScope('business')
            ->with(['customer', 'items', 'payments'])
            ->where('payment_token', $token)
            ->firstOrFail();
    }

    private function resolveProfile(Invoice $invoice): BusinessProfile
    {
        if ($invoice->business_id) {
            $biz = BusinessProfile::find($invoice->business_id);
            if ($biz) {
                return $biz;
            }
        }

        return BusinessProfile::current();
    }
}
