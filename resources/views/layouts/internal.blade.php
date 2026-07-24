<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Internal — Compliance')</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #12141a; color: #e5e7eb; }
        header { background: #1a1d26; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #262a36; }
        header a { color: #e5e7eb; text-decoration: none; font-weight: 600; }
        .shell { max-width: 960px; margin: 0 auto; padding: 28px 20px 60px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #262a36; font-size: 14px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; background: #262a36; }
        .badge.complete, .badge.approved { background: #1c6b2c; }
        .badge.not_started { background: #3a3f4d; }
        .card { background: #1a1d26; border-radius: 10px; padding: 22px; margin-top: 16px; }
        .mono { font-family: ui-monospace, "SF Mono", Menlo, Consolas, monospace; background: #262a36; color: #8ab4ff; padding: 1px 5px; border-radius: 3px; font-size: 0.9em; }
        dt { font-size: 12px; color: #9aa1b1; margin-top: 8px; }
        dd { margin: 0; font-size: 14px; }
        form.inline { display: inline; }
        input[type=email], input[type=password] { width: 100%; padding: 9px 10px; border-radius: 6px; border: 1px solid #333846; background: #0f1117; color: #e5e7eb; margin-bottom: 12px; }
        button { background: #3457d5; color: #fff; border: none; padding: 9px 16px; border-radius: 6px; cursor: pointer; }
        .errors { background: #3a1f1f; border: 1px solid #6b2f2f; padding: 10px 12px; border-radius: 8px; margin-bottom: 16px; font-size: 13px; }
        .tabs { display: flex; gap: 4px; margin-top: 20px; border-bottom: 1px solid #262a36; }
        .tab-button { background: transparent; color: #9aa1b1; border: none; border-bottom: 2px solid transparent; border-radius: 0; padding: 10px 16px; font-size: 14px; cursor: pointer; }
        .tab-button.active { color: #e5e7eb; border-bottom-color: #3457d5; }
        .tab-button:hover { color: #e5e7eb; }
    </style>
</head>
<body>
<header>
    <a href="{{ route('internal.cases.index') }}">Internal — Compliance</a>
    @auth
        <form method="POST" action="{{ route('internal.logout') }}" class="inline">
            @csrf
            <button type="submit">Log out</button>
        </form>
    @endauth
</header>
<div class="shell">
    @if ($errors->any())
        <div class="errors">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    @yield('content')
</div>
</body>
</html>
