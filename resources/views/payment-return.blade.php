<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Returning to NEMART</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f4f4f2; color: #111; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        main { max-width: 360px; padding: 32px 24px; text-align: center; }
        .icon { width: 56px; height: 56px; margin: 0 auto 16px; border-radius: 50%; display: grid; place-items: center; font-size: 28px; background: {{ $success ? '#d9f2e3' : '#fdecd8' }}; }
        h1 { font-size: 20px; margin: 0 0 8px; }
        p { color: #555; font-size: 15px; line-height: 1.5; margin: 0 0 24px; }
        a.btn { display: inline-block; padding: 14px 28px; border-radius: 999px; background: #111; color: #fff; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <div class="icon" aria-hidden="true">{{ $success ? '✓' : '!' }}</div>
    <h1>{{ $success ? 'Payment received' : 'Payment update' }}</h1>
    <p>{{ $message }}</p>
    <a class="btn" href="{{ $returnUrl }}">Return to the NEMART app</a>
</main>
<script>window.location.replace(@json($returnUrl));</script>
</body>
</html>
