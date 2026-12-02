@extends('layouts.app')

@section('title', 'Profile settings')

@section('content')
<section class="ap" aria-labelledby="ap-title" data-profile-settings>
    @php
        $staffProfile = (array) ($user->professional_profile ?? []);
        $roleLabel = $user->staff_position ?: ($user->isAdmin() ? 'Administrator' : ($user->isStudent() ? 'Student' : 'Guidance personnel'));
        $institutionalAddress = strtolower((string) ($user->institutional_email ?: $user->email));
        $verifiedInstitution = $user->institutional_verified_at && str_ends_with($institutionalAddress, '@minsu.edu.ph');
        $firstProfileError = array_key_first($errors->messages());
        $activeProfilePanel = match (true) {
            is_string($firstProfileError) && (str_starts_with($firstProfileError, 'professional_profile.') || in_array($firstProfileError, ['specialization', 'years_of_experience', 'availability_schedule'], true)) => 'account-guidance',
            is_string($firstProfileError) && in_array($firstProfileError, ['notification_email', 'notification_email_enabled', 'current_password', 'code'], true) => 'account-email',
            is_string($firstProfileError) && str_contains($firstProfileError, 'privacy') => 'account-privacy',
            is_string($firstProfileError) && str_contains($firstProfileError, 'password') => 'account-security',
            default => 'account-personal',
        };
    @endphp

    @include('account.profile.section-navigation')

    <style>
        /* ── Design Tokens ────────────────────────────────────────────── */
        .ap {
            --ap-900: #0c3124;
            --ap-800: #124332;
            --ap-700: #185b43;
            --ap-600: #1f7055;
            --ap-500: #2b9772;
            --ap-200: #c3dfd0;
            --ap-100: #e3f3eb;
            --ap-50:  #f3faf6;
            --ap-slate: #f6f9f7;
            --ap-muted: #526b5e;
            --ap-line: #dde8e1;
            --ap-white: #ffffff;
            --ap-shadow-xs: 0 1px 2px rgba(12,49,36,.04);
            --ap-shadow-sm: 0 2px 8px rgba(12,49,36,.05), 0 1px 2px rgba(12,49,36,.04);
            --ap-shadow-md: 0 8px 28px rgba(12,49,36,.06), 0 2px 6px rgba(12,49,36,.04);
            --ap-radius-sm: 8px;
            --ap-radius-md: 12px;
            --ap-radius-lg: 16px;
            --ap-radius-xl: 20px;
            --ap-ease: 160ms cubic-bezier(.4,0,.2,1);

            display: block;
            width: 100%;
            max-width: 980px;
            min-width: 0;
            box-sizing: border-box;
            margin: clamp(1rem, 2.5vw, 2rem) auto 3.5rem;
            padding: 0 clamp(.75rem, 2vw, 1.5rem);
            color: var(--ap-800);
            font-family: inherit;
        }
        .ap *, .ap *::before, .ap *::after { box-sizing: border-box; }

        /* ── Top Page Header ──────────────────────────────────────────── */
        .ap__topbar {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .ap__topbar h1 {
            margin: 0;
            font-size: clamp(1.5rem, 2.5vw, 1.85rem);
            font-weight: 800;
            letter-spacing: -.03em;
            line-height: 1.15;
            color: var(--ap-900);
        }
        .ap__topbar p {
            margin: .3rem 0 0;
            color: var(--ap-muted);
            font-size: .9rem;
            line-height: 1.5;
        }

        /* ── Hero Identity Banner Card ────────────────────────────────── */
        .ap__hero-card {
            position: relative;
            overflow: hidden;
            border: 1px solid var(--ap-line);
            border-radius: var(--ap-radius-xl);
            background: var(--ap-white);
            box-shadow: var(--ap-shadow-sm);
            margin-bottom: 1.25rem;
        }
        .ap__hero-cover {
            height: 68px;
            background:
                radial-gradient(circle at 12% 20%, rgba(43,151,114,.18), transparent 48%),
                radial-gradient(circle at 88% 30%, rgba(24,91,67,.16), transparent 52%),
                linear-gradient(120deg, #e7f5ee 0%, #f4faf6 55%, #eaf5ef 100%);
            border-bottom: 1px solid var(--ap-line);
        }
        .ap__hero-body {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
            flex-wrap: wrap;
            padding: 0 clamp(1.1rem, 2.5vw, 1.75rem) 1.35rem;
        }
        .ap__hero-user {
            display: flex;
            align-items: flex-end;
            gap: 1rem;
            margin-top: -34px;
            min-width: 0;
            flex: 1 1 280px;
        }
        .ap__avatar {
            display: grid;
            place-items: center;
            width: 84px;
            height: 84px;
            flex: 0 0 84px;
            border-radius: 20px;
            background: linear-gradient(135deg, var(--ap-700), var(--ap-500));
            border: 4px solid var(--ap-white);
            box-shadow: var(--ap-shadow-md);
            color: var(--ap-white);
            font-size: 1.9rem;
            font-weight: 800;
            overflow: hidden;
        }
        .ap__avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            outline: 1px solid oklch(0 0 0 / 0.1);
            outline-offset: -1px;
        }
        .ap__hero-meta {
            min-width: 0;
            padding-top: 38px;
        }
        .ap__hero-name-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: .5rem;
        }
        .ap__hero-name {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -.025em;
            line-height: 1.25;
            color: var(--ap-900);
            overflow-wrap: break-word;
        }
        .ap__role-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            background: var(--ap-100);
            border: 1px solid var(--ap-200);
            color: var(--ap-800);
            font-size: .74rem;
            font-weight: 700;
            line-height: 1.3;
        }
        .ap__hero-sub {
            margin: 4px 0 0;
            color: var(--ap-muted);
            font-size: .84rem;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }
        .ap__hero-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 6px;
            padding-top: 10px;
        }
        .ap__photo-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .ap__photo-help {
            margin: 0;
            color: var(--ap-muted);
            font-size: .75rem;
            line-height: 1.4;
        }
        .ap__photo-status {
            margin: 0;
            color: var(--ap-700);
            font-size: .78rem;
            font-weight: 600;
        }
        .ap__photo-input {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0,0,0,0);
            white-space: nowrap;
            border: 0;
        }

        /* ── Segmented Horizontal Tab Bar ─────────────────────────────── */
        .ap__tabs-wrap {
            margin-bottom: 1.25rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        .ap__tabs-wrap::-webkit-scrollbar { display: none; }
        .ap__tabs {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            min-width: 100%;
            padding: 5px;
            border: 1px solid var(--ap-line);
            border-radius: 14px;
            background: #eef4f0;
        }
        .ap__tabs a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            flex: 1 0 auto;
            min-height: 40px;
            padding: 8px 14px;
            border-radius: 10px;
            color: var(--ap-muted);
            font-size: .84rem;
            font-weight: 650;
            line-height: 1.3;
            text-decoration: none;
            white-space: nowrap;
            transition: background var(--ap-ease), color var(--ap-ease), box-shadow var(--ap-ease);
        }
        .ap__tabs a svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
            opacity: .75;
            transition: opacity var(--ap-ease);
        }
        @media (hover: hover) {
            .ap__tabs a:not([aria-current="location"]):hover {
                background: rgba(255,255,255,.55);
                color: var(--ap-900);
            }
            .ap__tabs a:not([aria-current="location"]):hover svg { opacity: 1; }
        }
        .ap__tabs a[aria-current="location"] {
            background: var(--ap-white);
            color: var(--ap-900);
            box-shadow: var(--ap-shadow-sm);
        }
        .ap__tabs a[aria-current="location"] svg {
            opacity: 1;
            color: var(--ap-700);
        }

        /* ── Main Panel Card ──────────────────────────────────────────── */
        .ap__panel {
            background: var(--ap-white);
            border: 1px solid var(--ap-line);
            border-radius: var(--ap-radius-xl);
            box-shadow: var(--ap-shadow-md);
            overflow: hidden;
        }
        .ap__panel-body {
            padding: clamp(1.25rem, 3vw, 2rem);
        }
        .ap__section {
            scroll-margin-top: 100px;
        }
        .ap__section-head {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding-bottom: 1.25rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--ap-line);
        }
        .ap__section-icon {
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            border-radius: 10px;
            background: var(--ap-50);
            border: 1px solid var(--ap-line);
            color: var(--ap-700);
        }
        .ap__section-icon svg { width: 18px; height: 18px; }
        .ap__section-head h2 {
            margin: 0;
            font-size: 1.08rem;
            font-weight: 800;
            letter-spacing: -.02em;
            color: var(--ap-900);
        }
        .ap__section-head p {
            margin: 3px 0 0;
            color: var(--ap-muted);
            font-size: .85rem;
            line-height: 1.55;
        }

        /* ── Form Grid & Inputs ───────────────────────────────────────── */
        .ap__grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 20px;
        }
        .ap__full { grid-column: 1 / -1; }
        .ap__field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }
        .ap__field label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: .8125rem;
            font-weight: 700;
            color: var(--ap-800);
        }
        .ap__label-hint {
            font-size: .76rem;
            font-weight: 500;
            color: var(--ap-muted);
        }
        .ap__lock-badge {
            margin-inline-start: auto;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: .72rem;
            font-weight: 600;
            color: var(--ap-muted);
        }
        .ap__lock-badge svg { width: 12px; height: 12px; }
        .ap__input {
            box-sizing: border-box;
            width: 100%;
            min-width: 0;
            min-height: 44px;
            padding: 10px 13px;
            border: 1.5px solid var(--ap-line);
            border-radius: 10px;
            background: var(--ap-white);
            color: var(--ap-900);
            font: inherit;
            font-size: .92rem;
            line-height: 1.5;
            transition: border-color var(--ap-ease), box-shadow var(--ap-ease), background var(--ap-ease);
        }
        @media (hover: hover) {
            .ap__input:hover:not([readonly]):not(:disabled) {
                border-color: var(--ap-200);
            }
        }
        .ap__input:focus, .ap__input:focus-visible {
            border-color: var(--ap-500);
            box-shadow: 0 0 0 3px rgba(43,151,114,.14);
            outline: none;
        }
        .ap__input[readonly], .ap__input:disabled {
            background: var(--ap-slate);
            border-color: #e4ece7;
            color: var(--ap-muted);
            cursor: default;
        }
        textarea.ap__input {
            min-height: 104px;
            resize: vertical;
        }
        .ap__field-hint {
            font-size: .78rem;
            color: var(--ap-muted);
            line-height: 1.5;
        }
        .ap__field-error {
            font-size: .8rem;
            font-weight: 600;
            color: #9b2626;
        }

        /* ── Checkboxes ───────────────────────────────────────────────── */
        .ap__fieldset { border: 0; margin: 0; padding: 0; min-width: 0; }
        .ap__legend { font-size: .8125rem; font-weight: 700; color: var(--ap-800); margin-bottom: 10px; display: block; }
        .ap__choices {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr));
            gap: 10px;
        }
        .ap__choice {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 46px;
            padding: 10px 13px;
            border: 1.5px solid var(--ap-line);
            border-radius: 10px;
            background: var(--ap-white);
            color: var(--ap-800);
            font-size: .85rem;
            font-weight: 500;
            line-height: 1.35;
            cursor: pointer;
            transition: border-color var(--ap-ease), background var(--ap-ease), box-shadow var(--ap-ease);
        }
        .ap__choice input[type="checkbox"] {
            appearance: auto;
            flex-shrink: 0;
            width: 17px;
            height: 17px;
            margin: 0;
            accent-color: var(--ap-700);
            cursor: pointer;
        }
        @media (hover: hover) {
            .ap__choice:hover { border-color: var(--ap-500); background: var(--ap-50); }
        }
        .ap__choice:has(input:checked) {
            border-color: var(--ap-600);
            background: var(--ap-50);
            font-weight: 600;
        }
        .ap__check {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 13px 15px;
            border: 1.5px solid var(--ap-line);
            border-radius: 10px;
            background: var(--ap-slate);
            font-size: .85rem;
            color: var(--ap-800);
            line-height: 1.5;
            cursor: pointer;
        }
        .ap__check input[type="checkbox"] {
            flex-shrink: 0;
            width: 17px;
            height: 17px;
            margin-top: 2px;
            accent-color: var(--ap-700);
        }

        /* ── Buttons ──────────────────────────────────────────────────── */
        .ap__btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 40px;
            padding: 8px 16px;
            border: 1.5px solid var(--ap-line);
            border-radius: 10px;
            background: var(--ap-white);
            color: var(--ap-800);
            font: inherit;
            font-size: .84rem;
            font-weight: 650;
            line-height: 1.35;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: background var(--ap-ease), border-color var(--ap-ease), box-shadow var(--ap-ease), transform var(--ap-ease);
        }
        .ap__btn svg { width: 15px; height: 15px; flex-shrink: 0; }
        .ap__btn--primary {
            background: var(--ap-700);
            border-color: var(--ap-700);
            color: var(--ap-white);
            box-shadow: var(--ap-shadow-xs);
        }
        .ap__btn--danger {
            color: #9b2626;
            border-color: #f0c5c2;
        }
        @media (hover: hover) {
            .ap__btn:hover { background: var(--ap-50); border-color: var(--ap-500); box-shadow: var(--ap-shadow-xs); transform: translateY(-1px); }
            .ap__btn--primary:hover { background: var(--ap-800); border-color: var(--ap-800); box-shadow: var(--ap-shadow-sm); }
            .ap__btn--danger:hover { background: #fff4f1; border-color: #d9736d; color: #7a1e1e; }
        }
        .ap__btn:active { transform: translateY(0); box-shadow: none; }

        /* ── Footer Action Bar ────────────────────────────────────────── */
        .ap__footer-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            padding: 1rem clamp(1.25rem, 3vw, 2rem);
            background: var(--ap-slate);
            border-top: 1px solid var(--ap-line);
        }
        .ap__save-hint {
            margin: 0;
            color: var(--ap-muted);
            font-size: .8rem;
            line-height: 1.45;
        }

        /* ── Alerts & Callouts ────────────────────────────────────────── */
        .ap__alert {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            padding: 13px 16px;
            border-radius: var(--ap-radius-md);
            border: 1.5px solid;
            font-size: .86rem;
            line-height: 1.55;
            margin-bottom: 1.25rem;
        }
        .ap__alert svg { width: 18px; height: 18px; flex-shrink: 0; margin-top: 2px; }
        .ap__alert--success { background: #f0faf4; border-color: #a3d9bb; color: #1a5c38; }
        .ap__alert--warning { background: #fffbea; border-color: #f0d57a; color: #6b4b00; }
        .ap__alert--error   { background: #fff4f1; border-color: #f0c5c2; color: #7a1e1e; }
        .ap__alert ul { margin: .3rem 0 0; padding-inline-start: 1.2rem; }

        .ap__note {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 16px;
            border-radius: var(--ap-radius-md);
            background: var(--ap-slate);
            border: 1px solid var(--ap-line);
            font-size: .86rem;
            line-height: 1.6;
            color: var(--ap-800);
        }
        .ap__note svg { width: 18px; height: 18px; flex-shrink: 0; margin-top: 2px; color: var(--ap-700); }

        .ap__status {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 11px 14px;
            border: 1px solid var(--ap-line);
            border-radius: 10px;
            background: var(--ap-50);
            font-size: .85rem;
            font-weight: 500;
            color: var(--ap-800);
            line-height: 1.45;
        }
        .ap__status-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }

        .ap__verify-row {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 12px;
            margin-top: 1rem;
        }
        .ap__verify-row .ap__field { flex: 1 1 200px; }

        /* ── Responsive ───────────────────────────────────────────────── */
        @media (max-width: 720px) {
            .ap__hero-body { flex-direction: column; align-items: flex-start; gap: 1rem; }
            .ap__hero-actions { align-items: flex-start; padding-top: 0; width: 100%; }
            .ap__grid { grid-template-columns: minmax(0, 1fr); }
            .ap__full { grid-column: auto; }
            .ap__footer-bar { flex-direction: column; align-items: stretch; }
            .ap__footer-bar .ap__btn { width: 100%; }
        }
        @media (max-width: 420px) {
            .ap__avatar { width: 70px; height: 70px; flex-basis: 70px; border-radius: 16px; font-size: 1.55rem; }
            .ap__hero-user { margin-top: -28px; }
            .ap__hero-meta { padding-top: 32px; }
            .ap__photo-btns { width: 100%; }
            .ap__photo-btns .ap__btn { flex: 1; }
        }

        /* Flat, page-level account layout; only controls retain field boundaries. */
        .ap { max-width: 1120px; color: var(--ap-900); }
        .ap__topbar { margin-bottom: 1.35rem; }
        .ap__topbar p { display: none; }
        .ap__hero-card, .ap__panel { overflow: visible; border: 0; border-radius: 0; background: transparent; box-shadow: none; }
        .ap__hero-card { margin-bottom: 1.2rem; }
        .ap__hero-cover { display: none; }
        .ap__hero-body { justify-content: flex-start; padding: 0; gap: 1.25rem; }
        .ap__hero-user { align-items: center; margin: 0; flex: 1 1 320px; }
        .ap__avatar { width: 76px; height: 76px; flex-basis: 76px; border-radius: 50%; border: 2px solid #b6dfca; background: #d7eee2; box-shadow: none; color: var(--ap-800); }
        .ap__avatar img { outline: 0; }
        .ap__hero-meta { padding: 0; }
        .ap__role-pill { border: 0; background: #e2f1e8; }
        .ap__hero-actions { align-items: flex-start; padding-top: 0; }
        .ap__tabs-wrap { margin: .5rem 0 1.15rem; overflow-x: auto; border-bottom: 1px solid #c8ddd0; }
        .ap__tabs { display: flex; width: max-content; min-width: 0; gap: clamp(1rem, 3vw, 2rem); padding: 0; border: 0; border-radius: 0; background: transparent; }
        .ap__tabs [role="tab"] { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; min-height: 46px; margin-bottom: -1px; padding: 0 .15rem; border: 0; border-bottom: 2px solid transparent; border-radius: 0; background: transparent; box-shadow: none; color: var(--ap-muted); font: inherit; font-size: .9rem; font-weight: 650; line-height: 1.3; white-space: nowrap; }
        .ap__tabs [role="tab"] svg { display: none; }
        .ap__tabs [role="tab"][aria-selected="true"] { border-bottom-color: var(--ap-600); color: var(--ap-900); }
        .ap__tabs [role="tab"]:hover { background: transparent; color: var(--ap-700); }
        .ap__panel-body { padding: 1rem 0 1.35rem; }
        .ap__section-head { padding: 0; margin: 0 0 1.2rem; border: 0; gap: 0; }
        .ap__section-icon { display: none; }
        .ap__section-head h2 { font-size: 1.15rem; }
        .ap__section-head p { font-size: .84rem; }
        .ap__choices { gap: .45rem 1rem; }
        .ap__choice { min-height: 30px; padding: 0; border: 0; border-radius: 0; background: transparent; }
        .ap__choice input[type="checkbox"], .ap__check input[type="checkbox"] { width: 16px; height: 16px; flex: 0 0 16px; }
        .ap__choice:has(input:checked), .ap__choice:hover { border: 0; background: transparent; }
        .ap__check { min-height: 0; padding: 0; border: 0; border-radius: 0; background: transparent; }
        .ap__note, .ap__status { padding: 0; border: 0; border-radius: 0; background: transparent; }
        .ap__footer-bar { padding: 1rem 0 0; border-top: 1px solid #c8ddd0; background: transparent; }
        .ap__alert { border-radius: 0; box-shadow: none; }
        /* Keep the staff profile form on one shared, readable alignment grid. */
        .ap__section#account-personal,
        .ap__section#account-guidance,
        .ap__footer-bar[data-profile-edit-only] {
            width: 100%;
            max-width: 1000px;
            margin-inline: auto;
        }
        .ap__section#account-personal .ap__grid,
        .ap__section#account-guidance .ap__grid { gap: 16px 18px; }
        .ap__section#account-guidance .ap__choices {
            width: min(100%, 640px);
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 18px;
        }
        .ap__section#account-guidance .ap__choice {
            width: 100%;
            min-height: 30px;
            padding: 4px 0;
            align-items: flex-start;
            line-height: 1.45;
        }
        .ap__section#account-guidance .ap__choice input[type="checkbox"] {
            width: 18px;
            height: 18px;
            flex: 0 0 18px;
            margin-top: 1px;
        }
        @media (max-width: 720px) {
            .ap { margin-top: 1rem; padding-inline: 1rem; }
            .ap__hero-body { align-items: center; flex-direction: row; flex-wrap: wrap; }
            .ap__hero-user { flex-basis: 100%; }
            .ap__hero-actions { width: 100%; }
            .ap__tabs-wrap { margin-top: .25rem; margin-bottom: .85rem; }
            .ap__tabs { gap: 1.25rem; min-width: max-content; }
            .ap__tabs [role="tab"] { min-height: 44px; font-size: .84rem; }
            .ap__section#account-personal .ap__grid,
            .ap__section#account-guidance .ap__grid { grid-template-columns: minmax(0, 1fr); }
            .ap__section#account-guidance .ap__choices { width: 100%; grid-template-columns: minmax(0, 1fr); }
            .ap__footer-bar[data-profile-edit-only] { flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: flex-end; }
            .ap__footer-bar[data-profile-edit-only] .ap__save-hint { margin-inline-end: auto; }
            .ap__footer-bar[data-profile-edit-only] .ap__btn { width: auto; }
        }
        @media (max-width: 420px) {
            .ap__avatar { width: 64px; height: 64px; flex-basis: 64px; border-radius: 50%; }
            .ap__hero-user { margin: 0; }
            .ap__hero-meta { padding: 0; }
            .ap__photo-btns { width: auto; }
            .ap__photo-btns .ap__btn { flex: 0 0 auto; }
        }
    </style>

    {{-- ── Page Title ───────────────────────────────────────────────── --}}
    <header class="ap__topbar">
        <div>
            <h1 id="ap-title">Profile settings</h1>
            <p>Manage your personal details, institutional profile, and account preferences.</p>
        </div>
    </header>

    {{-- ── Flash & Validation Alerts ────────────────────────────────── --}}
    @if(session('success'))
        <div class="ap__alert ap__alert--success" role="status">
            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414L8 15.414 3.293 10.707a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            <div>{{ session('success') }}</div>
        </div>
    @endif
    @if(session('warning'))
        <div class="ap__alert ap__alert--warning" role="status">
            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            <div>{{ session('warning') }}</div>
        </div>
    @endif
    @if($errors->any())
        <div class="ap__alert ap__alert--error" role="alert">
            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
            <div>
                <strong>Some profile changes need your attention.</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    {{-- ── Hero Identity Banner Card ────────────────────────────────── --}}
    <div class="ap__hero-card">
        <div class="ap__hero-cover" aria-hidden="true"></div>
        <div class="ap__hero-body">
            <div class="ap__hero-user">
                <div class="ap__avatar" id="accountProfileAvatar">
                    @if($user->profile_picture_url)
                        <img data-profile-photo-preview src="{{ $user->profile_picture_url }}" alt="Profile photo" width="84" height="84">
                    @else
                        <span data-profile-photo-initial>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    @endif
                </div>
                <div class="ap__hero-meta">
                    <div class="ap__hero-name-row">
                        <h2 class="ap__hero-name">{{ $user->name }}</h2>
                        <span class="ap__role-pill">{{ $roleLabel }}</span>
                    </div>
                    <p class="ap__hero-sub">{{ $user->email }}@if($verifiedInstitution) &bull; Mindoro State University @endif</p>
                </div>
            </div>

            <div class="ap__hero-actions" data-profile-edit-only>
                <div class="ap__photo-btns">
                    <input form="accountProfileForm" class="ap__photo-input" type="file" id="accountProfilePhoto" name="profile_picture"
                        accept="image/jpeg,image/png,image/webp" data-profile-photo-input
                        aria-describedby="accountProfilePhotoHelp accountProfilePhotoStatus">
                    <button class="ap__btn" type="button"
                        data-profile-photo-trigger="accountProfilePhoto"
                        aria-controls="accountProfilePhoto">
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4 5a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2V7a2 2 0 00-2-2h-1.586a1 1 0 01-.707-.293l-1.121-1.121A2 2 0 0011.172 3H8.828a2 2 0 00-1.414.586L6.293 4.707A1 1 0 015.586 5H4zm6 9a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"/></svg>
                        Change photo
                    </button>
                    @if($user->profile_picture)
                        <button form="accountProfileForm" class="ap__btn ap__btn--danger" type="submit" name="remove_profile_picture" value="1">Remove</button>
                    @endif
                </div>
                <p class="ap__photo-help" id="accountProfilePhotoHelp">JPEG, PNG, or WebP · Max 5 MB</p>
                <p class="ap__photo-status" id="accountProfilePhotoStatus" data-profile-photo-status role="status" aria-live="polite"></p>
            </div>
        </div>
    </div>

    {{-- ── Horizontal Segmented Tab Bar ─────────────────────────────── --}}
    <div class="ap__tabs-wrap">
        <div class="ap__tabs profile-settings-navigation" role="tablist" aria-label="Profile settings sections">
            <button class="ap__tab" type="button" role="tab" id="account-personal-tab" aria-controls="account-personal" aria-selected="{{ $activeProfilePanel === 'account-personal' ? 'true' : 'false' }}" tabindex="{{ $activeProfilePanel === 'account-personal' ? '0' : '-1' }}">Personal Information</button>
            @if(!$user->isStudent())
                <button class="ap__tab" type="button" role="tab" id="account-guidance-tab" aria-controls="account-guidance" aria-selected="{{ $activeProfilePanel === 'account-guidance' ? 'true' : 'false' }}" tabindex="{{ $activeProfilePanel === 'account-guidance' ? '0' : '-1' }}">Professional Profile</button>
                <button class="ap__tab" type="button" role="tab" id="account-email-tab" aria-controls="account-email" aria-selected="{{ $activeProfilePanel === 'account-email' ? 'true' : 'false' }}" tabindex="{{ $activeProfilePanel === 'account-email' ? '0' : '-1' }}">Notifications</button>
            @endif
            <button class="ap__tab" type="button" role="tab" id="account-security-tab" aria-controls="account-security" aria-selected="{{ $activeProfilePanel === 'account-security' ? 'true' : 'false' }}" tabindex="{{ $activeProfilePanel === 'account-security' ? '0' : '-1' }}">Security</button>
            <button class="ap__tab" type="button" role="tab" id="account-privacy-tab" aria-controls="account-privacy" aria-selected="{{ $activeProfilePanel === 'account-privacy' ? 'true' : 'false' }}" tabindex="{{ $activeProfilePanel === 'account-privacy' ? '0' : '-1' }}">Privacy</button>
        </div>
    </div>

    {{-- ── Active Panel Card ────────────────────────────────────────── --}}
    <div class="ap__panel profile-settings-main">
        <form id="accountProfileForm" action="{{ route('account.profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- ── Personal Information ───────────────────────────────── --}}
            <section class="ap__section ap__panel-body" id="account-personal" role="tabpanel" aria-labelledby="account-personal-tab" tabindex="0" data-settings-panel @if($activeProfilePanel !== 'account-personal') hidden @endif>
                <div class="ap__section-head">
                    <div class="ap__section-icon" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg>
                    </div>
                    <div>
                        <h2 id="ap-personal-title">Personal information</h2>
                        <p>Update your display name and bio shown across your MAGIREM account.</p>
                    </div>
                </div>

                <div class="ap__grid">
                    <div class="ap__field">
                        <label for="accountProfileName">Full name</label>
                        <input id="accountProfileName" class="ap__input" name="name"
                            value="{{ old('name', $user->name) }}" maxlength="255"
                            autocomplete="name" required
                            @if($errors->has('name')) aria-invalid="true" @endif>
                        @error('name')<span class="ap__field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="ap__field">
                        <label for="accountProfileEmail">
                            Institutional sign-in email
                            <span class="ap__lock-badge" title="Managed by institution">
                                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                                Protected
                            </span>
                        </label>
                        <input id="accountProfileEmail" class="ap__input"
                            value="{{ $user->email }}" readonly
                            aria-describedby="accountProfileProtectedNote">
                    </div>
                    <div class="ap__field ap__full">
                        <label for="accountProfileBio">About <span class="ap__label-hint">(optional)</span></label>
                        <textarea id="accountProfileBio" class="ap__input" name="bio" maxlength="500" placeholder="Write a short bio or introduction...">{{ old('bio', $user->bio) }}</textarea>
                    </div>
                    @if(!$user->isStudent() && filled($user->campus))
                        <div class="ap__field">
                            <label for="accountProfileCampus">
                                Assigned campus
                                <span class="ap__lock-badge">
                                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                                    Protected
                                </span>
                            </label>
                            <input id="accountProfileCampus" class="ap__input" value="{{ $user->campus }}" readonly>
                        </div>
                    @endif
                </div>
            </section>

            {{-- ── Professional Profile (staff only) ─────────────────── --}}
            @if(!$user->isStudent())
                <section class="ap__section ap__panel-body" id="account-guidance" role="tabpanel" aria-labelledby="account-guidance-tab" tabindex="0" data-settings-panel @if($activeProfilePanel !== 'account-guidance') hidden @endif>
                    <div class="ap__section-head">
                        <div class="ap__section-icon" aria-hidden="true">
                            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M6 6V5a3 3 0 013-3h2a3 3 0 013 3v1h2a2 2 0 012 2v3.57A22.952 22.952 0 0110 13a22.95 22.95 0 01-8-1.43V8a2 2 0 012-2h2zm2-1a1 1 0 011-1h2a1 1 0 011 1v1H8V5zm1 5a1 1 0 011-1h.01a1 1 0 110 2H10a1 1 0 01-1-1z" clip-rule="evenodd"/><path d="M2 13.692V16a2 2 0 002 2h12a2 2 0 002-2v-2.308A24.974 24.974 0 0110 15c-2.796 0-5.487-.46-8-1.308z"/></svg>
                        </div>
                        <div>
                            <h2 id="ap-guidance-title">Professional profile</h2>
                            <p>Use accurate, professional information. Qualifications entered here are staff-provided and not shown as verified credentials.</p>
                        </div>
                    </div>

                    <div class="ap__grid">
                        <div class="ap__field">
                            <label for="accountProfileSpecialization">Professional focus</label>
                            <input id="accountProfileSpecialization" class="ap__input"
                                name="specialization"
                                value="{{ old('specialization', $user->specialization) }}"
                                maxlength="160">
                        </div>
                        <div class="ap__field">
                            <label for="accountProfileExperience">Years of experience</label>
                            <input id="accountProfileExperience" class="ap__input" type="number"
                                name="years_of_experience"
                                value="{{ old('years_of_experience', $user->years_of_experience) }}"
                                min="0" max="60" inputmode="numeric">
                        </div>
                        @if($verifiedInstitution)
                            <div class="ap__field">
                                <label for="accountProfileInstitution">
                                    Verified institution
                                    <span class="ap__lock-badge">
                                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                                        Verified
                                    </span>
                                </label>
                                <input id="accountProfileInstitution" class="ap__input" value="Mindoro State University" readonly>
                            </div>
                        @endif
                        <div class="ap__field">
                            <label for="accountProfileDepartment">Department</label>
                            <input id="accountProfileDepartment" class="ap__input"
                                name="professional_profile[department]"
                                value="{{ old('professional_profile.department', $staffProfile['department'] ?? '') }}"
                                maxlength="160">
                        </div>
                        <div class="ap__field ap__full">
                            <label for="accountProfileEducation">Educational background</label>
                            <textarea id="accountProfileEducation" class="ap__input"
                                name="professional_profile[education]"
                                maxlength="2000">{{ old('professional_profile.education', $staffProfile['education'] ?? '') }}</textarea>
                        </div>
                        <div class="ap__field ap__full">
                            <label for="accountProfileQualifications">
                                Qualifications or training
                                <span class="ap__label-hint">(staff-provided, not verified)</span>
                            </label>
                            <textarea id="accountProfileQualifications" class="ap__input"
                                name="professional_profile[qualification_claims]"
                                maxlength="1500"
                                aria-describedby="accountProfileQualificationHelp">{{ old('professional_profile.qualification_claims', $staffProfile['qualification_claims'] ?? '') }}</textarea>
                            <span class="ap__field-hint" id="accountProfileQualificationHelp">This text is not an institutional credential verification. MAGIREM will label it accordingly.</span>
                        </div>
                        <div class="ap__field ap__full">
                            <label for="accountProfileContact">Institutional professional contact email</label>
                            <input id="accountProfileContact" class="ap__input"
                                name="professional_profile[professional_contact_email]"
                                type="email"
                                value="{{ old('professional_profile.professional_contact_email', $staffProfile['professional_contact_email'] ?? '') }}"
                                maxlength="255" autocomplete="email" placeholder="name@minsu.edu.ph">
                        </div>
                        <div class="ap__field ap__full">
                            <label for="accountProfileSupportAreas">
                                Areas of support
                                <span class="ap__label-hint">(one per line, up to eight)</span>
                            </label>
                            <textarea id="accountProfileSupportAreas" class="ap__input"
                                name="professional_profile[areas_of_support]"
                                maxlength="640">{{ old('professional_profile.areas_of_support', implode("\n", (array) ($staffProfile['areas_of_support'] ?? []))) }}</textarea>
                        </div>
                        <div class="ap__field ap__full">
                            <label for="accountProfileAvailability">Consultation hours &amp; availability</label>
                            <input id="accountProfileAvailability" class="ap__input"
                                name="availability_schedule"
                                value="{{ old('availability_schedule', $user->availability_schedule) }}"
                                maxlength="255" autocomplete="off"
                                aria-describedby="accountProfileAvailabilityHelp">
                            <span class="ap__field-hint" id="accountProfileAvailabilityHelp">Profile information only — appointment scheduling still follows the existing MAGIREM workflow.</span>
                        </div>
                        <div class="ap__field ap__full">
                            <fieldset class="ap__fieldset">
                                <legend class="ap__legend">Service types</legend>
                                @php($serviceTypes = ['academic_guidance' => 'Academic guidance', 'student_wellbeing' => 'Student wellbeing support', 'referral_support' => 'Referral support', 'appointment_consultation' => 'Scheduled consultation'])
                                <div class="ap__choices">
                                    @foreach($serviceTypes as $key => $label)
                                        <label class="ap__choice">
                                            <input type="checkbox" name="professional_profile[service_types][]" value="{{ $key }}"
                                                @checked(in_array($key, (array) old('professional_profile.service_types', $staffProfile['service_types'] ?? []), true))>
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        </div>
                        <div class="ap__field ap__full">
                            <fieldset class="ap__fieldset">
                                <legend class="ap__legend">Consultation methods</legend>
                                @php($consultationMethods = ['in_person' => 'In person', 'secure_chat' => 'MAGIREM secure chat', 'scheduled_video' => 'Scheduled video call'])
                                <div class="ap__choices">
                                    @foreach($consultationMethods as $key => $label)
                                        <label class="ap__choice">
                                            <input type="checkbox" name="professional_profile[consultation_methods][]" value="{{ $key }}"
                                                @checked(in_array($key, (array) old('professional_profile.consultation_methods', $staffProfile['consultation_methods'] ?? []), true))>
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        </div>
                        <div class="ap__field ap__full">
                            <label for="accountProfileLimitations">Scope and limitations</label>
                            <textarea id="accountProfileLimitations" class="ap__input"
                                name="professional_profile[scope_limitations]"
                                maxlength="1200">{{ old('professional_profile.scope_limitations', $staffProfile['scope_limitations'] ?? '') }}</textarea>
                        </div>
                    </div>
                </section>
            @endif

            {{-- Footer Action Bar for Personal & Professional --}}
            <div class="ap__footer-bar" data-profile-edit-only>
                <p class="ap__save-hint">Saves your personal and professional profile together.</p>
                <button class="ap__btn ap__btn--primary" type="submit">
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414L8 15.414 3.293 10.707a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                    Save profile changes
                </button>
            </div>
        </form>

        {{-- ── Email Notifications (staff only) ───────────────────────── --}}
        @if(!$user->isStudent())
            <section class="ap__section ap__panel-body" id="account-email" role="tabpanel" aria-labelledby="account-email-tab" tabindex="0" data-settings-panel @if($activeProfilePanel !== 'account-email') hidden @endif>
                <div class="ap__section-head">
                    <div class="ap__section-icon" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/><path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/></svg>
                    </div>
                    <div>
                        <h2 id="ap-email-title">Private email notifications</h2>
                        <p>This personal Gmail is separate from your institutional sign-in and is never shown on your public guidance profile. Delivery starts only after you verify ownership.</p>
                    </div>
                </div>

                <div class="ap__status" role="status">
                    <span class="ap__status-dot" style="{{ $user->notification_email_verified_at ? 'background:var(--ap-500)' : 'background:#d4a017' }}"></span>
                    @if($user->notification_email_verified_at)
                        Gmail verified{{ $user->notification_email_enabled ? ' · notifications enabled' : ' · notifications paused' }}.
                    @elseif($user->notification_email)
                        Gmail saved — ownership not yet verified — no notifications sent.
                    @else
                        No personal Gmail configured for notifications.
                    @endif
                </div>

                <form action="{{ route('account.profile.notification-email.update') }}" method="POST" style="margin-top:1.25rem">
                    @csrf
                    @method('PUT')
                    <div class="ap__grid">
                        <div class="ap__field">
                            <label for="accountNotificationEmail">Personal Gmail</label>
                            <input id="accountNotificationEmail" class="ap__input"
                                name="notification_email" type="email"
                                value="{{ old('notification_email', $user->notification_email) }}"
                                maxlength="255" autocomplete="email" inputmode="email"
                                placeholder="you@gmail.com" required>
                        </div>
                        <div class="ap__field">
                            <label for="accountNotificationPassword">Current password</label>
                            <input id="accountNotificationPassword" class="ap__input"
                                name="current_password" type="password"
                                autocomplete="current-password" required>
                        </div>
                        <input type="hidden" name="notification_email_enabled" value="0">
                        <label class="ap__check ap__full">
                            <input type="checkbox" name="notification_email_enabled" value="1"
                                @checked(old('notification_email_enabled', $user->notification_email_enabled))>
                            <span>Send eligible account and appointment activity emails to this verified address.</span>
                        </label>
                        <div class="ap__full" style="display:flex;justify-content:flex-end">
                            <button class="ap__btn ap__btn--primary" type="submit">Save private email settings</button>
                        </div>
                    </div>
                </form>

                @if($user->notification_email && !$user->notification_email_verified_at)
                    <div style="margin-top:1.25rem;padding-top:1.25rem;border-top:1px solid var(--ap-line)">
                        <form action="{{ route('account.email.resend') }}" method="POST" style="display:inline">
                            @csrf
                            <button class="ap__btn" type="submit">Resend verification code</button>
                        </form>
                        <form action="{{ route('account.email.confirm') }}" method="POST">
                            @csrf
                            <div class="ap__verify-row">
                                <div class="ap__field">
                                    <label for="accountNotificationCode">6-digit Gmail verification code</label>
                                    <input id="accountNotificationCode" class="ap__input"
                                        name="code" inputmode="numeric"
                                        autocomplete="one-time-code"
                                        pattern="[0-9]{6}" maxlength="6" required>
                                </div>
                                <button class="ap__btn ap__btn--primary" type="submit" style="flex-shrink:0">Verify Gmail</button>
                            </div>
                        </form>
                    </div>
                @endif
            </section>
        @endif

        {{-- ── Security ─────────────────────────────────────────────── --}}
        <section class="ap__section ap__panel-body" id="account-security" role="tabpanel" aria-labelledby="account-security-tab" tabindex="0" data-settings-panel @if($activeProfilePanel !== 'account-security') hidden @endif>
            <div class="ap__section-head">
                <div class="ap__section-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                </div>
                <div>
                    <h2 id="ap-security-title">Security</h2>
                    <p>Manage your sign-in credentials and account access.</p>
                </div>
            </div>
            <div class="ap__note">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                <span>To reset your password, sign out and choose <strong>“Forgot password”</strong> on the sign-in page.</span>
            </div>
        </section>

        {{-- ── Privacy ──────────────────────────────────────────────── --}}
        <section class="ap__section ap__panel-body" id="account-privacy" role="tabpanel" aria-labelledby="account-privacy-tab" tabindex="0" data-settings-panel @if($activeProfilePanel !== 'account-privacy') hidden @endif>
            <div class="ap__section-head">
                <div class="ap__section-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                </div>
                <div>
                    <h2 id="ap-privacy-title">Profile privacy</h2>
                    <p>Your professional profile helps students find guidance support. Your personal notification Gmail remains private and separate from your institutional sign-in.</p>
                </div>
            </div>
            <div class="ap__note" id="accountProfileProtectedNote">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>Your role, verified institutional details, verification status, and access permissions are managed separately and cannot be changed here.</span>
            </div>
        </section>
    </div>
</section>
@endsection
