<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Corporate Onboarding')</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #f5f6f8; color: #1c1f26; }
        .shell { max-width: 780px; margin: 0 auto; padding: 32px 20px 80px; }
        .steps { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 28px; font-size: 12px; }
        .steps span { padding: 4px 10px; border-radius: 999px; background: #e6e8ec; color: #6b7280; }
        .steps span.current { background: #1c3fae; color: #fff; }
        .steps span.done { background: #d6ecd9; color: #1c6b2c; }
        .card { background: #fff; border-radius: 12px; padding: 28px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        h1 { font-size: 22px; margin-top: 0; }
        h2 { font-size: 16px; margin-top: 24px; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 14px 0 4px; }
        input[type=text], input[type=email], input[type=date], input[type=number], select, textarea {
            width: 100%; padding: 9px 10px; border: 1px solid #d0d3d9; border-radius: 6px; font-size: 14px;
        }
        textarea { min-height: 80px; }
        .help { font-size: 12px; color: #6b7280; margin-top: 2px; }
        .actions { margin-top: 28px; display: flex; justify-content: space-between; align-items: center; }
        button, .btn { background: #1c3fae; color: #fff; border: none; padding: 10px 18px; border-radius: 6px; font-size: 14px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn.secondary { background: transparent; color: #1c3fae; border: 1px solid #1c3fae; }
        .field-source { font-size: 11px; color: #8b93a3; margin-left: 6px; }
        .party-row { border: 1px solid #e2e4e9; border-radius: 8px; padding: 14px; margin-top: 12px; }
        .party-row .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .remove-party { background: transparent; color: #b3261e; border: none; font-size: 12px; padding: 0; margin-top: 8px; cursor: pointer; }
        .add-party { margin-top: 12px; }
        .errors { background: #fdecea; border: 1px solid #f5c2bf; color: #7a1f17; padding: 12px 14px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; }
        .notice { background: #fff8e1; border: 1px solid #f0dca0; color: #7a5d00; padding: 12px 14px; border-radius: 8px; margin: 16px 0; font-size: 13px; }
        .summary-block { border-top: 1px solid #ecedf0; padding-top: 14px; margin-top: 14px; }
        .summary-block dt { font-size: 12px; color: #6b7280; margin-top: 8px; }
        .summary-block dd { margin: 0; font-size: 14px; }
        .radio-row, .checkbox-row { font-weight: 400; display: flex; align-items: center; gap: 8px; margin: 6px 0; }
        .radio-row input, .checkbox-row input { width: auto; }
    </style>
</head>
<body>
<div class="shell">
    @isset($case)
        <div class="steps">
            @php
                $labels = [
                    'landing' => 'Landing',
                    'source_selection' => 'Source',
                    'business_information' => 'Business Info',
                    'kyc_questionnaire' => 'Compliance',
                    'documents' => 'Documents',
                    'review' => 'Review',
                    'declarations' => 'Declarations',
                    'applicant_confirmation' => 'Applicant',
                    'authorisation' => 'Authorise',
                    'submission_complete' => 'Complete',
                ];
                $stepKeys = array_keys($labels);
                $currentIndex = array_search($case->current_step, $stepKeys, true);
            @endphp
            @foreach ($labels as $key => $label)
                @php $idx = array_search($key, $stepKeys, true); @endphp
                <span class="{{ $idx === $currentIndex ? 'current' : ($idx < $currentIndex ? 'done' : '') }}">{{ $label }}</span>
            @endforeach
        </div>
    @endisset

    @if ($errors->any())
        <div class="errors">
            <ul style="margin:0; padding-left: 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        @yield('content')
    </div>
</div>
</body>
</html>
