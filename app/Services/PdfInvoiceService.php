<?php

namespace App\Services;

use App\Models\BusinessProfile;
use App\Models\Invoice;

/**
 * Pure-PHP PDF 1.4 generator for BizPilot invoices.
 * Produces standards-compliant downloadable PDF files with zero external dependencies.
 */
class PdfInvoiceService
{
    private array $pages = [];
    private string $currentStream = '';
    private float $pageWidth = 595.28;  // A4 width in pt
    private float $pageHeight = 841.89; // A4 height in pt

    public function generateInvoicePdf(Invoice $invoice): string
    {
        $invoice->loadMissing(['customer', 'items', 'payments']);
        $profile = ($invoice->business_id ? BusinessProfile::find($invoice->business_id) : null) ?? BusinessProfile::current();
        $currency = $profile->currency_symbol ?: '₹';
        if ($currency === '₹') {
            $currency = 'Rs. ';
        } elseif ($currency === '€') {
            $currency = 'EUR ';
        } elseif ($currency === '£') {
            $currency = 'GBP ';
        }

        $this->pages = [];
        $this->startNewPage();

        // Top accent header banner
        $this->drawRect(0, $this->pageHeight - 92, $this->pageWidth, 92, [0.059, 0.090, 0.165]);
        $this->drawRect(0, $this->pageHeight - 96, $this->pageWidth, 4, [0.310, 0.275, 0.898]);

        // Business Name & Tagline
        $this->drawText(40, $this->pageHeight - 36, $profile->business_name ?: 'BizPilot Technologies', 18, true, [1, 1, 1]);
        $this->drawText(40, $this->pageHeight - 54, $profile->tagline ?: 'AI-Powered Business Operations Platform', 9, false, [0.78, 0.82, 0.90]);
        $bizState = $profile->state ? $profile->state.($profile->state_code ? ' ('.$profile->state_code.')' : '') : null;
        $contactLine = collect([
            $profile->tax_id ? 'GSTIN: '.$profile->tax_id : null,
            $bizState ? 'State: '.$bizState : null,
            $profile->email,
            $profile->phone,
        ])->filter()->implode('  |  ');
        if ($contactLine !== '') {
            $this->drawText(40, $this->pageHeight - 72, $this->truncate($contactLine, 84), 8, false, [0.65, 0.70, 0.80]);
        }

        // TAX INVOICE badge on right
        $this->drawTextRight($this->pageWidth - 40, $this->pageHeight - 38, 'TAX INVOICE', 18, true, [1, 1, 1]);
        $this->drawTextRight($this->pageWidth - 40, $this->pageHeight - 58, '#'.$invoice->invoice_number, 11, true, [0.65, 0.71, 0.99]);
        $this->drawTextRight($this->pageWidth - 40, $this->pageHeight - 75, 'Status: '.strtoupper($invoice->status), 9, true, [0.95, 0.96, 1.0]);

        $y = $this->pageHeight - 126;

        // Bill To & Invoice Metadata Cards
        $this->drawRect(40, $y - 90, 250, 90, [0.973, 0.980, 0.988], [0.886, 0.910, 0.941]);
        $this->drawRect(305, $y - 90, 250, 90, [0.973, 0.980, 0.988], [0.886, 0.910, 0.941]);

        $this->drawText(52, $y - 16, 'BILL TO', 8, true, [0.39, 0.45, 0.55]);
        $customer = $invoice->customer;
        $this->drawText(52, $y - 32, $customer?->name ?? 'Customer', 11, true, [0.06, 0.09, 0.16]);
        $this->drawText(52, $y - 46, $customer?->company ?: ($customer?->email ?? ''), 9, false, [0.28, 0.33, 0.41]);
        $addr = collect([$customer?->address, $customer?->city, $customer?->state, $customer?->country])->filter()->implode(', ');
        $this->drawText(52, $y - 59, $this->truncate($addr ?: ($customer?->phone ?? ''), 42), 8.5, false, [0.39, 0.45, 0.55]);
        $custGst = $customer?->gstin ? 'GSTIN: '.$customer->gstin : ($customer?->email ?? '');
        if ($custGst !== '') {
            $this->drawText(52, $y - 74, $this->truncate($custGst, 42), 8.5, true, [0.28, 0.33, 0.41]);
        }

        $this->drawText(317, $y - 16, 'INVOICE & GST DETAILS', 8, true, [0.39, 0.45, 0.55]);
        $this->drawText(317, $y - 32, 'Issue / Due:', 8.5, false, [0.39, 0.45, 0.55]);
        $this->drawTextRight(543, $y - 32, ($invoice->issue_date?->format('d M Y') ?? '-').' / '.($invoice->due_date?->format('d M Y') ?? '-'), 8.5, true, [0.06, 0.09, 0.16]);
        $this->drawText(317, $y - 47, 'Place of Supply:', 8.5, false, [0.39, 0.45, 0.55]);
        $supplyText = $invoice->place_of_supply ?: ($customer?->state ?: ($profile->state ?: 'Local'));
        $this->drawTextRight(543, $y - 47, $this->truncate($supplyText, 24), 8.5, true, [0.06, 0.09, 0.16]);
        $this->drawText(317, $y - 62, 'GST Type:', 8.5, false, [0.39, 0.45, 0.55]);
        $gstLabel = $invoice->gst_type === 'inter_state' ? 'IGST (Inter-State)' : ($invoice->gst_type === 'none' ? 'Zero Tax' : 'CGST + SGST (Intra)');
        $this->drawTextRight(543, $y - 62, $gstLabel, 8.5, true, [0.06, 0.09, 0.16]);
        $this->drawText(317, $y - 77, 'Balance Due:', 8.5, false, [0.39, 0.45, 0.55]);
        $this->drawTextRight(543, $y - 77, $currency.number_format($invoice->balanceDue(), 2), 9.5, true, [0.31, 0.27, 0.90]);

        $y -= 114;

        // Table Header
        $this->drawTableHeader($y);
        $y -= 24;

        // Table Rows
        $rowIndex = 0;
        foreach ($invoice->items as $item) {
            if ($y < 150) {
                $this->pages[] = $this->currentStream;
                $this->startNewPage();
                $y = $this->pageHeight - 60;
                $this->drawTableHeader($y);
                $y -= 24;
            }

            if ($rowIndex % 2 === 1) {
                $this->drawRect(40, $y - 18, 515, 22, [0.976, 0.980, 0.988]);
            }

            $this->drawText(50, $y - 11, $this->truncate((string) $item->description, 38), 9, false, [0.12, 0.16, 0.23]);
            $this->drawText(278, $y - 11, $item->hsn_sac ?: '-', 8.5, false, [0.39, 0.45, 0.55]);
            $this->drawTextRight(375, $y - 11, (string) $item->quantity, 9, false, [0.28, 0.33, 0.41]);
            $this->drawTextRight(460, $y - 11, $currency.number_format((float) $item->unit_price, 2), 9, false, [0.28, 0.33, 0.41]);
            $this->drawTextRight(545, $y - 11, $currency.number_format((float) $item->total_price, 2), 9, true, [0.06, 0.09, 0.16]);

            $this->drawLine(40, $y - 18, 555, $y - 18, [0.90, 0.92, 0.95]);
            $y -= 24;
            $rowIndex++;
        }

        if ($y < 205) {
            $this->pages[] = $this->currentStream;
            $this->startNewPage();
            $y = $this->pageHeight - 70;
        }

        $y -= 14;

        // Totals Summary Box on Right (with CGST/SGST or IGST breakdown)
        $isIntra = ($invoice->gst_type !== 'inter_state' && ((float) $invoice->cgst_amount > 0 || (float) $invoice->sgst_amount > 0));
        $boxHeight = $isIntra ? 132 : 114;
        $this->drawRect(325, $y - $boxHeight, 230, $boxHeight + 4, [0.973, 0.980, 0.988], [0.886, 0.910, 0.941]);

        $ty = $y - 16;
        $this->drawText(338, $ty, 'Taxable Subtotal', 9, false, [0.39, 0.45, 0.55]);
        $this->drawTextRight(543, $ty, $currency.number_format((float) $invoice->subtotal, 2), 9, true, [0.06, 0.09, 0.16]);
        $ty -= 17;

        if ((float) $invoice->discount_amount > 0) {
            $this->drawText(338, $ty, 'Discount', 9, false, [0.39, 0.45, 0.55]);
            $this->drawTextRight(543, $ty, '-'.$currency.number_format((float) $invoice->discount_amount, 2), 9, true, [0.86, 0.15, 0.15]);
            $ty -= 17;
        }

        if ($isIntra) {
            $halfRate = number_format((float) $invoice->tax_rate / 2, 1);
            $this->drawText(338, $ty, "CGST ({$halfRate}%)", 9, false, [0.39, 0.45, 0.55]);
            $this->drawTextRight(543, $ty, $currency.number_format((float) $invoice->cgst_amount, 2), 9, true, [0.06, 0.09, 0.16]);
            $ty -= 17;
            $this->drawText(338, $ty, "SGST ({$halfRate}%)", 9, false, [0.39, 0.45, 0.55]);
            $this->drawTextRight(543, $ty, $currency.number_format((float) $invoice->sgst_amount, 2), 9, true, [0.06, 0.09, 0.16]);
            $ty -= 14;
        } elseif ($invoice->gst_type === 'inter_state' && (float) $invoice->igst_amount > 0) {
            $this->drawText(338, $ty, 'IGST ('.number_format((float) $invoice->tax_rate, 1).'%)', 9, false, [0.39, 0.45, 0.55]);
            $this->drawTextRight(543, $ty, $currency.number_format((float) $invoice->igst_amount, 2), 9, true, [0.06, 0.09, 0.16]);
            $ty -= 14;
        } else {
            $this->drawText(338, $ty, 'GST ('.number_format((float) $invoice->tax_rate, 1).'%)', 9, false, [0.39, 0.45, 0.55]);
            $this->drawTextRight(543, $ty, $currency.number_format((float) $invoice->tax_amount, 2), 9, true, [0.06, 0.09, 0.16]);
            $ty -= 14;
        }

        $this->drawLine(338, $ty, 543, $ty, [0.80, 0.84, 0.88]);
        $ty -= 16;

        $this->drawText(338, $ty, 'Total Amount', 10.5, true, [0.06, 0.09, 0.16]);
        $this->drawTextRight(543, $ty, $currency.number_format((float) $invoice->total_amount, 2), 11, true, [0.31, 0.27, 0.90]);
        $ty -= 16;

        $this->drawText(338, $ty, 'Paid / Balance', 8.5, false, [0.39, 0.45, 0.55]);
        $this->drawTextRight(
            543,
            $ty,
            $currency.number_format((float) $invoice->paid_amount, 2).' / '.$currency.number_format($invoice->balanceDue(), 2),
            8.5,
            true,
            [0.05, 0.58, 0.53]
        );

        // Notes & UPI on Left
        $noteStart = $y - 16;
        if ($profile->upi_id && $invoice->balanceDue() > 0) {
            $this->drawText(40, $noteStart, 'UPI PAYMENT ID: '.strtoupper((string) $profile->upi_id), 8.5, true, [0.31, 0.27, 0.90]);
            $noteStart -= 16;
        }
        if ($invoice->notes) {
            $this->drawText(40, $noteStart, 'NOTES & PAYMENT INSTRUCTIONS', 8.5, true, [0.39, 0.45, 0.55]);
            $lines = $this->wrapText((string) $invoice->notes, 48);
            $ny = $noteStart - 16;
            foreach (array_slice($lines, 0, 5) as $line) {
                $this->drawText(40, $ny, $line, 9, false, [0.28, 0.33, 0.41]);
                $ny -= 13;
            }
        }

        // Footer
        $footer = $profile->invoice_footer_notes ?: 'Thank you for your business! Generated by BizPilot Smart Billing.';
        $this->drawLine(40, 56, 555, 56, [0.88, 0.91, 0.94]);
        $this->drawText(40, 38, $this->truncate($footer, 95), 8.5, false, [0.45, 0.51, 0.60]);
        $this->drawTextRight(555, 38, 'BizPilot Operations Platform', 8.5, true, [0.31, 0.27, 0.90]);

        $this->pages[] = $this->currentStream;

        return $this->compilePdf();
    }

