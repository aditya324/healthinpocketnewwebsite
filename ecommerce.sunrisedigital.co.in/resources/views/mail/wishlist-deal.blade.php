<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $item->service->name }} is on deal</title>
</head>
<body style="margin:0;background:#f7f4ef;color:#1a1a1a;font-family:Arial,sans-serif;">
    <div style="max-width:560px;margin:0 auto;padding:32px 20px;">
        <p style="margin:0;font-size:12px;letter-spacing:0.14em;text-transform:uppercase;color:#b8860b;">Sunrise</p>
        <h1 style="margin:8px 0 0;font-size:24px;">{{ $item->service->name }} is on deal</h1>
        <p style="margin:16px 0 0;font-size:15px;line-height:1.6;">Hello {{ $item->user->name }},</p>
        <p style="margin:12px 0 0;font-size:15px;line-height:1.6;">A service you saved to your wishlist is on deal now.</p>
        <p style="margin:20px 0 0;font-size:15px;">Price</p>
        <p style="margin:4px 0 0;font-size:28px;font-weight:700;">{{ $item->service->money($item->service->price) }}</p>
        <p style="margin:24px 0 0;"><a href="{{ route('services.show', $item->service) }}" style="color:#1a1a1a;font-weight:bold;">View the deal</a></p>
    </div>
</body>
</html>
