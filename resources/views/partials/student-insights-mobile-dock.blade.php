<style>
    .student-insights-mobile-dock,
    .student-insights-explore-sheet { display: none; }

    @media (max-width: 990px) {
        .student-insights-mobile-dock {
            position: fixed;
            z-index: 1050;
            right: auto;
            bottom: calc(10px + env(safe-area-inset-bottom));
            left: 50%;
            display: flex;
            width: calc(100% - 16px);
            max-width: 440px;
            align-items: center;
            justify-content: space-around;
            padding: 4px 6px;
            transform: translateX(-50%);
            border: 1px solid rgba(255,255,255,.18);
            border-radius: 9999px;
            background: rgba(16,63,50,.94);
            box-shadow: 0 16px 42px rgba(16,63,50,.36),0 4px 14px rgba(0,0,0,.16),inset 0 1px 0 rgba(255,255,255,.25);
            backdrop-filter: blur(24px) saturate(180%);
            -webkit-backdrop-filter: blur(24px) saturate(180%);
        }

        .student-insights-mobile-dock .dock-item {
            display: flex;
            min-width: 44px;
            min-height: 44px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            padding: 3px 4px;
            border: 0;
            border-radius: 16px;
            background: transparent;
            color: rgba(255,255,255,.72);
            cursor: pointer;
            text-decoration: none;
            -webkit-tap-highlight-color: transparent;
        }

        .student-insights-mobile-dock .dock-icon {
            display: grid;
            width: 26px;
            height: 26px;
            place-items: center;
            border-radius: 10px;
        }

        .student-insights-mobile-dock .dock-icon svg { width: 19px; height: 19px; }
        .student-insights-mobile-dock .dock-text { font-size: 9px; font-weight: 750; line-height: 1; }
        .student-insights-mobile-dock .dock-item.is-active { color: #f4c84e; background: rgba(255,255,255,.12); }
        .student-insights-mobile-dock .dock-item.is-active .dock-text { color: #fff; }
        .student-insights-mobile-dock .dock-item:focus-visible { outline: 2px solid #f4c84e; outline-offset: 2px; }

        body.app-layout:has(.student-insights-mobile-dock) .app-main,
        body.app-layout:has(.student-insights-mobile-dock) .content-wrapper {
            padding-bottom: calc(78px + env(safe-area-inset-bottom)) !important;
        }

        .student-insights-explore-sheet {
            position: fixed;
            z-index: 1060;
            inset: 0;
            display: none;
            align-items: flex-end;
            justify-content: center;
        }

        .student-insights-explore-sheet.is-open { display: flex; }
        .student-insights-explore-backdrop { position: absolute; inset: 0; background: rgba(16,63,50,.45); backdrop-filter: blur(6px); }
        .student-insights-explore-panel { position: relative; z-index: 1; width: min(100%,480px); padding: 16px 20px calc(28px + env(safe-area-inset-bottom)); border-radius: 28px 28px 0 0; background: #fff; box-shadow: 0 -12px 40px rgba(16,63,50,.24); }
        .student-insights-explore-handle { width: 44px; height: 5px; margin: 0 auto 14px; border-radius: 99px; background: #d4e0d9; }
        .student-insights-explore-heading { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid rgba(16,63,50,.08); }
        .student-insights-explore-heading h2 { margin: 0; color: #103f32; font-size: 16px; }
        .student-insights-explore-close { width: 34px; height: 34px; border: 0; border-radius: 50%; background: #e6f1eb; color: #103f32; font-size: 20px; cursor: pointer; }
        .student-insights-explore-links { display: grid; gap: 9px; }
        .student-insights-explore-links a { display: flex; min-height: 56px; align-items: center; gap: 13px; padding: 9px 12px; border: 1px solid rgba(16,63,50,.08); border-radius: 14px; background: #f8faf7; color: #103f32; text-decoration: none; }
        .student-insights-explore-links a:focus-visible { outline: 3px solid rgba(214,169,60,.55); outline-offset: 2px; }
        .student-insights-explore-icon { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 11px; background: #103f32; color: #f4c84e; }
        .student-insights-explore-icon svg { width: 21px; height: 21px; }
        .student-insights-explore-links strong { font-size: 13px; }
    }

    @media (prefers-reduced-motion: reduce) {
        .student-insights-mobile-dock *,
        .student-insights-explore-sheet * { animation: none !important; transition: none !important; }
    }
</style>

<nav class="student-mobile-dock student-insights-mobile-dock" aria-label="Mobile navigation">
    <a href="{{ route('home') }}" class="dock-item" aria-label="Home">
        <span class="dock-icon" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg></span>
        <span class="dock-text">Home</span>
    </a>
    <a href="{{ route('student.ai-chat') }}" class="dock-item dock-item--ai" aria-label="MAGI AI">
        <span class="dock-icon" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z"/></svg></span>
        <span class="dock-text">MAGI</span>
    </a>
    <a href="{{ route('student.appointments') }}" class="dock-item" aria-label="Appointments">
        <span class="dock-icon" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span>
        <span class="dock-text">Appts</span>
    </a>
    <a href="{{ route('student.community') }}" class="dock-item" aria-label="Community Circle">
        <span class="dock-icon" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg></span>
        <span class="dock-text">Circle</span>
    </a>
    <button type="button" class="dock-item is-active" id="studentInsightsExploreTrigger" aria-label="Open Explore" aria-controls="studentInsightsExploreSheet" aria-expanded="false">
        <span class="dock-icon" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke-width="2"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m16.24 7.76-2.12 6.36-6.36 2.12 2.12-6.36z"/></svg></span>
        <span class="dock-text">Explore</span>
    </button>
</nav>

<div class="student-insights-explore-sheet" id="studentInsightsExploreSheet" aria-hidden="true">
    <div class="student-insights-explore-backdrop" data-insights-sheet-close></div>
    <section class="student-insights-explore-panel" role="dialog" aria-modal="true" aria-labelledby="studentInsightsExploreTitle">
        <div class="student-insights-explore-handle" aria-hidden="true"></div>
        <div class="student-insights-explore-heading">
            <h2 id="studentInsightsExploreTitle">Explore MAGIREM</h2>
            <button type="button" class="student-insights-explore-close" data-insights-sheet-close aria-label="Close Explore">&times;</button>
        </div>
        <nav class="student-insights-explore-links" aria-label="Explore student wellness">
            <a href="{{ route('student.journal') }}"><span class="student-insights-explore-icon" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg></span><strong>Notes</strong></a>
            <a href="{{ route('student.insights') }}" aria-current="page"><span class="student-insights-explore-icon" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg></span><strong>Insights</strong></a>
            <a href="{{ route('student.coping-toolkit') }}"><span class="student-insights-explore-icon" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg></span><strong>Coping Toolkit</strong></a>
            <a href="{{ route('student.resources') }}"><span class="student-insights-explore-icon" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg></span><strong>Wellness Resources</strong></a>
        </nav>
    </section>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const trigger = document.getElementById('studentInsightsExploreTrigger');
        const sheet = document.getElementById('studentInsightsExploreSheet');
        if (!trigger || !sheet) return;

        const close = function () {
            sheet.classList.remove('is-open');
            sheet.setAttribute('aria-hidden', 'true');
            trigger.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
            trigger.focus();
        };

        trigger.addEventListener('click', function () {
            sheet.classList.add('is-open');
            sheet.setAttribute('aria-hidden', 'false');
            trigger.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
            sheet.querySelector('.student-insights-explore-close').focus();
        });
        sheet.querySelectorAll('[data-insights-sheet-close]').forEach(function (element) {
            element.addEventListener('click', close);
        });
        window.matchMedia('(max-width: 990px)').addEventListener('change', function (event) {
            if (!event.matches && sheet.classList.contains('is-open')) close();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && sheet.classList.contains('is-open')) close();
        });
    });
</script>
