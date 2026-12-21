<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تم توصيل طلبك</title>
</head>
<body style="margin:0;padding:0;background:#f6f4ee;font-family:Tahoma,Arial,sans-serif;color:#16213e">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f4ee;padding:24px 12px">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.08)">
            <tr><td style="background:#16213e;padding:20px 24px;text-align:right">
                <div style="font-size:20px;font-weight:bold;color:#ffc72c">{{ $storeName }}</div>
            </td></tr>
            <tr><td style="padding:26px 24px 8px;text-align:right;font-size:15px;line-height:1.9">
                <p style="margin:0 0 10px;font-size:18px;font-weight:bold">تم توصيل طلبك، شكراً {{ $order->customer_name }}</p>
                <p style="margin:0 0 6px">طلبك رقم <strong dir="ltr">{{ $order->order_number }}</strong> وصل خلاص. نتمنى تكون التجربة عجبتك.</p>
            </td></tr>
            <tr><td style="padding:14px 24px;text-align:right;font-size:14px;line-height:1.9">
                <p style="margin:8px 0 0;font-size:17px;font-weight:bold">إجمالي الطلب: {{ number_format((float) $order->total, 2, '.', ',') }} ج.م</p>
            </td></tr>
            <tr><td style="padding:6px 24px 20px;text-align:right;font-size:14px;line-height:1.9">
                <p style="margin:0;color:#5b6478">لو فيه أي استفسار عن الطلب، كلّمنا على واتساب أو تليفون: <span dir="ltr">{{ $storePhone }}</span></p>
            </td></tr>
            <tr><td style="background:#f6f4ee;padding:14px 24px;text-align:center;font-size:12px;color:#8a8f9c">
                {{ $storeName }} — رسالة آلية، مش محتاج ترد عليها.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
