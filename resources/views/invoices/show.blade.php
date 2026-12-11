@extends('layouts.app')
@section('title', $invoice->invoice_number)

@section('content')
@php $sym = $profile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">Invoice {{ $invoice->invoice_number }}</h1>
        <p class="bp-page-sub">Issued {{ $invoice->issue_date?->format('M d, Y') }} · Due {{ $invoice->due_date?->format('M d, Y') }}</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <a href="{{ route('invoices.pdf', $invoice) }}" class="bp-btn bp-btn-primary">Download PDF</a>
        <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="bp-btn bp-btn-outline">Print View</a>
        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="bp-btn bp-btn-emerald">Send WhatsApp</a>
        <form method="POST" action="{{ route('invoices.send-email', $invoice) }}" style="display:inline;">
            @csrf
            <button type="submit" class="bp-btn bp-btn-soft">Email Invoice PDF</button>
        </form>
        <button type="button" onclick="navigator.clipboard&&navigator.clipboard.writeText('{{ $payUrl }}');this.textContent='Link Copied!';" class="bp-btn bp-btn-outline">Copy Payment Link</button>
        @if($invoice->balanceDue() > 0 && $invoice->status !== 'cancelled')
            <button type="button" data-modal-open="bpRecordPayModal" class="bp-btn bp-btn-emerald">+ Record Payment</button>
        @endif
        <a href="{{ route('invoices.index') }}" class="bp-btn bp-btn-outline">← All Invoices</a>
    </div>
</div>