    public function generateFinancialReportPdf(array $report): string
    {
        $profile = BusinessProfile::current();
        $currency = $profile->currency_symbol ?: '₹';
        if ($currency === '₹') {
            $currency = 'Rs. ';
        } elseif ($currency === '€') {
            $currency = 'EUR ';
        } elseif ($currency === '£') {
            $currency = 'GBP ';
        }

        $this->pages = [];
        $this->startNewPage();

        // Banner
        $this->drawRect(0, $this->pageHeight - 88, $this->pageWidth, 88, [0.059, 0.090, 0.165]);
        $this->drawRect(0, $this->pageHeight - 92, $this->pageWidth, 4, [0.310, 0.275, 0.898]);
        $this->drawText(40, $this->pageHeight - 38, $profile->business_name ?: 'BizPilot', 17, true, [1, 1, 1]);
        $this->drawText(40, $this->pageHeight - 56, 'Business Performance & Financial Analytics Report', 9.5, false, [0.78, 0.82, 0.90]);
        $this->drawTextRight($this->pageWidth - 40, $this->pageHeight - 40, 'REPORT', 20, true, [1, 1, 1]);
        $this->drawTextRight($this->pageWidth - 40, $this->pageHeight - 58, ($report['start'] ?? '').' to '.($report['end'] ?? ''), 9, false, [0.65, 0.71, 0.99]);

        $y = $this->pageHeight - 122;

        // KPI Summary Grid
        $kpis = [
            ['Sales Revenue', $currency.number_format((float) ($report['salesRevenue'] ?? 0), 2)],
            ['Other Income', $currency.number_format((float) ($report['otherIncome'] ?? 0), 2)],
            ['Total Expenses', $currency.number_format((float) ($report['expensesTotal'] ?? 0), 2)],
            ['Net Profit', $currency.number_format((float) ($report['netProfit'] ?? 0), 2).' ('.($report['profitMargin'] ?? 0).'%)'],
        ];

        foreach ($kpis as $idx => [$lbl, $val]) {
            $x = 40 + ($idx * 130);
            $this->drawRect($x, $y - 46, 122, 46, [0.973, 0.980, 0.988], [0.886, 0.910, 0.941]);
            $this->drawText($x + 8, $y - 16, $lbl, 8, true, [0.39, 0.45, 0.55]);
            $this->drawText($x + 8, $y - 34, $this->truncate($val, 19), 9.5, true, [0.06, 0.09, 0.16]);
        }

        $y -= 74;
        $this->drawText(40, $y, 'SALES TRANSACTIONS SUMMARY', 10, true, [0.06, 0.09, 0.16]);
        $y -= 16;

        $this->drawRect(40, $y - 20, 515, 22, [0.059, 0.090, 0.165]);
        $this->drawText(50, $y - 13, 'SALE #', 8.5, true, [1, 1, 1]);
        $this->drawText(155, $y - 13, 'DATE', 8.5, true, [1, 1, 1]);
        $this->drawText(245, $y - 13, 'CUSTOMER', 8.5, true, [1, 1, 1]);
        $this->drawText(415, $y - 13, 'STATUS', 8.5, true, [1, 1, 1]);
        $this->drawTextRight(545, $y - 13, 'TOTAL', 8.5, true, [1, 1, 1]);
        $y -= 24;

        $sales = $report['sales'] ?? [];
        foreach ($sales as $idx => $s) {
            if ($y < 90) {
                $this->pages[] = $this->currentStream;
                $this->startNewPage();
                $y = $this->pageHeight - 60;
            }
            if ($idx % 2 === 1) {
                $this->drawRect(40, $y - 16, 515, 20, [0.976, 0.980, 0.988]);
            }
            $this->drawText(50, $y - 10, (string) $s->sale_number, 8.5, true, [0.12, 0.16, 0.23]);
            $this->drawText(155, $y - 10, (string) ($s->sale_date?->toDateString() ?? '-'), 8.5, false, [0.28, 0.33, 0.41]);
            $this->drawText(245, $y - 10, $this->truncate((string) ($s->customer?->name ?? 'Customer'), 28), 8.5, false, [0.12, 0.16, 0.23]);
            $this->drawText(415, $y - 10, strtoupper((string) $s->status), 8, true, [0.31, 0.27, 0.90]);
            $this->drawTextRight(545, $y - 10, $currency.number_format((float) $s->total_amount, 2), 8.5, true, [0.06, 0.09, 0.16]);
            $y -= 20;
        }

        $this->drawLine(40, 56, 555, 56, [0.88, 0.91, 0.94]);
        $this->drawText(40, 38, 'Generated on '.now()->format('M d, Y H:i').' by BizPilot Analytics', 8.5, false, [0.45, 0.51, 0.60]);

        $this->pages[] = $this->currentStream;

        return $this->compilePdf();
    }

