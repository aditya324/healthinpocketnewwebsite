<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Website assistant is nearing its daily reply limit</title>
</head>
<body style="margin:0;background:#f7f4ef;color:#1a1a1a;font-family:Arial,sans-serif;">
    <div style="max-width:560px;margin:0 auto;padding:32px 20px;">
        <p style="margin:0;font-size:12px;letter-spacing:0.14em;text-transform:uppercase;color:#b8860b;">Sunrise Digital</p>
        <h1 style="margin:8px 0 0;font-size:24px;">Assistant replies are running low</h1>
        <p style="margin:16px 0 0;font-size:15px;line-height:1.6;">The website assistant has used {{ $used }} of its {{ $limit }} Gemini replies for today. Once the limit is reached, visitors are asked to use the support form or WhatsApp until tomorrow. Price-list answers keep working.</p>
        <p style="margin:24px 0 0;"><a href="{{ route('admin.chatbot.index') }}" style="color:#1a1a1a;">Open the assistant dashboard</a></p>
    </div>
</body>
</html>
