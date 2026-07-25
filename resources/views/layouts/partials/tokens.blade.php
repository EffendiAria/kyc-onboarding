{{-- Shared design tokens and base component styles for both the applicant
     (layouts.onboarding) and staff (layouts.internal) shells. One system,
     two personas — see the rail/stepper markup in each layout for how the
     module list is presented differently per audience. --}}
<style>
    :root {
        --bg: #e7e7e9;
        --surface: #ffffff;
        --surface-muted: #dedee1;
        --border: #d2d2d6;
        --border-strong: #b3b3b8;
        --text: #1a1a1c;
        --text-muted: #68686d;
        --text-faint: #909094;
        --accent: #1e4d9b;
        --accent-soft: #eaf0fb;
        --accent-text: #1e4d9b;
        --success: #0f7a5c;
        --success-soft: #e6f5ef;
        --warning: #a15c00;
        --warning-soft: #fbf1de;
        --critical: #b42318;
        --critical-soft: #fdeceb;
        --stepper-line: #e2e2e5;
        --shadow: 0 1px 2px rgba(20, 20, 22, 0.04), 0 8px 24px rgba(20, 20, 22, 0.05);
        color-scheme: light;
    }
    @media (prefers-color-scheme: dark) {
        :root {
            --bg: #141414; --surface: #1c1c1e; --surface-muted: #232325; --border: #2e2e30;
            --border-strong: #3d3d40; --text: #ececed; --text-muted: #9d9da2; --text-faint: #717176;
            --accent: #6f9eea; --accent-soft: #1c2b45; --accent-text: #8fb4ee;
            --success: #34d399; --success-soft: #113129;
            --warning: #f0b429; --warning-soft: #3a2f13;
            --critical: #f16b5f; --critical-soft: #3a1917; --stepper-line: #2e2e30;
            color-scheme: dark;
        }
    }
    * { box-sizing: border-box; }
    body {
        margin: 0; background: var(--bg); color: var(--text);
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        -webkit-font-smoothing: antialiased;
    }
    a { color: var(--accent-text); text-decoration: none; }
    a:hover { text-decoration: underline; }

    .topbar {
        display: flex; align-items: center; gap: 10px; padding: 16px 32px;
        border-bottom: 1px solid var(--border); background: var(--surface);
    }
    .topbar .mark {
        width: 26px; height: 26px; border-radius: 7px; background: var(--accent); color: #fff;
        display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700;
        font-family: Georgia, "Times New Roman", serif; flex-shrink: 0;
    }
    .topbar .name { font-size: 0.95rem; font-weight: 650; letter-spacing: -0.01em; }
    .topbar .staff-badge {
        font-size: 0.66rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
        color: var(--warning); background: var(--warning-soft); padding: 2px 8px; border-radius: 20px;
    }

    .layout { display: grid; grid-template-columns: 260px minmax(0, 1fr); max-width: 1160px; margin: 0 auto; }
    .rail { padding: 28px 20px; border-right: 1px solid var(--border); }
    .main { padding: 32px 32px 80px; min-width: 0; }

    .stepper { list-style: none; margin: 0 0 24px; padding: 0; }
    .stepper li { display: flex; gap: 12px; padding-bottom: 20px; position: relative; cursor: default; }
    .stepper li[data-target] { cursor: pointer; }
    .stepper li:last-child { padding-bottom: 0; }
    .stepper li:not(:last-child)::before {
        content: ""; position: absolute; left: 13px; top: 26px; bottom: 0; width: 2px; background: var(--stepper-line);
    }
    .stepper li.done:not(:last-child)::before { background: var(--accent); }
    .step-num {
        flex-shrink: 0; width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        font-size: 0.74rem; font-weight: 700; border: 2px solid var(--border-strong); color: var(--text-faint);
        background: var(--surface); z-index: 1;
    }
    .stepper li.current .step-num { border-color: var(--accent); color: var(--accent-text); background: var(--accent-soft); }
    .stepper li.done .step-num { border-color: var(--accent); background: var(--accent); color: #fff; }
    .step-label { padding-top: 2px; font-size: 0.86rem; font-weight: 600; color: var(--text-faint); }
    .stepper li.current .step-label, .stepper li.done .step-label { color: var(--text); }

    .eyebrow {
        font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em;
        color: var(--accent-text); margin-bottom: 6px;
    }

    @media (max-width: 860px) {
        .layout { grid-template-columns: 1fr; }
        .rail { border-right: none; border-bottom: 1px solid var(--border); }
    }

    h1 {
        font-family: Georgia, "Times New Roman", serif; font-size: 1.5rem; font-weight: 600;
        letter-spacing: -0.01em; margin: 0 0 6px; text-wrap: balance;
    }
    h2 {
        font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
        color: var(--text-faint); margin: 28px 0 14px; padding-top: 18px; border-top: 1px solid var(--border);
    }
    h2:first-of-type { padding-top: 0; border-top: none; margin-top: 18px; }

    p.help { font-size: 0.86rem; color: var(--text-muted); line-height: 1.55; margin: 0 0 4px; max-width: 62ch; }

    label {
        display: block; font-size: 0.82rem; font-weight: 600; color: var(--text-muted);
        margin: 16px 0 6px;
    }
    input[type=text], input[type=email], input[type=password], input[type=date], input[type=number], input[type=file], select, textarea {
        width: 100%; font-family: inherit; font-size: 0.88rem; color: var(--text);
        background: var(--surface); border: 1.5px solid var(--border); border-radius: 8px; padding: 10px 12px;
    }
    input:disabled, select:disabled { color: var(--text-faint); background: var(--surface-muted); }
    input:read-only, textarea:read-only { color: var(--text-faint); background: var(--surface-muted); cursor: default; }
    textarea { min-height: 76px; resize: vertical; }
    input:focus, textarea:focus, select:focus {
        outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-soft);
    }

    .field-source, .chip {
        display: inline-flex; align-items: center; font-size: 0.68rem; font-weight: 600;
        color: var(--accent-text); background: var(--accent-soft); padding: 2px 8px; border-radius: 20px; margin-left: 6px;
    }
    .chip.ok { color: var(--success); background: var(--success-soft); }
    .chip.warn { color: var(--warning); background: var(--warning-soft); }
    .chip.critical { color: var(--critical); background: var(--critical-soft); }
    .chip.pending { color: var(--text-faint); background: var(--surface-muted); }

    .errors {
        background: var(--critical-soft); border: 1px solid var(--border); color: var(--critical);
        padding: 14px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 0.85rem;
    }
    .notice {
        background: var(--warning-soft); border: 1px solid var(--border); color: var(--warning);
        padding: 12px 16px; border-radius: 10px; margin: 16px 0; font-size: 0.85rem;
    }
    .notice.ok { background: var(--success-soft); color: var(--success); }

    .card {
        background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
        padding: 28px 30px; box-shadow: var(--shadow);
    }
    .card + .card { margin-top: 16px; }

    dl:not(.summary-block dl) dt {
        font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;
        color: var(--text-faint); margin-top: 12px;
    }
    dl:not(.summary-block dl) dd { margin: 3px 0 0; font-size: 0.9rem; font-weight: 600; }

    button, .btn {
        appearance: none; border: none; border-radius: 9px; font-family: inherit; font-weight: 600;
        font-size: 0.88rem; padding: 11px 20px; cursor: pointer; display: inline-flex; align-items: center;
        gap: 8px; text-decoration: none; background: var(--accent); color: #fff; transition: filter .12s;
    }
    button:hover, .btn:hover { filter: brightness(1.08); text-decoration: none; }
    .btn.secondary, button.secondary {
        background: transparent; color: var(--text-muted); border: 1.5px solid var(--border);
    }
    .btn.secondary:hover, button.secondary:hover { border-color: var(--border-strong); color: var(--text); filter: none; }

    .actions { display: flex; justify-content: space-between; align-items: center; margin-top: 30px; }
</style>