    private function startNewPage(): void
    {
        $this->currentStream = '';
    }

    private function drawTableHeader(float $y): void
    {
        $this->drawRect(40, $y - 20, 515, 22, [0.059, 0.090, 0.165]);
        $this->drawText(50, $y - 13, 'DESCRIPTION', 8.5, true, [1, 1, 1]);
        $this->drawText(278, $y - 13, 'HSN/SAC', 8.5, true, [1, 1, 1]);
        $this->drawTextRight(375, $y - 13, 'QTY', 8.5, true, [1, 1, 1]);
        $this->drawTextRight(460, $y - 13, 'UNIT PRICE', 8.5, true, [1, 1, 1]);
        $this->drawTextRight(545, $y - 13, 'LINE TOTAL', 8.5, true, [1, 1, 1]);
    }

    private function drawRect(float $x, float $y, float $w, float $h, array $fillRgb, ?array $strokeRgb = null): void
    {
        $cmd = sprintf("q\n%.3F %.3F %.3F rg\n", $fillRgb[0], $fillRgb[1], $fillRgb[2]);
        if ($strokeRgb !== null) {
            $cmd .= sprintf("%.3F %.3F %.3F RG\n0.7 w\n%.2F %.2F %.2F %.2F re B\nQ\n",
                $strokeRgb[0], $strokeRgb[1], $strokeRgb[2], $x, $y, $w, $h
            );
        } else {
            $cmd .= sprintf("%.2F %.2F %.2F %.2F re f\nQ\n", $x, $y, $w, $h);
        }
        $this->currentStream .= $cmd;
    }