<div class="bp-grid bp-grid-sidebar">
    <div class="bp-card">
        <div class="bp-card-body" style="padding:28px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px;padding-bottom:20px;border-bottom:1px solid var(--bp-border);">
                <div>
                    <div style="font-size:20px;font-weight:800;color:var(--bp-text);">{{ $profile->business_name }}</div>
                    <div style="font-size:13px;color:var(--bp-text-muted);">{{ $profile->address }}{{ $profile->city ? ', '.$profile->city : '' }}{{ $profile->state ? ', '.$profile->state : '' }}{{ $profile->state_code ? ' ('.$profile->state_code.')' : '' }}</div>
                    <div style="font-size:13px;color:var(--bp-text-muted);">{{ $profile->email }} · {{ $profile->phone }}</div>
                    @if($profile->tax_id)<div style="font-size:12px;font-weight:700;color:var(--bp-text);margin-top:2px;">GSTIN: {{ $profile->tax_id }}</div>@endif
                </div>
                <div style="text-align:right;">
                    <div style="font-size:22px;font-weight:800;color:var(--bp-primary);">{{ ($profile->tax_id || $invoice->gst_type) ? 'TAX INVOICE' : 'INVOICE' }}</div>
                    <div style="font-weight:700;">#{{ $invoice->invoice_number }}</div>
                    <span class="bp-badge bp-badge-indigo" style="margin-top:4px;">{{ strtoupper($invoice->status) }}</span>
                </div>
            </div>

            <div class="bp-grid bp-grid-2" style="margin:20px 0;">
                <div style="padding:14px;background:var(--bp-surface-alt);border-radius:10px;min-width:0;overflow-wrap:anywhere;">
                    <div style="font-size:11px;font-weight:700;color:var(--bp-text-muted);text-transform:uppercase;">Bill To</div>
                    <div style="font-weight:700;margin-top:4px;">{{ $invoice->customer?->name }}</div>
                    <div style="font-size:13px;color:var(--bp-text-muted);">{{ $invoice->customer?->company }}</div>
                    <div style="font-size:13px;color:var(--bp-text-muted);">{{ $invoice->customer?->email }}</div>
                    @if($invoice->customer?->gstin)<div style="font-size:12px;font-weight:600;margin-top:3px;">GSTIN: {{ $invoice->customer->gstin }}</div>@endif
                    @if($invoice->place_of_supply || $invoice->customer?->state)<div style="font-size:12px;color:var(--bp-text-muted);">Place of Supply: {{ $invoice->place_of_supply ?: $invoice->customer?->state }}</div>@endif
                </div>
                <div style="padding:14px;background:var(--bp-surface-alt);border-radius:10px;min-width:0;overflow-wrap:anywhere;">
                    <div style="font-size:11px;font-weight:700;color:var(--bp-text-muted);text-transform:uppercase;">Billing Summary</div>
                    <div style="font-size:13px;margin-top:4px;">Total: <strong>{{ $sym }}{{ number_format((float)$invoice->total_amount, 2) }}</strong></div>
                    <div style="font-size:13px;">Paid: <strong style="color:var(--bp-emerald);">{{ $sym }}{{ number_format((float)$invoice->paid_amount, 2) }}</strong></div>
                    <div style="font-size:13px;">Balance Due: <strong style="color:var(--bp-rose);">{{ $sym }}{{ number_format($invoice->balanceDue(), 2) }}</strong></div>
                </div>
            </div>

            <div class="bp-table-wrap">
                <table class="bp-table">
                    <thead><tr><th>Description</th><th>HSN/SAC</th><th>Qty</th><th>Unit Price</th><th style="text-align:right;">Line Total</th></tr></thead>
                    <tbody>
                    @foreach($invoice->items as $item)
                        <tr>
                            <td style="font-weight:600;">{{ $item->description }}</td>
                            <td style="color:var(--bp-text-muted);">{{ $item->hsn_sac ?: $item->product?->hsn_sac ?: '—' }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $sym }}{{ number_format((float)$item->unit_price, 2) }}</td>
                            <td style="text-align:right;font-weight:600;">{{ $sym }}{{ number_format((float)$item->total_price, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-top:20px;gap:20px;flex-wrap:wrap;">
                <div style="flex:1;min-width:220px;font-size:13px;color:var(--bp-text-muted);">
                    <strong>Notes:</strong><br>{{ $invoice->notes ?: 'Thank you for your business.' }}
                </div>
                <div style="width:280px;display:flex;flex-direction:column;gap:6px;">
                    <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><strong>{{ $sym }}{{ number_format((float)$invoice->subtotal, 2) }}</strong></div>
                    @if($invoice->gst_type === 'intra_state' || (float)$invoice->cgst_amount > 0 || (float)$invoice->sgst_amount > 0)
                        <div style="display:flex;justify-content:space-between;"><span>CGST ({{ number_format((float)$invoice->tax_rate / 2, 2) }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->cgst_amount, 2) }}</span></div>
                        <div style="display:flex;justify-content:space-between;"><span>SGST ({{ number_format((float)$invoice->tax_rate / 2, 2) }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->sgst_amount, 2) }}</span></div>
                    @elseif($invoice->gst_type === 'inter_state' || (float)$invoice->igst_amount > 0)
                        <div style="display:flex;justify-content:space-between;"><span>IGST ({{ $invoice->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->igst_amount, 2) }}</span></div>
                    @else
                        <div style="display:flex;justify-content:space-between;"><span>Tax ({{ $invoice->tax_rate }}%)</span><span>{{ $sym }}{{ number_format((float)$invoice->tax_amount, 2) }}</span></div>
                    @endif
                    <div style="display:flex;justify-content:space-between;"><span>Discount</span><span>-{{ $sym }}{{ number_format((float)$invoice->discount_amount, 2) }}</span></div>
                    <div style="display:flex;justify-content:space-between;font-size:17px;font-weight:800;border-top:1px solid var(--bp-border);padding-top:8px;">
                        <span>Balance Due</span><span style="color:var(--bp-primary);">{{ $sym }}{{ number_format($invoice->balanceDue(), 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:18px;">
        <div class="bp-card">
            <div class="bp-card-head">
                <h2 class="bp-card-title">UPI QR &amp; Payment Link</h2>
                @if($profile->upi_qr_image)
                    <span class="bp-badge bp-badge-emerald">Merchant QR</span>
                @elseif($profile->upi_id)
                    <span class="bp-badge bp-badge-emerald">UPI Ready</span>
                @else
                    <span class="bp-badge bp-badge-amber">Set UPI ID</span>
                @endif
            </div>
            <div class="bp-card-body" style="text-align:center;">
                <div style="display:inline-block;padding:10px;background:#ffffff;border:1px solid var(--bp-border);border-radius:12px;">
                    @if($profile->upi_qr_image)
                        <img src="{{ asset($profile->upi_qr_image) }}" alt="Scan to pay with any UPI app" style="width:190px;height:190px;object-fit:contain;display:block;border-radius:8px;">
                    @else
                        {!! $qrSvg !!}
                    @endif
                </div>
                <div style="margin-top:10px;font-size:12.5px;color:var(--bp-text-muted);">
                    @if($profile->upi_qr_image)
                        Scan to pay with any UPI app<br>
                        @if($profile->upi_id)<strong style="color:var(--bp-text);">UPI ID: {{ $profile->upi_id }}</strong>@endif
                    @elseif($profile->upi_id)
                        Scan with GPay / PhonePe / Paytm<br>
                        <strong style="color:var(--bp-text);">UPI ID: {{ $profile->upi_id }}</strong>
                    @else
                        QR opens customer payment link.<br>
                        <a href="{{ route('business.profile') }}" style="color:var(--bp-primary);font-weight:600;">Add your UPI ID in Business Profile</a> for direct UPI scan &amp; pay.
                    @endif
                </div>
                @if($upiUri && $invoice->balanceDue() > 0)
                    <div style="margin-top:8px;">
                        <a href="{{ $upiUri }}" class="bp-btn bp-btn-sm bp-btn-primary" style="width:100%;">Open UPI App ({{ $sym }}{{ number_format($invoice->balanceDue(), 2) }})</a>
                    </div>
                @endif
                <div style="margin-top:10px;display:flex;gap:6px;">
                    <input type="text" readonly value="{{ $payUrl }}" class="bp-input" style="font-size:12px;">
                    <a href="{{ $payUrl }}" target="_blank" rel="noopener" class="bp-btn bp-btn-sm bp-btn-outline">Open</a>
                </div>
                <div style="margin-top:8px;display:flex;justify-content:space-between;font-size:11.5px;color:var(--bp-text-muted);">
                    <span>{{ $invoice->emailed_at ? 'Emailed '.$invoice->emailed_at->diffForHumans() : 'Not emailed yet' }}</span>
                    <span>{{ $invoice->payment_link_viewed_at ? 'Link viewed' : 'Link awaiting view' }}</span>
                </div>
            </div>
        </div>

        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Payment History</h2></div>
            <div class="bp-card-body" style="padding:12px 18px;">
                @forelse($invoice->payments as $pay)
                    <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                        <div>
                            <div style="font-weight:600;font-size:13px;">{{ $pay->payment_number }}</div>
                            <div style="font-size:11.5px;color:var(--bp-text-muted);">{{ $pay->payment_date?->format('M d, Y') }} · {{ str_replace('_', ' ', $pay->payment_method) }}</div>
                        </div>
                        <strong style="color:var(--bp-emerald);">{{ $sym }}{{ number_format((float)$pay->amount, 2) }}</strong>
                    </div>
                @empty
                    <div style="padding:16px;text-align:center;color:var(--bp-text-muted);font-size:13px;">No payments recorded yet.</div>
                @endforelse
            </div>
        </div>

        <div class="bp-card">
            <div class="bp-card-head"><h2 class="bp-card-title">Manual Status Override</h2></div>
            <div class="bp-card-body">
                <form method="POST" action="{{ route('invoices.update-status', $invoice) }}" style="display:flex;gap:8px;">
                    @csrf @method('PATCH')
                    <select name="status" class="bp-select">
                        @foreach(['unpaid', 'overdue', 'draft', 'cancelled'] as $st)
                            <option value="{{ $st }}" @selected($invoice->status === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="bp-btn bp-btn-outline">Save</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Record Payment Modal -->
<div id="bpRecordPayModal" class="bp-modal-backdrop">
    <div class="bp-modal">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Record Payment for {{ $invoice->invoice_number }}</h2>
            <button type="button" data-modal-close style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" action="{{ route('finance.payments.store') }}" class="bp-card-body" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
            <div class="bp-field">
                <label class="bp-label">Amount ({{ $sym }}) *</label>
                <input type="number" step="0.01" min="0.01" max="{{ $invoice->balanceDue() }}" name="amount" value="{{ number_format($invoice->balanceDue(), 2, '.', '') }}" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Payment Method *</label>
                <select name="payment_method" class="bp-select">
                    @foreach(\App\Models\Payment::METHODS as $m)
                        <option value="{{ $m }}">{{ strtoupper(str_replace('_', ' ', $m)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="bp-field">
                <label class="bp-label">Payment Date *</label>
                <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" class="bp-input" required>
            </div>
            <div class="bp-field">
                <label class="bp-label">Transaction Reference</label>
                <input type="text" name="reference" placeholder="ACH / UTR / Card Auth #" class="bp-input">
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:6px;">
                <button type="button" data-modal-close class="bp-btn bp-btn-outline">Cancel</button>
                <button type="submit" class="bp-btn bp-btn-emerald">Confirm Payment</button>
            </div>
        </form>
    </div>
</div>
@endsection
