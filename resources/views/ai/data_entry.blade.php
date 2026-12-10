@extends('layouts.app')
@section('title', 'AI Smart Data Entry & Business Analysis')

@section('content')
@php $sym = $businessProfile->currency_symbol ?? '₹'; @endphp

<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">AI Smart Data Entry & Business Analysis</h1>
        <p class="bp-page-sub">{{ $aiStatus['label'] }}</p>
    </div>
    <a href="{{ route('ai.assistant') }}" class="bp-btn bp-btn-outline">Open AI Chat →</a>
</div>

<div class="bp-grid bp-grid-2" style="margin-bottom:22px;">
    <!-- AI Smart Data Entry -->
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">AI Smart Data Entry &amp; Receipt/Bill OCR Scanner</h2>
            <span class="bp-badge bp-badge-emerald">Preview Before Save</span>
        </div>
        <div class="bp-card-body">
            <form method="POST" action="{{ route('ai.data-entry.parse') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:12px;">
                @csrf
                <div class="bp-field">
                    <label class="bp-label">Upload Receipt / Bill Image, PDF, TXT or CSV (Optional OCR Scan)</label>
                    <input type="file" name="receipt_file" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.csv" class="bp-input">
                    <div style="font-size:11.5px;color:var(--bp-text-muted);">Scans TXT/CSV/PDF streams directly, and uses AI Vision when OpenAI/Gemini API key is enabled in Settings.</div>
                </div>
                <div class="bp-field">
                    <label class="bp-label">Or Paste WhatsApp Note, Receipt Text, Lead, or Hindi/English Entry</label>
                    <textarea name="raw_text" rows="4" class="bp-textarea" placeholder="Examples:
- Neha Kapoor, Horizon Tech, neha@horizon.in, 9876501234, vip
- Expense 1450 for BlueDart Courier shipping
- Income 8500 for Annual ERP Support consulting
- Task: Follow up with Zenith Retail tomorrow high">{{ $rawText ?? '' }}</textarea>
                </div>
                <button type="submit" class="bp-btn bp-btn-primary">Scan Receipt / Extract Structured Data</button>
            </form>

            @isset($parsed)
                <div style="margin-top:20px;padding:16px;border-radius:12px;border:1px solid var(--bp-primary);background:var(--bp-primary-soft);">
                    <div style="font-weight:700;margin-bottom:10px;">AI Detected: {{ $parsed['label'] }} (Confirm before saving)</div>
                    @if(!empty($receiptPreviewUrl))
                        <img src="{{ $receiptPreviewUrl }}" alt="Scanned Receipt" style="max-height:140px;border-radius:8px;border:1px solid var(--bp-border);margin-bottom:10px;display:block;">
                    @endif
                    @if(!empty($parsed['ocr_text']))
                        <div style="font-size:11.5px;color:var(--bp-text-muted);background:var(--bp-surface-alt);border:1px solid var(--bp-border);padding:8px 10px;border-radius:8px;margin-bottom:10px;max-height:80px;overflow:auto;">
                            <strong>Extracted OCR Text:</strong> {{ $parsed['ocr_text'] }}
                        </div>
                    @endif
                    <form method="POST" action="{{ route('ai.data-entry.commit') }}" style="display:flex;flex-direction:column;gap:10px;">
                        @csrf
                        <input type="hidden" name="entity" value="{{ $parsed['entity'] }}">
                        @foreach($parsed['fields'] as $key => $val)
                            <div class="bp-field">
                                <label class="bp-label">{{ ucwords(str_replace('_', ' ', $key)) }}</label>
                                <input type="text" name="{{ $key }}" value="{{ $val }}" class="bp-input" {{ in_array($key, ['vendor','company','email','phone','source'], true) ? '' : 'required' }}>
                            </div>
                        @endforeach
                        <button type="submit" class="bp-btn bp-btn-emerald">Confirm &amp; Save to Database</button>
                    </form>
                </div>
            @endisset
        </div>
    </div>

    <!-- AI Business Health Analysis -->
    <div class="bp-card">
        <div class="bp-card-head">
            <h2 class="bp-card-title">AI Business Analysis & Health Score</h2>
            <span class="bp-badge {{ $analysis['health_score'] >= 75 ? 'bp-badge-emerald' : ($analysis['health_score'] >= 50 ? 'bp-badge-amber' : 'bp-badge-rose') }}">
                Score: {{ $analysis['health_score'] }} / 100
            </span>
        </div>
        <div class="bp-card-body" style="display:flex;flex-direction:column;gap:14px;">
            <div class="bp-grid bp-grid-2">
                <div style="padding:12px;background:var(--bp-surface-alt);border-radius:10px;">
                    <div style="font-size:11.5px;color:var(--bp-text-muted);">Net Profit Margin</div>
                    <div style="font-size:20px;font-weight:800;color:{{ $analysis['margin'] >= 0 ? 'var(--bp-emerald)' : 'var(--bp-rose)' }};">{{ $analysis['margin'] }}%</div>
                    <div style="font-size:12px;color:var(--bp-text-muted);">Net: {{ $sym }}{{ number_format($analysis['net_profit'], 2) }}</div>
                </div>
                <div style="padding:12px;background:var(--bp-surface-alt);border-radius:10px;">
                    <div style="font-size:11.5px;color:var(--bp-text-muted);">MoM Sales Growth</div>
                    <div style="font-size:20px;font-weight:800;">{{ $analysis['mom_growth'] >= 0 ? '+' : '' }}{{ $analysis['mom_growth'] }}%</div>
                    <div style="font-size:12px;color:var(--bp-text-muted);">Collection: {{ $analysis['collection_rate'] }}%</div>
                </div>
                <div style="padding:12px;background:var(--bp-surface-alt);border-radius:10px;">
                    <div style="font-size:11.5px;color:var(--bp-text-muted);">Stock Health</div>
                    <div style="font-size:20px;font-weight:800;">{{ $analysis['stock_health'] }}%</div>
                    <div style="font-size:12px;color:var(--bp-text-muted);">{{ $analysis['low_stock_count'] }} low stock SKUs</div>
                </div>
                <div style="padding:12px;background:var(--bp-surface-alt);border-radius:10px;">
                    <div style="font-size:11.5px;color:var(--bp-text-muted);">Procurement Spend</div>
                    <div style="font-size:20px;font-weight:800;">{{ $sym }}{{ number_format($analysis['purchase_spend'], 2) }}</div>
                    <div style="font-size:12px;color:var(--bp-text-muted);">{{ $analysis['overdue_count'] }} overdue bills</div>
                </div>
            </div>

            <div>
                <div style="font-size:12px;font-weight:700;color:var(--bp-text-muted);text-transform:uppercase;margin-bottom:8px;">AI Strategic Recommendations</div>
                <ul style="margin:0;padding-left:18px;display:flex;flex-direction:column;gap:6px;font-size:13.5px;">
                    @foreach($analysis['recommendations'] as $rec)
                        <li>{{ $rec }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