    private function drawLine(float $x1, float $y1, float $x2, float $y2, array $rgb): void
    {
        $this->currentStream .= sprintf(
            "q\n%.3F %.3F %.3F RG\n0.6 w\n%.2F %.2F m %.2F %.2F l S\nQ\n",
            $rgb[0], $rgb[1], $rgb[2], $x1, $y1, $x2, $y2
        );
    }

    private function drawText(float $x, float $y, string $text, float $size = 10, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $font = $bold ? 'F2' : 'F1';
        $safe = $this->escapePdfText($text);
        $this->currentStream .= sprintf(
            "BT\n/%s %.2F Tf\n%.3F %.3F %.3F rg\n1 0 0 1 %.2F %.2F Tm\n(%s) Tj\nET\n",
            $font, $size, $rgb[0], $rgb[1], $rgb[2], $x, $y, $safe
        );
    }

    private function drawTextRight(float $rightX, float $y, string $text, float $size = 10, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $approxWidth = strlen($this->sanitizeAscii($text)) * $size * ($bold ? 0.54 : 0.50);
        $this->drawText(max(40, $rightX - $approxWidth), $y, $text, $size, $bold, $rgb);
    }

    private function sanitizeAscii(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $clean = $converted !== false ? $converted : $text;

        return preg_replace('/[^\x20-\x7E]/', ' ', $clean) ?? '';
    }

    private function escapePdfText(string $text): string
    {
        $ascii = $this->sanitizeAscii($text);

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    private function truncate(string $text, int $max): string
    {
        return strlen($text) > $max ? substr($text, 0, $max - 3).'...' : $text;
    }

    private function wrapText(string $text, int $width): array
    {
        return explode("\n", wordwrap(trim($text), $width, "\n", true));
    }

    private function compilePdf(): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Helvetica, 4: Helvetica-Bold
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

        $pageObjectIds = [];
        $nextId = 5;

        foreach ($this->pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageObjectIds[] = $pageId;

            $objects[$contentId] = "<< /Length ".strlen($stream)." >>\nstream\n".$stream."\nendstream";
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                $this->pageWidth,
                $this->pageHeight,
                $contentId
            );
        }

        $kids = implode(' ', array_map(fn ($id) => $id.' 0 R', $pageObjectIds));
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = sprintf("<< /Type /Pages /Kids [%s] /Count %d >>", $kids, count($pageObjectIds));

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjects = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjects}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjects; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjects} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
