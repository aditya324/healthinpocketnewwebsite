<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>A few questions before we start your order</title>
</head>
<body style="margin:0;background:#f7f4ef;color:#1a1a1a;font-family:Arial,sans-serif;">
    <div style="max-width:560px;margin:0 auto;padding:32px 20px;">
        <p style="margin:0;font-size:12px;letter-spacing:0.14em;text-transform:uppercase;color:#b8860b;">Sunrise</p>
        <h1 style="margin:8px 0 0;font-size:24px;">A few questions before we start</h1>
        <p style="margin:16px 0 0;font-size:15px;line-height:1.6;">Hello {{ $order->name }},</p>
        <p style="margin:12px 0 0;font-size:15px;line-height:1.6;">Thank you for order {{ $order->number }}. Our team needs a few answers from you before the work can begin.</p>
        <p style="margin:12px 0 0;font-size:15px;line-height:1.6;">You can type your answers or record them as voice notes. You can also save a draft and finish later.</p>
        <p style="margin:24px 0 0;"><a href="{{ route('orders.onboarding', $order) }}" style="color:#1a1a1a;font-weight:bold;">Answer the questions</a></p>
    </div>
</body>
</html>
