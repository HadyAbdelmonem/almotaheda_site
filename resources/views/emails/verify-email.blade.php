<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Tahoma, Arial, sans-serif; direction: rtl; text-align: right; color: #1e293b; background: #f6f7f9; padding: 24px;">
    <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 14px; padding: 28px;">
        <h2 style="font-size: 18px; margin: 0 0 14px;">أكد بريدك الإلكتروني</h2>
        <p style="font-size: 14px; line-height: 1.8; margin: 0 0 16px;">
            أهلاً {{ $name }}،<br>
            عشان نأكد إن البريد الإلكتروني ده بتاعك، اضغط على الزرار اللي تحت. اللينك صالح 7 أيام.
        </p>
        <p style="margin: 0 0 20px;">
            <a href="{{ $url }}" style="display: inline-block; background: #0b1420; color: #ffffff; text-decoration: none; padding: 12px 22px; border-radius: 999px; font-size: 14px; font-weight: bold;">تأكيد البريد</a>
        </p>
        <p style="font-size: 12px; color: #64748b; line-height: 1.8; margin: 0;">
            لو الزرار مش شغال، انسخ اللينك ده في المتصفح:<br>
            <span dir="ltr" style="word-break: break-all;">{{ $url }}</span>
        </p>
        <p style="font-size: 12px; color: #64748b; margin: 18px 0 0;">
            لو مش انت اللي عملت الحساب، تجاهل الرسالة دي.
        </p>
    </div>
</body>
</html>
