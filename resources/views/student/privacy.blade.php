@extends('layouts.app')

@section('title', 'Student Settings - MAGIREM AI')

@section('content')
@php
    $firstSettingsError = array_key_first($errors->messages());
    $activeSettingsPanel = is_string($firstSettingsError) && (
        str_starts_with($firstSettingsError, 'allow_')
        || in_array($firstSettingsError, ['data_retention_days', 'consent_policy_version', 'renew_analytics_consent'], true)
    ) ? 'privacy' : (is_string($firstSettingsError) && str_contains($firstSettingsError, 'password') ? 'security' : 'profile');
@endphp
<div class="student-settings-page" data-profile-settings>
    @include('account.profile.section-navigation')

    <style>
        /* ── Design Tokens & Shell ──────────────────────────────────────── */
        .student-settings-page {
            --ss-900: #0c3124;
            --ss-800: #124332;
            --ss-700: #185b43;
            --ss-600: #1f7055;
            --ss-500: #2b9772;
            --ss-200: #c3dfd0;
            --ss-100: #e3f3eb;
            --ss-50:  #f3faf6;
            --ss-slate: #f6f9f7;
            --ss-muted: #526b5e;
            --ss-line: #dde8e1;
            --ss-white: #ffffff;
            --ss-shadow-xs: 0 1px 2px rgba(12,49,36,.04);
            --ss-shadow-sm: 0 2px 8px rgba(12,49,36,.05), 0 1px 2px rgba(12,49,36,.04);
            --ss-shadow-md: 0 8px 28px rgba(12,49,36,.06), 0 2px 6px rgba(12,49,36,.04);
            --ss-radius-sm: 8px;
            --ss-radius-md: 12px;
            --ss-radius-lg: 16px;
            --ss-radius-xl: 20px;
            --ss-ease: 160ms cubic-bezier(.4,0,.2,1);

            width: 100%;
            box-sizing: border-box;
            padding: clamp(1rem, 2.5vw, 2rem) 0 calc(5.5rem + env(safe-area-inset-bottom));
            color: var(--ss-800);
            font-family: inherit;
        }
        .student-settings-page *, .student-settings-page *::before, .student-settings-page *::after {
            box-sizing: border-box;
        }
        .student-settings-wrap {
            width: min(100%, 980px);
            margin: 0 auto;
            padding: 0 clamp(.75rem, 2vw, 1.5rem);
        }

        /* ── Top Bar ────────────────────────────────────────────────────── */
        .student-settings-topline {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: .9rem;
        }
        .student-settings-backlink {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            min-height: 38px;
            padding: .4rem .8rem;
            border: 1.5px solid var(--ss-line);
            border-radius: 10px;
            background: var(--ss-white);
            color: var(--ss-700);
            text-decoration: none;
            font-size: .82rem;
            font-weight: 700;
            transition: background var(--ss-ease), border-color var(--ss-ease), box-shadow var(--ss-ease);
        }
        .student-settings-backlink svg { width: 15px; height: 15px; flex-shrink: 0; }
        @media (hover: hover) {
            .student-settings-backlink:hover {
                background: var(--ss-50);
                border-color: var(--ss-500);
                box-shadow: var(--ss-shadow-xs);
            }
        }
        .student-settings-topline-note {
            color: var(--ss-muted);
            font-size: .78rem;
            font-weight: 600;
        }

        .student-settings-hero {
            margin: 0 0 1.25rem;
        }
        .student-settings-hero h1 {
            margin: 0;
            color: var(--ss-900);
            font-size: clamp(1.5rem, 2.5vw, 1.85rem);
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -.03em;
        }
        .student-settings-hero p {
            margin: .3rem 0 0;
            color: var(--ss-muted);
            font-size: .9rem;
            line-height: 1.5;
        }

        /* ── Hero Identity Banner Card ──────────────────────────────────── */
        .ss-hero-card {
            position: relative;
            overflow: hidden;
            border: 1px solid var(--ss-line);
            border-radius: var(--ss-radius-xl);
            background: var(--ss-white);
            box-shadow: var(--ss-shadow-sm);
            margin-bottom: 1.25rem;
        }
        .ss-hero-cover {
            height: 68px;
            background:
                radial-gradient(circle at 12% 20%, rgba(43,151,114,.18), transparent 48%),
                radial-gradient(circle at 88% 30%, rgba(24,91,67,.16), transparent 52%),
                linear-gradient(120deg, #e7f5ee 0%, #f4faf6 55%, #eaf5ef 100%);
            border-bottom: 1px solid var(--ss-line);
        }
        .ss-hero-body {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
            flex-wrap: wrap;
            padding: 0 clamp(1.1rem, 2.5vw, 1.75rem) 1.35rem;
        }
        .ss-hero-user {
            display: flex;
            align-items: flex-end;
            gap: 1rem;
            margin-top: -34px;
            min-width: 0;
            flex: 1 1 280px;
        }
        .student-settings-avatar {
            display: grid;
            place-items: center;
            width: 84px;
            height: 84px;
            flex: 0 0 84px;
            overflow: hidden;
            border-radius: 20px;
            background: linear-gradient(135deg, var(--ss-700), var(--ss-500));
            border: 4px solid var(--ss-white);
            box-shadow: var(--ss-shadow-md);
            color: var(--ss-white);
            font-size: 1.9rem;
            font-weight: 800;
        }
        .student-settings-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            outline: 1px solid oklch(0 0 0 / 0.1);
            outline-offset: -1px;
        }
        .ss-hero-meta {
            min-width: 0;
            padding-top: 38px;
        }
        .ss-hero-name-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: .5rem;
        }
        .ss-hero-name {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -.025em;
            line-height: 1.25;
            color: var(--ss-900);
            overflow-wrap: break-word;
        }
        .ss-role-pill {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            background: var(--ss-100);
            border: 1px solid var(--ss-200);
            color: var(--ss-800);
            font-size: .74rem;
            font-weight: 700;
            line-height: 1.3;
        }
        .ss-hero-sub {
            margin: 4px 0 0;
            color: var(--ss-muted);
            font-size: .84rem;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }
        .ss-hero-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 6px;
            padding-top: 10px;
        }
        .ss-photo-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* ── Horizontal Segmented Tab Bar ───────────────────────────────── */
        .ss-tabs-wrap {
            margin-bottom: 1.25rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        .ss-tabs-wrap::-webkit-scrollbar { display: none; }
        .student-settings-nav {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            min-width: 100%;
            padding: 5px;
            border: 1px solid var(--ss-line);
            border-radius: 14px;
            background: #eef4f0;
        }
        .student-settings-nav a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            flex: 1 0 auto;
            min-height: 40px;
            padding: 8px 14px;
            border-radius: 10px;
            color: var(--ss-muted);
            font-size: .84rem;
            font-weight: 650;
            line-height: 1.3;
            text-decoration: none;
            white-space: nowrap;
            transition: background var(--ss-ease), color var(--ss-ease), box-shadow var(--ss-ease);
        }
        .student-settings-nav a svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
            opacity: .75;
            transition: opacity var(--ss-ease);
        }
        @media (hover: hover) {
            .student-settings-nav a:not([aria-current="location"]):hover {
                background: rgba(255,255,255,.55);
                color: var(--ss-900);
            }
            .student-settings-nav a:not([aria-current="location"]):hover svg { opacity: 1; }
        }
        .student-settings-nav a[aria-current="location"] {
            background: var(--ss-white);
            color: var(--ss-900);
            box-shadow: var(--ss-shadow-sm);
        }
        .student-settings-nav a[aria-current="location"] svg {
            opacity: 1;
            color: var(--ss-700);
        }

        /* ── Alerts ─────────────────────────────────────────────────────── */
        .student-settings-alert {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin: 0 0 1.25rem;
            padding: 13px 16px;
            border: 1.5px solid;
            border-radius: var(--ss-radius-md);
            font-size: .86rem;
            line-height: 1.55;
        }
        .student-settings-alert svg { width: 18px; height: 18px; flex-shrink: 0; margin-top: 2px; }
        .student-settings-alert.success { background: #f0faf4; border-color: #a3d9bb; color: #1a5c38; }
        .student-settings-alert.error   { background: #fff4f1; border-color: #f0c5c2; color: #7a1e1e; }
        .student-settings-alert ul { margin: .3rem 0 0; padding-inline-start: 1.2rem; }

        /* ── Section Panel Card ─────────────────────────────────────────── */
        .student-settings-section {
            scroll-margin-top: 100px;
            border: 1px solid var(--ss-line);
            border-radius: var(--ss-radius-xl);
            background: var(--ss-white);
            box-shadow: var(--ss-shadow-md);
            overflow: hidden;
        }
        .ss-section-body {
            padding: clamp(1.25rem, 3vw, 2rem);
        }
        .student-settings-section-header {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding-bottom: 1.25rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--ss-line);
        }
        .ss-section-icon {
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            border-radius: 10px;
            background: var(--ss-50);
            border: 1px solid var(--ss-line);
            color: var(--ss-700);
        }
        .ss-section-icon svg { width: 18px; height: 18px; }
        .student-settings-section-header h2 {
            margin: 0;
            color: var(--ss-900);
            font-size: 1.08rem;
            font-weight: 800;
            letter-spacing: -.02em;
        }
        .student-settings-section-header p {
            margin: 3px 0 0;
            color: var(--ss-muted);
            font-size: .85rem;
            line-height: 1.55;
        }

        /* ── Form Grid & Inputs ─────────────────────────────────────────── */
        .student-settings-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 20px;
        }
        .student-settings-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }
        .student-settings-field.full { grid-column: 1 / -1; }
        .student-settings-field label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: .8125rem;
            font-weight: 700;
            color: var(--ss-800);
        }
        .ss-lock-badge {
            margin-inline-start: auto;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: .72rem;
            font-weight: 600;
            color: var(--ss-muted);
        }
        .ss-lock-badge svg { width: 12px; height: 12px; }
        .student-settings-field input,
        .student-settings-field textarea,
        .student-settings-field select {
            width: 100%;
            min-width: 0;
            min-height: 44px;
            padding: 10px 13px;
            border: 1.5px solid var(--ss-line);
            border-radius: 10px;
            background: var(--ss-white);
            color: var(--ss-900);
            font: inherit;
            font-size: .92rem;
            line-height: 1.5;
            transition: border-color var(--ss-ease), box-shadow var(--ss-ease);
        }
        .student-settings-field textarea { min-height: 104px; resize: vertical; }
        @media (hover: hover) {
            .student-settings-field input:hover:not([readonly]):not(:disabled),
            .student-settings-field textarea:hover:not([readonly]):not(:disabled) {
                border-color: var(--ss-200);
            }
        }
        .student-settings-field input:focus,
        .student-settings-field textarea:focus,
        .student-settings-field select:focus {
            border-color: var(--ss-500);
            box-shadow: 0 0 0 3px rgba(43,151,114,.14);
            outline: none;
        }
        .student-settings-field input[readonly] {
            background: var(--ss-slate);
            border-color: #e4ece7;
            color: var(--ss-muted);
            cursor: default;
        }
        .student-settings-help {
            color: var(--ss-muted);
            font-size: .78rem;
            line-height: 1.45;
            font-variant-numeric: tabular-nums;
        }

        /* ── Buttons & Footer Bar ───────────────────────────────────────── */
        .student-settings-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 40px;
            padding: 8px 16px;
            border: 1.5px solid var(--ss-700);
            border-radius: 10px;
            background: var(--ss-700);
            color: var(--ss-white);
            font: inherit;
            font-size: .84rem;
            font-weight: 650;
            line-height: 1.35;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            box-shadow: var(--ss-shadow-xs);
            transition: background var(--ss-ease), border-color var(--ss-ease), box-shadow var(--ss-ease), transform var(--ss-ease);
        }
        .student-settings-button svg { width: 15px; height: 15px; flex-shrink: 0; }
        .student-settings-button.secondary {
            background: var(--ss-white);
            border-color: var(--ss-line);
            color: var(--ss-800);
            box-shadow: none;
        }
        .student-settings-button.danger {
            background: var(--ss-white);
            border-color: #f0c5c2;
            color: #9b2626;
            box-shadow: none;
        }
        @media (hover: hover) {
            .student-settings-button:hover {
                background: var(--ss-800);
                border-color: var(--ss-800);
                box-shadow: var(--ss-shadow-sm);
                transform: translateY(-1px);
            }
            .student-settings-button.secondary:hover {
                background: var(--ss-50);
                border-color: var(--ss-500);
            }
            .student-settings-button.danger:hover {
                background: #fff4f1;
                border-color: #d9736d;
                color: #7a1e1e;
            }
        }
        .student-settings-button:active { transform: translateY(0); box-shadow: none; }

        .ss-footer-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            padding: 1rem clamp(1.25rem, 3vw, 2rem);
            background: var(--ss-slate);
            border-top: 1px solid var(--ss-line);
        }
        .ss-footer-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-inline-start: auto;
        }

        /* ── Privacy Controls & Notices ─────────────────────────────────── */
        .student-settings-ai-intro {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            margin: 0 0 1.25rem;
            padding: 14px 16px;
            border: 1.5px solid #ead89e;
            border-radius: var(--ss-radius-md);
            background: #fffbef;
        }
        .student-settings-ai-intro-icon {
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            flex: 0 0 36px;
            border-radius: 10px;
            background: #ffefc2;
            color: #8a5a13;
        }
        .student-settings-ai-intro-icon svg { width: 18px; height: 18px; }
        .student-settings-ai-intro-copy { min-width: 0; }
        .student-settings-ai-intro-copy strong { display: block; color: #5c420c; font-size: .9rem; font-weight: 700; }
        .student-settings-ai-intro-copy p { margin: 4px 0 0; color: #755b22; font-size: .825rem; line-height: 1.55; }
        .student-settings-ai-intro-copy a {
            display: inline-flex;
            margin-top: 8px;
            color: var(--ss-700);
            font-size: .8rem;
            font-weight: 700;
            text-underline-offset: 3px;
        }
        .student-settings-notice {
            margin: 0 0 1.25rem;
            padding: 13px 16px;
            border: 1px solid var(--ss-line);
            border-radius: var(--ss-radius-md);
            background: var(--ss-slate);
            color: var(--ss-800);
            font-size: .84rem;
            line-height: 1.6;
        }
        .student-settings-notice strong { color: var(--ss-900); }
        .student-settings-control-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .student-settings-control {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 14px 16px;
            border: 1.5px solid var(--ss-line);
            border-radius: var(--ss-radius-md);
            background: var(--ss-white);
            transition: border-color var(--ss-ease), background var(--ss-ease);
        }
        @media (hover: hover) {
            .student-settings-control:hover {
                border-color: var(--ss-200);
                background: var(--ss-slate);
            }
        }
        .student-settings-control label { flex: 1; min-width: 0; cursor: pointer; }
        .student-settings-control strong { display: block; color: var(--ss-900); font-size: .9rem; font-weight: 700; line-height: 1.4; }
        .student-settings-control span { display: block; margin-top: 3px; color: var(--ss-muted); font-size: .81rem; line-height: 1.5; }
        .student-settings-control input[type=checkbox] {
            appearance: none;
            -webkit-appearance: none;
            position: relative;
            width: 44px;
            height: 25px;
            flex: 0 0 44px;
            margin-top: 2px;
            border: 1.5px solid #bfd1c7;
            border-radius: 999px;
            background: #e6ece8;
            cursor: pointer;
            transition: background var(--ss-ease), border-color var(--ss-ease);
        }
        .student-settings-control input[type=checkbox]::before {
            position: absolute;
            top: 2px;
            inset-inline-start: 2px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #fff;
            box-shadow: 0 1px 3px rgba(12,49,36,.22);
            content: "";
            transition: transform var(--ss-ease);
        }
        .student-settings-control input[type=checkbox]:checked {
            border-color: var(--ss-700);
            background: var(--ss-700);
        }
        .student-settings-control input[type=checkbox]:checked::before {
            transform: translateX(19px);
        }
        .student-settings-control--ai {
            border-color: var(--ss-200);
            background: var(--ss-50);
        }
        .student-settings-consent-status {
            display: inline-flex !important;
            align-items: center;
            gap: 6px;
            margin-top: 8px !important;
            margin-bottom: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: .74rem !important;
            font-weight: 700;
        }
        .student-settings-consent-status.enabled  { background: #d6f2e2; color: #145333; }
        .student-settings-consent-status.disabled { background: #fff0c7; color: #7c560f; }

        .student-settings-retention {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--ss-line);
        }
        .student-settings-retention label {
            display: block;
            margin-bottom: 6px;
            color: var(--ss-800);
            font-size: .8125rem;
            font-weight: 700;
        }
        .student-settings-retention select {
            width: 100%;
            max-width: 240px;
            min-height: 44px;
            padding: 8px 12px;
            border: 1.5px solid var(--ss-line);
            border-radius: 10px;
            background: var(--ss-white);
            color: var(--ss-900);
            font: inherit;
            font-size: .9rem;
        }
        .student-settings-muted {
            margin: 8px 0 0;
            color: var(--ss-muted);
            font-size: .81rem;
            line-height: 1.55;
        }
        .student-settings-data-note {
            margin: 1.25rem 0 0;
            padding: 12px 14px;
            border: 1px solid var(--ss-line);
            border-radius: 10px;
            background: var(--ss-slate);
            color: var(--ss-muted);
            font-size: .8rem;
            line-height: 1.55;
        }
        .student-settings-data-note strong { color: var(--ss-800); }

        /* ── Responsive ─────────────────────────────────────────────────── */
        @media (max-width: 720px) {
            .ss-hero-body { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .ss-hero-actions { align-items: flex-start; padding-top: 0; width: 100%; }
            .student-settings-form-grid { grid-template-columns: minmax(0, 1fr); }
            .student-settings-field.full { grid-column: auto; }
            .student-settings-topline-note { display: none; }
            .ss-footer-bar { flex-direction: column; align-items: stretch; }
            .ss-footer-actions { margin-inline-start: 0; width: 100%; }
            .ss-footer-actions .student-settings-button { flex: 1; }
        }
        @media (max-width: 420px) {
            .student-settings-avatar { width: 70px; height: 70px; flex-basis: 70px; border-radius: 16px; font-size: 1.55rem; }
            .ss-hero-user { margin-top: -28px; }
            .ss-hero-meta { padding-top: 32px; }
            .ss-photo-btns { width: 100%; }
            .ss-photo-btns .student-settings-button { flex: 1; }
        }

        /* Flat page-level account settings: content rests on the existing mint surface. */
        .student-settings-page { color: var(--ss-900); }
        .student-settings-topline { margin-bottom: .75rem; }
        .student-settings-backlink { min-height: 36px; padding-inline: 0; border: 0; border-radius: 0; background: transparent; }
        .student-settings-backlink:hover { background: transparent; box-shadow: none; }
        .student-settings-hero { margin-bottom: 1rem; }
        .student-settings-hero p, .student-settings-topline-note { display: none; }
        .ss-hero-card { position: static; overflow: visible; margin-bottom: 1rem; border: 0; border-radius: 0; background: transparent; box-shadow: none; }
        .ss-hero-cover { display: none; }
        .ss-hero-body { justify-content: flex-start; padding: 0; gap: 1rem; }
        .ss-hero-user { align-items: center; margin: 0; }
        .student-settings-avatar { width: 76px; height: 76px; flex-basis: 76px; border-radius: 50%; border: 2px solid #b6dfca; background: #d7eee2; box-shadow: none; color: var(--ss-800); }
        .student-settings-avatar img { outline: 0; }
        .ss-hero-meta { padding: 0; }
        .ss-role-pill { border: 0; background: #e2f1e8; }
        .ss-hero-actions { align-items: flex-start; padding-top: 0; }
        .ss-tabs-wrap { margin: .4rem 0 .85rem; overflow-x: auto; border-bottom: 1px solid #c8ddd0; }
        .student-settings-nav { display: flex; width: max-content; min-width: 0; gap: clamp(1.15rem, 4vw, 2rem); padding: 0; border: 0; border-radius: 0; background: transparent; }
        .student-settings-nav [role="tab"] { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; min-height: 44px; margin-bottom: -1px; padding: 0 .15rem; border: 0; border-bottom: 2px solid transparent; border-radius: 0; background: transparent; box-shadow: none; color: var(--ss-muted); font: inherit; font-size: .9rem; font-weight: 650; line-height: 1.3; white-space: nowrap; }
        .student-settings-nav [role="tab"] svg { display: none; }
        .student-settings-nav [role="tab"][aria-selected="true"] { border-bottom-color: var(--ss-600); color: var(--ss-900); }
        .student-settings-nav [role="tab"]:hover { background: transparent; color: var(--ss-700); }
        .student-settings-section { overflow: visible; border: 0; border-radius: 0; background: transparent; box-shadow: none; }
        .ss-section-body { padding: .85rem 0 1.1rem; }
        .student-settings-section-header { padding: 0; margin: 0 0 1rem; border: 0; gap: 0; }
        .ss-section-icon { display: none; }
        .student-settings-section-header h2 { font-size: 1.1rem; }
        .student-settings-section-header p { font-size: .83rem; }
        .student-settings-ai-intro { gap: .75rem; padding: 0 0 0 .75rem; border: 0; border-inline-start: 2px solid #d6bc72; border-radius: 0; background: transparent; }
        .student-settings-ai-intro-icon { display: none; }
        .student-settings-notice, .student-settings-data-note { padding: .35rem 0 .35rem .75rem; border-width: 0 0 0 2px; border-radius: 0; background: transparent; box-shadow: none; }
        .student-settings-control-list { gap: .9rem; }
        .student-settings-control, .student-settings-control--ai { align-items: flex-start; gap: .65rem; padding: 0; border: 0; border-radius: 0; background: transparent; }
        .student-settings-control:hover { border: 0; background: transparent; }
        .student-settings-control input[type="checkbox"] { appearance: auto; -webkit-appearance: checkbox; width: 16px; height: 16px; flex: 0 0 16px; margin: .15rem 0 0; border: 0; border-radius: 0; background: initial; accent-color: var(--ss-700); }
        .student-settings-control input[type="checkbox"]::before { display: none; }
        .student-settings-control--ai { border-inline-start: 2px solid #9ac9ad; padding-inline-start: .65rem; }
        .student-settings-retention { padding: 0; border: 0; border-radius: 0; background: transparent; }
        .student-settings-consent-status { border-radius: 999px; box-shadow: none; }
        .ss-footer-bar { padding: .9rem 0 0; border-top: 1px solid #c8ddd0; border-radius: 0; background: transparent; box-shadow: none; }
        @media (max-width: 720px) {
            .student-settings-page { padding-top: .75rem; }
            .student-settings-wrap { padding-inline: 1rem; }
            .ss-hero-body { align-items: center; flex-direction: row; flex-wrap: wrap; }
            .ss-hero-user { flex-basis: 100%; }
            .ss-hero-actions { width: 100%; }
            .student-settings-nav { gap: 1.25rem; min-width: max-content; }
            .student-settings-nav [role="tab"] { min-height: 42px; font-size: .84rem; }
        }
        @media (max-width: 420px) {
            .student-settings-avatar { width: 64px; height: 64px; flex-basis: 64px; border-radius: 50%; }
            .ss-hero-user { margin: 0; }
            .ss-hero-meta { padding: 0; }
            .ss-photo-btns { width: auto; }
            .ss-photo-btns .student-settings-button { flex: 0 0 auto; }
        }
    </style>

    <div class="student-settings-wrap">
        <div class="student-settings-topline">
            <a href="{{ route('student.insights') }}" class="student-settings-backlink">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 18-6-6 6-6"/>
                </svg>
                Back to dashboard
            </a>
            <span class="student-settings-topline-note">Your account, your choices</span>
        </div>

        <header class="student-settings-hero">
            <h1>Settings and privacy</h1>
            <p>Manage your profile and decide how optional MAGIREM AI features use your information.</p>
        </header>

        @if(session('success'))
            <div class="student-settings-alert success" role="status">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414L8 15.414 3.293 10.707a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                <div>{{ session('success') }}</div>
            </div>
        @endif
        @if($errors->any())
            <div class="student-settings-alert error" role="alert">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                <div>
                    <strong>Please review the highlighted settings.</strong>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            </div>
        @endif

        {{-- ── Hero Identity Banner Card ────────────────────────────────── --}}
        <div class="ss-hero-card">
            <div class="ss-hero-cover" aria-hidden="true"></div>
            <div class="ss-hero-body">
                <div class="ss-hero-user">
                    <div class="student-settings-avatar" id="settingsAvatarDisplay">
                        @if(auth()->user()->profile_picture_url)
                            <img data-profile-photo-preview src="{{ auth()->user()->profile_picture_url }}" alt="Profile photo">
                        @else
                            <span data-settings-avatar-initial>{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <div class="ss-hero-meta">
                        <div class="ss-hero-name-row">
                            <h2 class="ss-hero-name">{{ auth()->user()->name }}</h2>
                            <span class="ss-role-pill">{{ ucfirst(auth()->user()->role) }}</span>
                        </div>
                        <p class="ss-hero-sub">{{ auth()->user()->email }}@if(auth()->user()->student_id) &bull; ID {{ auth()->user()->student_id }} @endif</p>
                    </div>
                </div>
                <div class="ss-hero-actions">
                    <div class="ss-photo-btns">
                        <input form="studentProfileForm" type="file" id="settingsProfilePicture" name="profile_picture"
                               accept="image/jpeg,image/png,image/webp" data-profile-photo-input
                               aria-describedby="settingsProfilePhotoHelp settingsProfilePhotoStatus"
                               style="display:none">
                        <button type="button" class="student-settings-button secondary"
                                data-profile-photo-trigger="settingsProfilePicture"
                                aria-controls="settingsProfilePicture">
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4 5a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2V7a2 2 0 00-2-2h-1.586a1 1 0 01-.707-.293l-1.121-1.121A2 2 0 0011.172 3H8.828a2 2 0 00-1.414.586L6.293 4.707A1 1 0 015.586 5H4zm6 9a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"/></svg>
                            Change photo
                        </button>
                        @if(auth()->user()->profile_picture)
                            <button form="studentProfileForm" type="submit" class="student-settings-button danger"
                                    name="remove_profile_picture" value="1">Remove</button>
                        @endif
                    </div>
                    <span class="student-settings-help" id="settingsProfilePhotoHelp">JPEG, PNG, or WebP · Max 5 MB</span>
                    <span class="student-settings-help" id="settingsProfilePhotoStatus" data-profile-photo-status role="status" aria-live="polite" style="margin-top:0"></span>
                </div>
            </div>
        </div>

        {{-- ── Horizontal Segmented Tab Bar ─────────────────────────────── --}}
        <div class="ss-tabs-wrap">
            <div class="student-settings-nav profile-settings-navigation" role="tablist" aria-label="Student settings sections">
                <button type="button" role="tab" id="profile-tab" aria-controls="profile" aria-selected="{{ $activeSettingsPanel === 'profile' ? 'true' : 'false' }}" tabindex="{{ $activeSettingsPanel === 'profile' ? '0' : '-1' }}">Personal Information</button>
                <button type="button" role="tab" id="privacy-tab" aria-controls="privacy" aria-selected="{{ $activeSettingsPanel === 'privacy' ? 'true' : 'false' }}" tabindex="{{ $activeSettingsPanel === 'privacy' ? '0' : '-1' }}">Privacy &amp; AI</button>
                <button type="button" role="tab" id="security-tab" aria-controls="security" aria-selected="{{ $activeSettingsPanel === 'security' ? 'true' : 'false' }}" tabindex="{{ $activeSettingsPanel === 'security' ? '0' : '-1' }}">Security</button>
            </div>
        </div>

        <div class="profile-settings-main">
            {{-- ── Profile Section ──────────────────────────────────────── --}}
            <section id="profile" class="student-settings-section" role="tabpanel" aria-labelledby="profile-tab" tabindex="0" data-settings-panel @if($activeSettingsPanel !== 'profile') hidden @endif>
                <form id="studentProfileForm" action="{{ route('account.profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="ss-section-body">
                        <div class="student-settings-section-header">
                            <div class="ss-section-icon" aria-hidden="true">
                                <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg>
                            </div>
                            <div>
                                <h2 id="profile-settings-heading">Personal information</h2>
                                <p>Manage how you appear in MAGIREM.</p>
                            </div>
                        </div>

                        <div class="student-settings-form-grid">
                            <div class="student-settings-field">
                                <label for="settings_name">Full name</label>
                                <input type="text" id="settings_name" name="name"
                                       value="{{ old('name', auth()->user()->name) }}"
                                       maxlength="255" autocomplete="name" required>
                            </div>
                            <div class="student-settings-field">
                                <label for="settings_email">
                                    Institutional sign-in email
                                    <span class="ss-lock-badge"><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>Protected</span>
                                </label>
                                <input type="email" id="settings_email"
                                       value="{{ auth()->user()->email }}" readonly
                                       aria-describedby="settingsInstitutionalNote">
                            </div>
                            <div class="student-settings-field">
                                <label for="settings_student_id">
                                    Student ID
                                    <span class="ss-lock-badge"><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>Protected</span>
                                </label>
                                <input type="text" id="settings_student_id"
                                       value="{{ auth()->user()->student_id }}" readonly
                                       aria-describedby="settingsInstitutionalNote">
                            </div>
                            <div class="student-settings-field">
                                <label for="settings_year_level">
                                    Year level
                                    <span class="ss-lock-badge"><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>Protected</span>
                                </label>
                                <input type="text" id="settings_year_level"
                                       value="{{ auth()->user()->year_level }}" readonly
                                       aria-describedby="settingsInstitutionalNote">
                            </div>
                            <div class="student-settings-field full">
                                <label for="settings_program">
                                    Program
                                    <span class="ss-lock-badge"><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>Protected</span>
                                </label>
                                <input type="text" id="settings_program"
                                       value="{{ auth()->user()->program }}" readonly
                                       aria-describedby="settingsInstitutionalNote">
                            </div>
                            <div class="student-settings-field full">
                                <label for="settings_bio">About</label>
                                <textarea id="settings_bio" name="bio" rows="3" maxlength="500" placeholder="Write a short note about yourself...">{{ old('bio', auth()->user()->bio) }}</textarea>
                                <span class="student-settings-help"><span id="settingsBioCharCount">0</span>/500 characters</span>
                            </div>
                        </div>
                    </div>

                    <div class="ss-footer-bar">
                        <p id="settingsInstitutionalNote" class="student-settings-help" style="margin:0">Institutional account details are managed separately.</p>
                        <div class="ss-footer-actions">
                            <button type="submit" class="student-settings-button">
                                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414L8 15.414 3.293 10.707a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                Save changes
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            {{-- ── Privacy & AI Section ─────────────────────────────────── --}}
            <section id="privacy" class="student-settings-section" role="tabpanel" aria-labelledby="privacy-tab" tabindex="0" data-settings-panel @if($activeSettingsPanel !== 'privacy') hidden @endif>
                <form action="{{ route('student.privacy.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="consent_policy_version" value="{{ config('privacy.consent_policy_version') }}">

                    <div class="ss-section-body">
                        <div class="student-settings-section-header">
                            <div class="ss-section-icon" aria-hidden="true">
                                <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            </div>
                            <div>
                                <h2 id="privacy-settings-heading">Privacy &amp; AI</h2>
                                <p>Choose what you want to share. Optional features stay off until you opt in and save.</p>
                            </div>
                        </div>

                        @unless($settings->hasCurrentConsent('allow_ai_recommendations'))
                            <div class="student-settings-ai-intro">
                                <div class="student-settings-ai-intro-icon" aria-hidden="true">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v2m6.36.64-1.42 1.42M21 12h-2M5 12H3m3.64-6.36L8.06 7.06M12 19v2m7-9a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/>
                                    </svg>
                                </div>
                                <div class="student-settings-ai-intro-copy">
                                    <strong>MAGI chat is currently off</strong>
                                    <p>To start chatting, turn on AI Recommendations below and save. You can change this choice anytime.</p>
                                    <a href="#privacy_allow_ai_recommendations">Review AI access</a>
                                </div>
                            </div>
                        @endunless

                        <div class="student-settings-notice">
                            <strong>MAGI chat requires only AI Recommendations consent.</strong><br>
                            Analytics, emotion analytics, counselor sharing, community participation, and automatic Notes copies are optional and do not unlock AI chat. When you save, consent choices are recorded by purpose, time, and privacy notice version ({{ config('privacy.consent_policy_version') }}). Admin emotional analytics use only new interactions with the required permissions already active at interaction time. Revoking consent does not delete private chat history or Notes. Long-term AI memory is separate and is not enabled by this form.
                        </div>

                        @if($analyticsConsentNeedsReview['share_analytics'] || $analyticsConsentNeedsReview['share_emotion_data'])
                            <div class="student-settings-notice">
                                <strong>Review your analytics choices</strong>
                                <p>Your earlier analytics choices remain saved, but need a current consent record. Review each optional setting below, then select “Confirm analytics choices” to record your choices for future interactions. Leave a setting off to decline it. This applies only from the time you confirm and does not change earlier conversations. MAGI chat access is unchanged.</p>
                                @error('renew_analytics_consent')<p class="student-settings-consent-status disabled">{{ $message }}</p>@enderror
                            </div>
                        @endif

                        <div class="student-settings-control-list">
                            <div class="student-settings-control">
                                <input type="checkbox" id="privacy_share_with_counselor" name="share_with_counselor" value="1" {{ $settings->share_with_counselor ? 'checked' : '' }}>
                                <label for="privacy_share_with_counselor">
                                    <strong>Share with Counselor</strong>
                                    <span>Allow your assigned counselor to view entries and mood data.</span>
                                </label>
                            </div>
                            <div class="student-settings-control">
                                <input type="checkbox" id="privacy_share_analytics" name="share_analytics" value="1" {{ $settings->share_analytics ? 'checked' : '' }}>
                                <label for="privacy_share_analytics">
                                    <strong>Share Analytics</strong>
                                    <span>Allow privacy-protected usage analytics about how MAGIREM services are used. This does not include GoEmotions labels or conversation text, and is not required for MAGI chat.</span>
                                    @if($analyticsConsentNeedsReview['share_analytics'])
                                        <span class="student-settings-consent-status disabled">Earlier choice needs confirmation for future analytics</span>
                                    @endif
                                </label>
                            </div>
                            <div class="student-settings-control">
                                <input type="checkbox" id="privacy_allow_anonymous_community" name="allow_anonymous_community" value="1" {{ $settings->allow_anonymous_community ? 'checked' : '' }}>
                                <label for="privacy_allow_anonymous_community">
                                    <strong>Anonymous Community Participation</strong>
                                    <span>Allow anonymous participation in community features.</span>
                                </label>
                            </div>
                            <div class="student-settings-control">
                                <input type="checkbox" id="privacy_share_emotion_data" name="share_emotion_data" value="1" {{ $settings->share_emotion_data ? 'checked' : '' }}>
                                <label for="privacy_share_emotion_data">
                                    <strong>Share Emotion Analytics</strong>
                                    <span>Allow accepted native GoEmotions labels from future MAGI interactions to contribute to privacy-protected Admin trends. Conversation text is not included. This is optional, is not required for MAGI chat, and requires Share Analytics.</span>
                                    @error('share_emotion_data')<span class="student-settings-consent-status disabled">{{ $message }}</span>@enderror
                                    @if($analyticsConsentNeedsReview['share_emotion_data'])
                                        <span class="student-settings-consent-status disabled">Earlier choice needs confirmation for future emotion analytics</span>
                                    @endif
                                </label>
                            </div>
                            <div class="student-settings-control">
                                <input type="checkbox" id="privacy_auto_journal_entry" name="auto_journal_entry" value="1" {{ $settings->auto_journal_entry ? 'checked' : '' }}>
                                <label for="privacy_auto_journal_entry">
                                    <strong>Automatic Journal History</strong>
                                    <span>Copy future messages you send to private Notes. This does not control or delete chat history; turning it off stops future copies.</span>
                                    @if($settings->hasCurrentConsent('auto_journal_entry'))
                                        <span class="student-settings-consent-status enabled">On · future messages will be copied to Notes</span>
                                    @elseif($settings->auto_journal_entry)
                                        <span class="student-settings-consent-status disabled">Review and save to activate for future messages</span>
                                    @else
                                        <span class="student-settings-consent-status disabled">Off · no automatic Notes copies</span>
                                    @endif
                                </label>
                            </div>
                            <div class="student-settings-control student-settings-control--ai">
                                <input type="checkbox" id="privacy_allow_ai_recommendations" name="allow_ai_recommendations" value="1" {{ $settings->allow_ai_recommendations ? 'checked' : '' }}>
                                <label for="privacy_allow_ai_recommendations">
                                    <strong>AI Recommendations</strong>
                                    <span>Required for MAGI chat so MAGI can process your messages for personalized, non-diagnostic responses. This does not grant optional analytics or sharing consent.</span>
                                    @if($settings->hasCurrentConsent('allow_ai_recommendations'))
                                        <span class="student-settings-consent-status enabled">On · AI chat ready</span>
                                    @elseif($settings->allow_ai_recommendations)
                                        <span class="student-settings-consent-status disabled">Review and save to activate</span>
                                        <span style="color:#8a5a13">Your earlier choice needs to be confirmed under the current privacy notice.</span>
                                    @else
                                        <span class="student-settings-consent-status disabled">Off · turn on and save to use AI chat</span>
                                    @endif
                                    <span>Personalized resource suggestions ask separately before recent visible MAGI conversation excerpts are analyzed. Journal-only entries are not used.</span>
                                </label>
                            </div>
                        </div>

                        <div class="student-settings-retention">
                            <label for="data_retention_days">Data retention</label>
                            <select id="data_retention_days" name="data_retention_days">
                                @foreach([30=>'30 days',90=>'90 days',180=>'180 days',365=>'1 year',730=>'2 years'] as $days=>$label)
                                    <option value="{{ $days }}" {{ (int)$settings->data_retention_days === $days ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="student-settings-muted">Safety processing is governed separately from optional sharing. Export and deletion remain separate, authorized workflows.</p>
                            @if(!config('privacy.crisis_safeguard_policy_version'))
                                <p style="margin:.5rem 0 0;color:#8b2525;font-size:.84rem"><strong>Deployment notice:</strong> an approved institutional crisis-safeguard policy version has not been configured.</p>
                            @endif
                        </div>

                        <p class="student-settings-data-note">
                            <strong>Data requests:</strong> data export and account deletion are not self-service yet. Contact your administrator for help.
                        </p>
                    </div>

                    <div class="ss-footer-bar">
                        <p class="student-settings-help" style="margin:0">Revocation does not automatically delete historical records.</p>
                        <div class="ss-footer-actions">
                            <a href="{{ route('student.insights') }}" class="student-settings-button secondary">Cancel</a>
                            @if($analyticsConsentNeedsReview['share_analytics'] || $analyticsConsentNeedsReview['share_emotion_data'])
                                <button type="submit" name="renew_analytics_consent" value="1" class="student-settings-button">Confirm analytics choices</button>
                            @endif
                            <button type="submit" class="student-settings-button">Save Privacy Settings</button>
                        </div>
                    </div>
                </form>
            </section>

            {{-- ── Security Section ─────────────────────────────────────── --}}
            <section id="security" class="student-settings-section" role="tabpanel" aria-labelledby="security-tab" tabindex="0" data-settings-panel @if($activeSettingsPanel !== 'security') hidden @endif>
                <div class="ss-section-body">
                    <div class="student-settings-section-header">
                        <div class="ss-section-icon" aria-hidden="true">
                            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                        </div>
                        <div>
                            <h2 id="student-security-title">Security</h2>
                            <p>Your institutional email remains your sign-in address.</p>
                        </div>
                    </div>
                    <p class="student-settings-notice" style="margin-bottom:0">
                        To reset your password, sign out and choose <strong>“Forgot password”</strong> on the sign-in page. Institutional account details are managed separately.
                    </p>
                </div>
            </section>
        </div>
    </div>
</div>

<script>
(function () {
    const bio = document.getElementById('settings_bio');
    const count = document.getElementById('settingsBioCharCount');
    if (bio && count) {
        const update = function () { count.textContent = bio.value.length; };
        bio.addEventListener('input', update);
        update();
    }
})();
</script>
@endsection
