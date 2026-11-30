<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Your {{ $subscription->name }} renews soon</title>
</head>
<body style="margin:0;background:#f7f4ef;color:#1a1a1a;font-family:Arial,sans-serif;">
    <div style="max-width:560px;margin:0 auto;padding:32px 20px;">
        <p style="margin:0;font-size:12px;letter-spacing:0.14em;text-transform:uppercase;color:#b8860b;">Sunrise</p>
        <h1 style="margin:8px 0 0;font-size:24px;">Your renewal is coming up</h1>
        <p style="margin:16px 0 0;font-size:15px;line-height:1.6;">Your {{ $subscription->name }} package renews on {{ $renewsAt->format('j M Y') }}.</p>
        <p style="margin:20px 0 0;font-size:15px;">Renewal amount</p>
        <p style="margin:4px 0 0;font-size:28px;font-weight:700;">₹{{ number_format((float) $subscription->cycle_amount, 2, '.', ',') }}</p>
        <p style="margin:8px 0 0;font-size:14px;line-height:1.6;color:#6f6a64;">Razorpay will charge this amount to the payment method you chose. If you would rather stop, you can pause or cancel the subscription from your account.</p>
        <p style="margin:24px 0 0;"><a href="{{ route('dashboard') }}" style="color:#1a1a1a;font-weight:bold;">Manage your subscription</a></p>
    </div>
</body>
</html>
