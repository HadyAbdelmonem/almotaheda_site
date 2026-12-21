<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تم شحن طلبك</title>
</head>
<body style="margin:0;padding:0;background:#f6f4ee;font-family:Tahoma,Arial,sans-serif;color:#16213e">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f4ee;padding:24px 12px">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.08)">
            <tr><td style="background:#16213e;padding:20px 24px;text-align:right">
                <div style="font-size:20px;font-weight:bold;color:#ffc72c">{{ $storeName }}</div>
            </td></tr>
            <tr><td style="padding:26px 24px 8px;text-align:right;font-size:15px;line-height:1.9">
                <p style="margin:0 0 10px;font-size:18px;font-weight:bold">أهلاً {{ $order->customer_name }}، طلبك في الطريق إليك</p>
                <p style="margin:0 0 6px">شحنّا طلبك رقم <strong dir="ltr">{{ $order->order_number }}</strong> وهيوصلك في أقرب وقت.</p>
            </td></tr>
            @if ($shippingCompany !== '' || $trackingNumber !== '')
                <tr><td style="padding:6px 24px;text-align:right;font-size:14px;line-height:1.9">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f4ee;border-radius:10px">
                        <tr><td style="padding:12px 14px;text-align:right;font-size:14px;line-height:1.9">
                            @if ($shippingCompany !== '')
                                <p style="margin:0">شركة الشحن: <strong>{{ $shippingCompany }}</strong></p>
                            @endif
                            @if ($trackingNumber !== '')
                                <p style="margin:0">رقم التتبع: <strong dir="ltr">{{ $trackingNumber }}</strong></p>
                            @endif
                        </td></tr>
                    </table>
                </td></tr>
            @endif
            <tr><td style="padding:14px 24px 0">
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
                            </td>
                            <td align="center" style="padding:10px;border-top:1px solid #ece9e1">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}</td>
                            <td align="left" style="padding:10px;border-top:1px solid #ece9e1">{{ number_format((float) $item->line_total, 2, '.', ',') }} ج.م</td>
                        </tr>
                    @endforeach
                </table>
            </td></tr>
            <tr><td style="padding:14px 24px;text-align:right;font-size:14px;line-height:1.9">
                <p style="margin:8px 0 0;font-size:17px;font-weight:bold">الإجمالي: {{ number_format((float) $order->total, 2, '.', ',') }} ج.م</p>
            </td></tr>
            <tr><td style="padding:6px 24px 20px;text-align:right;font-size:14px;line-height:1.9">
                <p style="margin:14px 0 0;text-align:center">
                    <a href="{{ $trackUrl }}" style="display:inline-block;background:#ffc72c;color:#16213e;font-weight:bold;text-decoration:none;padding:12px 24px;border-radius:10px">تابع طلبك</a>
                </p>
                <p style="margin:14px 0 0;font-size:13px;color:#5b6478">أي استفسار، كلّمنا على واتساب أو تليفون: <span dir="ltr">{{ $storePhone }}</span></p>
            </td></tr>
            <tr><td style="background:#f6f4ee;padding:14px 24px;text-align:center;font-size:12px;color:#8a8f9c">
                {{ $storeName }} — رسالة آلية، مش محتاج ترد عليها.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
