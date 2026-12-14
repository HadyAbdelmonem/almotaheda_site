<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إعادة تعيين كلمة المرور</title>
</head>
<body style="margin:0;padding:0;background:#f6f4ee;font-family:Tahoma,Arial,sans-serif;color:#16213e">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f4ee;padding:24px 12px">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.08)">
                <tr>
                    <td style="background:#16213e;padding:20px 24px;text-align:right">
                        <div style="font-size:20px;font-weight:bold;color:#ffc72c">{{ $storeName }}</div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px 24px;text-align:right;font-size:15px;line-height:1.9">
                        @if($recipientName !== '')
                            <p style="margin:0 0 12px">أهلاً {{ $recipientName }}،</p>
                        @else
                            <p style="margin:0 0 12px">أهلاً بيك،</p>
                        @endif
                        <p style="margin:0 0 12px">وصلنا طلب لإعادة تعيين كلمة المرور لحسابك في {{ $storeName }}.</p>
                        <p style="margin:0 0 20px">اضغط على الزرار ده عشان تحدد كلمة مرور جديدة. اللينك صالح لمدة {{ $minutes }} دقيقة ولمرة واحدة بس.</p>
                        <p style="margin:0 0 24px;text-align:center">
                            <a href="{{ $url }}" style="display:inline-block;background:#ffc72c;color:#16213e;font-weight:bold;text-decoration:none;padding:14px 28px;border-radius:10px;font-size:16px">إعادة تعيين كلمة المرور</a>
                        </p>
                        <p style="margin:0 0 8px;font-size:13px;color:#5b6478">لو الزرار مش شغال، انسخ اللينك ده وحطه في المتصفح:</p>
                        <p style="margin:0 0 20px;font-size:12px;color:#3a6ea5;word-break:break-all;direction:ltr;text-align:left">{{ $url }}</p>
                        <p style="margin:0;font-size:13px;color:#5b6478">لو ما طلبتش إعادة التعيين، اتجاهل الرسالة دي وكلمة المرور القديمة هتفضل شغالة.</p>
                    </td>
                </tr>
                <tr>
                    <td style="background:#f6f4ee;padding:16px 24px;text-align:center;font-size:12px;color:#8a8f9c">
                        {{ $storeName }} — رسالة آلية، مش محتاج ترد عليها.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
