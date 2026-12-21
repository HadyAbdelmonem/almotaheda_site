<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>فاتورة {{ $order->order_number }}</title>
    <style>
        /* Standalone document on purpose: it prints on its own, with no site
           chrome, and keeps the shop's look — navy band, gold rule, hairlines,
           Cairo, Latin digits in tabular figures. */
        /* The shop's own faces since the design pass (21 Dec 2026): the sheet
           and the site must not look like two different shops. Cairo stays as
           the fallback so a slow font never changes the print metrics. */
        @font-face { font-family: 'IBM Plex Sans Arabic'; font-weight: 400; font-display: swap; src: url('/fonts/ibm-plex-sans-arabic-400.woff2') format('woff2'); }
        @font-face { font-family: 'IBM Plex Sans Arabic'; font-weight: 500; font-display: swap; src: url('/fonts/ibm-plex-sans-arabic-500.woff2') format('woff2'); }
        @font-face { font-family: 'IBM Plex Sans Arabic'; font-weight: 600; font-display: swap; src: url('/fonts/ibm-plex-sans-arabic-600.woff2') format('woff2'); }
        @font-face { font-family: 'IBM Plex Sans Arabic'; font-weight: 700; font-display: swap; src: url('/fonts/ibm-plex-sans-arabic-700.woff2') format('woff2'); }

        * { box-sizing: border-box; }
        body { margin: 0; background: #f6f9fd; color: #0e2340;
            font-family: 'IBM Plex Sans Arabic', 'Cairo', system-ui, sans-serif; font-size: 13px; line-height: 1.7; }
        .sheet { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff;
            box-shadow: 0 1px 3px rgba(14, 35, 64, .12); }
        .band { background: #0e2340; color: #fff; padding: 14mm 14mm 10mm; display: flex;
            align-items: flex-start; justify-content: space-between; gap: 12mm; }
        .band__name { font-size: 20px; font-weight: 800; margin: 0; }
        .band__latin { font-size: 10px; letter-spacing: .16em; color: #c49a45; margin: 2px 0 0; }
        .band__meta { text-align: left; font-size: 11.5px; color: rgba(255, 255, 255, .82); }
        .band__meta b { display: block; font-size: 13px; color: #fff; font-weight: 800; }
        .rule { height: 3px; background: #c49a45; }
        .body { padding: 10mm 14mm 14mm; }
        h1 { font-size: 17px; font-weight: 800; margin: 0 0 2px; }
        h2 { font-size: 12px; font-weight: 800; color: #6b7280; margin: 0 0 6px;
            letter-spacing: .02em; text-transform: none; }
        .cols { display: flex; gap: 10mm; margin-bottom: 8mm; }
        .col { flex: 1 1 0; min-width: 0; }
        .muted { color: #6b7280; font-size: 11.5px; }
        .num { font-variant-numeric: tabular-nums; unicode-bidi: isolate; direction: ltr; display: inline-block; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: #0e2340; color: #fff; font-size: 11.5px; font-weight: 700;
            text-align: right; padding: 7px 8px; }
        tbody td { border-bottom: 1px solid #e5e6e2; padding: 8px; vertical-align: top; }
        tbody tr:last-child td { border-bottom: 1px solid #0e2340; }
        .totals { width: 62mm; margin-inline-start: auto; margin-top: 6mm; }
        .totals tr td, .totals tr th { border: 0; padding: 5px 0; font-size: 12.5px; }
        .totals tr th { text-align: right; font-weight: 600; color: #3f4a58; }
        .totals tr td { text-align: left; font-variant-numeric: tabular-nums; }
        .totals tr.grand th, .totals tr.grand td { border-top: 1px solid #0e2340; padding-top: 7px;
            font-size: 14px; font-weight: 800; color: #0e2340; }
        .foot { margin-top: 10mm; border-top: 1px solid #e5e6e2; padding-top: 5mm;
            display: flex; justify-content: space-between; gap: 10mm; font-size: 11px; color: #6b7280; }
        .print { position: fixed; inset-block-start: 12px; inset-inline-start: 12px; padding: 8px 16px;
            border: 0; border-radius: 6px; background: #c49a45; color: #0b2545; font: inherit; font-weight: 800; cursor: pointer; }
        /* On a phone the A4 sheet does not fit: the on-screen version gets a
           layout that fits 390px with every column readable. Printing is left
           alone — the print rules below still produce the A4 sheet. */
        @media screen and (max-width: 640px) {
            .sheet { width: 100%; min-height: 0; margin: 0; box-shadow: none; }
            .print { position: static; display: block; width: calc(100% - 24px); margin: 12px; }
            .band { padding: 18px 16px 14px; flex-wrap: wrap; gap: 6px; }
            .band__name { font-size: 17px; }
            .band__meta { text-align: right; }
            .body { padding: 16px; }
            .cols { flex-direction: column; gap: 12px; margin-bottom: 16px; }
            .items thead { display: none; }
            .items, .items tbody, .items tr, .items td { display: block; width: 100%; }
            .items tbody tr { border-bottom: 1px solid #e5e6e2; padding: 10px 0; }
            .items tbody tr:last-child { border-bottom: 1px solid #0e2340; }
            .items tbody td { border: 0; padding: 2px 0; display: flex; align-items: baseline;
                justify-content: space-between; gap: 12px; }
            .items tbody td::before { content: attr(data-label); color: #6b7280;
                font-size: 11.5px; flex: 0 0 auto; }
            .items tbody td:first-child { font-weight: 700; display: block; padding-bottom: 6px; }
            .items tbody td:first-child::before { content: none; }
            .totals { width: 100%; margin-top: 14px; }
            .foot { margin-top: 16px; padding-top: 12px; flex-direction: column; gap: 4px; }
        }
        @media print {
            body { background: #fff; }
            .sheet { width: auto; min-height: 0; margin: 0; box-shadow: none; }
            .no-print { display: none !important; }
            @page { size: A4; margin: 0; }
            .band { padding: 12mm 14mm 8mm; }
            * { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body>
    {{-- Commercial order receipt — NOT an Egyptian Tax Authority e-invoice (spec §7.2). --}}
    <button class="print no-print" onclick="window.print()">طباعة / حفظ PDF</button>

    <div class="sheet">
        <div class="band">
            <div>
                <p class="band__name">{{ setting('store_name', __('store.name')) }}</p>
                <p class="band__latin">AL SAFA ELECTRIC</p>
                @if(setting('address'))<p class="muted" style="color:rgba(255,255,255,.72);margin:6px 0 0">{{ setting('address') }}</p>@endif
                @if(setting('tax_number'))<p class="muted" style="color:rgba(255,255,255,.72);margin:2px 0 0">الرقم الضريبي: <span class="num">{{ setting('tax_number') }}</span></p>@endif
            </div>
            <div class="band__meta">
                <b>فاتورة {{ $order->order_number }}</b>
                <span class="num">{{ $order->placed_at?->format('Y-m-d H:i') ?? $order->created_at->format('Y-m-d H:i') }}</span>
                <div>{{ $order->status->label() }}</div>
            </div>
        </div>
        <div class="rule"></div>

        <div class="body">
            <div class="cols">
                <div class="col">
                    <h2>بيانات العميل</h2>
                    <p style="margin:0;font-weight:700">{{ $order->customer_name }}</p>
                    <p class="muted" style="margin:2px 0 0"><span class="num">{{ $order->phone }}</span></p>
                    @php
                        // Read as a customer would: don't print the governorate twice when the
                        // city field just repeats it.
                        $place = collect([$order->governorate, $order->city])->filter()->unique()->implode('، ');
                    @endphp
                    <p class="muted" style="margin:2px 0 0">{{ $place }}@if($order->address)، {{ $order->address }}@endif</p>
                </div>
                <div class="col">
                    <h2>الدفع</h2>
                    <p style="margin:0">{{ $order->payment_method->label() }}</p>
                    <p class="muted" style="margin:2px 0 0">{{ $order->payment_status->value === 'paid' ? 'مدفوع' : 'قيد الانتظار' }}</p>
                </div>
            </div>

            <table class="items">
                <thead>
                    <tr>
                        <th>المنتج</th>
                        <th>SKU</th>
                        <th>الكمية</th>
                        <th>سعر الوحدة</th>
                        <th>الإجمالي</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td data-label="المنتج">{{ $item->name }}@if($item->variant_name) — {{ $item->variant_name }}@endif</td>
                            <td data-label="SKU"><span class="num">{{ $item->sku }}</span></td>
                            <td data-label="الكمية"><span><span class="num">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}</span>@if($item->unit_label_ar) {{ $item->unit_label_ar }}@endif</span></td>
                            <td data-label="سعر الوحدة"><span><span class="num">{{ number_format((float) $item->unit_price, 2) }}</span> ج.م</span></td>
                            <td data-label="الإجمالي"><span><span class="num">{{ number_format((float) $item->line_total, 2) }}</span> ج.م</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="totals">
                <tr><th>المجموع الفرعي</th><td>{{ number_format((float) $order->subtotal, 2) }} ج.م</td></tr>
                @if((float) $order->discount_total > 0)
                    <tr><th>الخصم @if($order->coupon_code) (كوبون {{ $order->coupon_code }}) @endif</th><td>−{{ number_format((float) $order->discount_total, 2) }} ج.م</td></tr>
                @endif
                <tr><th>الشحن</th><td>{{ (float) $order->shipping_fee > 0 ? number_format((float) $order->shipping_fee, 2).' ج.م' : 'مجاني' }}</td></tr>
                <tr class="grand"><th>الإجمالي</th><td>{{ number_format((float) $order->total, 2) }} ج.م</td></tr>
            </table>

            <div class="foot">
                <span>شكراً لثقتكم</span>
                <span>هذا إيصال شراء تجاري وليس فاتورة ضريبية إلكترونية.</span>
            </div>
        </div>
    </div>
</body>
</html>
