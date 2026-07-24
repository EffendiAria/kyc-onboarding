<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Signing — {{ ucfirst($status) }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f5f6f8; color: #1c1f26; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .card { background: #fff; border-radius: 12px; padding: 32px; max-width: 420px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    </style>
</head>
<body>
    <div class="card">
        @if ($status === 'success')
            <h1>Thanks — we're confirming your signature</h1>
            <p>This may take a few seconds. You can close this window once you receive confirmation.</p>
        @elseif ($status === 'cancelled')
            <h1>Signing cancelled</h1>
            <p>You can return to your application and try again when ready.</p>
        @else
            <h1>Signing status unknown</h1>
        @endif
    </div>
</body>
</html>
