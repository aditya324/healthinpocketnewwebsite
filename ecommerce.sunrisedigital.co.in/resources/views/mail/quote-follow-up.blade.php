<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Your quote for {{ $quote->service->name }} is still waiting</title>
</head>
<body style="margin:0;background:#f7f4ef;color:#1a1a1a;font-family:Arial,sans-serif;">
    <div style="max-width:560px;margin:0 auto;padding:32px 20px;">
        <p style="margin:0;font-size:12px;letter-spacing:0.14em;text-transform:uppercase;color:#b8860b;">Sunrise</p>
        <h1 style="margin:8px 0 0;font-size:24px;">Your quote is still waiting</h1>
        <p style="margin:16px 0 0;font-size:15px;line-height:1.6;">Hello {{ $quote->name }},</p>
        <p style="margin:12px 0 0;font-size:15px;line-height:1.6;">We sent you a price for {{ $quote->service->name }} a few days ago. It is still open if you would like to go ahead.</p>
        <p style="margin:20px 0 0;font-size:15px;">Price</p>
        <p style="margin:4px 0 0;font-size:28px;font-weight:700;">{{ $quote->money() }}</p>
        <p style="margin:8px 0 0;font-size:14px;line-height:1.6;color:#6f6a64;">18% GST is added when you pay.</p>
        @if ($quote->pay_token)
            <p style="margin:24px 0 0;"><a href="{{ route('quotes.pay', $quote->pay_token) }}" style="color:#1a1a1a;font-weight:bold;">Pay this quote</a></p>
        @endif
        <p style="margin:24px 0 0;font-size:13px;line-height:1.6;color:#6f6a64;">If you have questions, reply to the quote email or use the support form on our site.</p>
    </div>
</body>
</html>
