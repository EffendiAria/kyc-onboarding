<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Corporate Onboarding')</title>
    @include('layouts.partials.tokens')
    <style>
        .radio-row, .checkbox-row {
            font-weight: 400; font-size: 0.88rem; color: var(--text); display: flex; align-items: flex-start;
            gap: 10px; padding: 11px 0; border-bottom: 1px solid var(--border); margin: 0;
        }
        .radio-row:last-of-type, .checkbox-row:last-of-type { border-bottom: none; }
        .radio-row input, .checkbox-row input { width: auto; margin-top: 3px; accent-color: var(--accent); flex-shrink: 0; }

        .party-row {
            background: var(--surface-muted); border: 1px solid var(--border); border-radius: 10px;
            padding: 16px 18px; margin-top: 14px;
        }
        .party-row .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 20px; }
        .party-row[data-party-kind="entity"] .field-nationality { display: none; }
        .party-row label { margin-top: 12px; }
        .remove-party {
            background: transparent; color: var(--critical); border: none; font-size: 0.78rem; font-weight: 600;
            padding: 0; margin-top: 12px; cursor: pointer;
        }
        .add-party { margin-top: 14px; }

        .summary-block { border-top: 1px solid var(--border); padding-top: 16px; margin-top: 16px; }
        .summary-block:first-of-type { border-top: none; padding-top: 4px; margin-top: 4px; }
        .summary-block h2 { border-top: none; padding-top: 0; margin-top: 0; }
        .summary-block dt {
            font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;
            color: var(--text-faint); margin-top: 12px;
        }
        .summary-block dd { margin: 3px 0 0; font-size: 0.9rem; font-weight: 600; }

        .option-detail {
            margin: -4px 0 12px; padding: 14px 18px 4px; border: 1.5px dashed var(--border-strong);
            border-top: none; border-radius: 0 0 12px 12px;
        }
        .option-detail label { margin-top: 0; }

        .option-card {
            display: flex; align-items: center; gap: 16px; padding: 18px 20px; margin-top: 12px;
            border: 1.5px solid var(--border); border-radius: 12px; cursor: pointer; transition: border-color .12s, background .12s;
        }
        .option-card:first-of-type { margin-top: 0; }
        .option-card:hover { border-color: var(--border-strong); }
        .option-card.checked { border-color: var(--accent); background: var(--accent-soft); }
        .option-card input[type=radio] { width: auto; margin: 0; accent-color: var(--accent); flex-shrink: 0; }
        .option-card .option-body { flex: 1; min-width: 0; }
        .option-card .option-title { display: flex; align-items: center; gap: 8px; font-size: 0.92rem; font-weight: 650; color: var(--text); }
        .option-card .option-desc { font-size: 0.82rem; color: var(--text-muted); margin-top: 3px; line-height: 1.5; }
        .option-card .badge {
            font-size: 0.66rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;
            color: var(--accent-text); background: var(--surface); border: 1px solid var(--border); padding: 2px 8px; border-radius: 20px;
        }

        .authorise-box {
            border: 1px solid var(--border); background: var(--surface-muted); border-radius: 12px; padding: 22px;
            display: flex; gap: 16px; align-items: flex-start; margin-top: 20px;
        }
        .authorise-icon {
            width: 40px; height: 40px; border-radius: 10px; background: var(--accent); flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
        }
        .authorise-box h4 { font-size: 0.92rem; font-weight: 650; margin: 0 0 4px; }
        .authorise-box p { font-size: 0.82rem; color: var(--text-muted); line-height: 1.55; margin: 0 0 14px; }
        .authorise-box form { margin: 0; }

        @media (max-width: 860px) {
            .party-row .grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="topbar">
    <span class="mark">K</span>
    <span class="name">KYC Onboarding</span>
</div>

<div class="layout">
    @isset($case)
        @php
            // 'landing' isn't a wizard step the applicant fills in — it's the
            // entry screen before a case even exists — so it's excluded from
            // the rail and from the "Step X of N" count.
            $labels = [
                'source_selection' => ['Source', 'Data source'],
                'business_information' => ['Business Info', 'Company · UBO · parties'],
                'kyc_questionnaire' => ['Compliance', 'Questionnaire'],
                'documents' => ['Documents', 'Uploads'],
                'review' => ['Review', 'Summary'],
                'declarations' => ['Declarations', 'UBO · PEP · confirmations'],
                'applicant_confirmation' => ['Applicant', 'Who is submitting'],
                'authorisation' => ['Authorise', 'Singpass'],
                'submission_complete' => ['Complete', null],
            ];
            $stepKeys = array_keys($labels);
            $currentIndex = array_search($case->current_step, $stepKeys, true);
        @endphp
        <div class="rail">
            <ul class="stepper">
                @foreach ($labels as $key => [$label, $hint])
                    @php $idx = array_search($key, $stepKeys, true); @endphp
                    <li class="{{ $idx === $currentIndex ? 'current' : ($currentIndex !== false && $idx < $currentIndex ? 'done' : '') }}">
                        <div class="step-num">{{ $idx + 1 }}</div>
                        <div class="step-label">{{ $label }}</div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endisset

    <div class="main">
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
            @isset($case)
                @if ($currentIndex !== false)
                    <div class="eyebrow">Step {{ $currentIndex + 1 }} of {{ count($labels) }}</div>
                @endif
            @endisset
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
