<?php

namespace App\Services;

use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\Quotation;

class UpiPaymentService
{
    public static function buildUpiUri(Invoice $invoice, BusinessProfile $profile): ?string
    {
        $upiId = trim((string) ($profile->upi_id ?? ''));
        if ($upiId === '') {
            return null;
        }

        $payeeName = trim((string) ($profile->upi_name ?: $profile->business_name ?: 'BizPilot'));
        $amount = number_format($invoice->balanceDue(), 2, '.', '');
        $note = 'Invoice '.$invoice->invoice_number;

        $params = [
            'pa' => $upiId,
            'pn' => $payeeName,
            'tn' => $note,
            'cu' => strtoupper((string) ($profile->currency ?: 'INR')),
        ];

        if ((float) $amount > 0) {
            $params['am'] = $amount;
        }

        return 'upi://pay?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public static function qrPayloadForInvoice(Invoice $invoice, BusinessProfile $profile, string $payUrl): string
    {
        return self::buildUpiUri($invoice, $profile) ?: $payUrl;
    }

    public static function whatsappInvoiceUrl(Invoice $invoice, BusinessProfile $profile, string $payUrl): string
    {
        $sym = $profile->currency_symbol ?: '₹';
        $business = $profile->business_name ?: 'BizPilot';
        $customerName = $invoice->customer?->name ?: 'Customer';
        $dueText = $invoice->due_date?->format('d M Y') ?? 'On receipt';
        $balance = number_format($invoice->balanceDue(), 2);
        $total = number_format((float) $invoice->total_amount, 2);

        $lines = [
            "Hello {$customerName},",
            '',
            "Here is your Tax Invoice from *{$business}*:",
            "• Invoice #: *{$invoice->invoice_number}*",
            "• Total Amount: {$sym}{$total}",
            "• Balance Due: *{$sym}{$balance}* (Due: {$dueText})",
        ];

        if ($profile->upi_id && $invoice->balanceDue() > 0) {
            $lines[] = "• Pay via UPI ID: `{$profile->upi_id}`";
        }

        $lines[] = "• View Invoice, UPI QR & Pay Online: {$payUrl}";
        $lines[] = '';
        $lines[] = 'Thank you for your business!';

        $text = rawurlencode(implode("\n", $lines));
        $digits = self::normalizeWhatsAppDigits((string) ($invoice->customer?->phone ?? ''));

        return $digits !== ''
            ? "https://wa.me/{$digits}?text={$text}"
            : "https://wa.me/?text={$text}";
    }

    public static function whatsappQuotationUrl(Quotation $quotation, BusinessProfile $profile, string $quoteUrl): string
    {
        $sym = $profile->currency_symbol ?: '₹';
        $business = $profile->business_name ?: 'BizPilot';
        $customerName = $quotation->customer?->name ?: 'Customer';
        $total = number_format((float) $quotation->total_amount, 2);

        $lines = [
            "Hello {$customerName},",
            '',
            "Please find your quotation from *{$business}*:",
            "• Quote #: *{$quotation->quote_number}*",
            "• Amount: *{$sym}{$total}*",
            "• View Quote: {$quoteUrl}",
        ];

        $text = rawurlencode(implode("\n", $lines));
        $digits = self::normalizeWhatsAppDigits((string) ($quotation->customer?->phone ?? ''));

        return $digits !== ''
            ? "https://wa.me/{$digits}?text={$text}"
            : "https://wa.me/?text={$text}";
    }

    public static function normalizeWhatsAppDigits(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (strlen($digits) === 10) {
            return '91'.$digits;
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return '91'.substr($digits, 1);
        }

        return $digits;
    }
}
