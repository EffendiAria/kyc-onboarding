<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Internal — Compliance')</title>
    @include('layouts.partials.tokens')
    <style>
        .shell { max-width: 1000px; margin: 0 auto; padding: 32px 20px 80px; }

        table.data { width: 100%; border-collapse: collapse; font-size: 0.86rem; }
        table.data th {
            text-align: left; padding: 8px 10px; border-bottom: 2px solid var(--border); color: var(--text-faint);
            font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; white-space: nowrap;
        }
        table.data td { padding: 10px 10px; border-bottom: 1px solid var(--border); vertical-align: top; }
        table.data tr:last-child td { border-bottom: none; }

        .mono {
            font-family: ui-monospace, "SF Mono", Menlo, Consolas, monospace; background: var(--surface-muted);
            color: var(--accent-text); padding: 1px 5px; border-radius: 3px; font-size: 0.9em;
        }

        .view-toggle {
            display: inline-flex; background: var(--surface-muted); border: 1px solid var(--border);
            border-radius: 9px; padding: 3px; gap: 2px;
        }
        .view-toggle button {
            appearance: none; border: none; background: transparent; color: var(--text-muted);
            font-size: 0.82rem; font-weight: 600; padding: 7px 14px; border-radius: 7px;
            cursor: pointer; font-family: inherit;
        }
        .view-toggle button.active { background: var(--surface); color: var(--text); box-shadow: var(--shadow); }

        .auth-card { max-width: 360px; margin: 60px auto 0; text-align: left; }
        .auth-card h1 { font-size: 1.15rem; }
    </style>
</head>
<body>
<div class="topbar">
    <span class="mark">K</span>
    <span class="name">KYC Onboarding</span>
    <span class="staff-badge">Staff</span>
    @auth
        <nav style="margin-left: 24px; display:flex; gap:16px;">
            <a href="{{ route('internal.cases.index') }}">Cases</a>
            <a href="{{ route('internal.documents.index') }}">Documents</a>
        </nav>
    @endauth
    <div style="margin-left: auto;">
        @auth
            <form method="POST" action="{{ route('internal.logout') }}">
                @csrf
                <button type="submit" class="btn secondary">Log out</button>
            </form>
        @endauth
    </div>
</div>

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
