<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>طلب جديد</title>
</head>
<body style="margin:0;padding:0;background:#f6f4ee;font-family:Tahoma,Arial,sans-serif;color:#16213e">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f4ee;padding:24px 12px">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.08)">
            <tr><td style="background:#16213e;padding:20px 24px;text-align:right">
                <div style="font-size:20px;font-weight:bold;color:#ffc72c">{{ $storeName }}</div>
                <div style="font-size:13px;color:#c9d1e8;margin-top:4px">طلب جديد على الموقع</div>
            </td></tr>
            <tr><td style="padding:24px;text-align:right;font-size:15px;line-height:1.9">
                <p style="margin:0 0 6px;font-size:18px;font-weight:bold">طلب جديد {{ $order->order_number }}</p>
                <p style="margin:0 0 4px">الإجمالي: <strong>{{ number_format((float) $order->total, 2, '.', ',') }} ج.م</strong></p>
                <p style="margin:0 0 4px">العميل: {{ $order->customer_name }}</p>
                <p style="margin:0 0 4px">التليفون: <span dir="ltr">{{ $order->phone }}</span>@if ($order->phone_alt) / <span dir="ltr">{{ $order->phone_alt }}</span>@endif</p>
                <p style="margin:0 0 4px">العنوان: {{ $order->governorate }} — {{ $order->city }}، {{ $order->address }}</p>
                <p style="margin:0 0 4px">الدفع: {{ $paymentLabel }}</p>
                @if ($order->notes)
                    <p style="margin:0 0 4px;color:#5b6478">ملاحظات العميل: {{ $order->notes }}</p>
                @endif
            </td></tr>
            <tr><td style="padding:0 24px">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px">
                    <tr style="background:#f6f4ee">
                        <th align="right" style="padding:10px;font-weight:bold">المنتج</th>
                        <th align="center" style="padding:10px;font-weight:bold">الكمية</th>
                        <th align="left" style="padding:10px;font-weight:bold">الإجمالي</th>
                    </tr>
                    @foreach ($items as $item)
                        <tr>
                            <td align="right" style="padding:10px;border-top:1px solid #ece9e1">
                                {{ $item->name }}@if ($item->variant_name) — {{ $item->variant_name }}@endif
                                @if ($item->sku)<span style="color:#8a8f9c;font-size:12px" dir="ltr">({{ $item->sku }})</span>@endif
                            </td>
                            <td align="center" style="padding:10px;border-top:1px solid #ece9e1">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}</td>
                            <td align="left" style="padding:10px;border-top:1px solid #ece9e1">{{ number_format((float) $item->line_total, 2, '.', ',') }} ج.م</td>
                        </tr>
                    @endforeach
                </table>
            </td></tr>
            <tr><td style="padding:20px 24px;text-align:center">
                <a href="{{ $adminUrl }}" style="display:inline-block;background:#ffc72c;color:#16213e;font-weight:bold;text-decoration:none;padding:12px 24px;border-radius:10px">افتح الطلب في لوحة التحكم</a>
            </td></tr>
            <tr><td style="background:#f6f4ee;padding:14px 24px;text-align:center;font-size:12px;color:#8a8f9c">
                {{ $storeName }} — إشعار آلي لكل طلب جديد.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
