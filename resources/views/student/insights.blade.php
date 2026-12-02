@extends('layouts.app')

@section('title', 'MAGI Insights · ' . config('branding.name'))

@section('content')
<style id="magi-insights-v4-styles">
    .insights-clean-shell-v3 {
        --mi-forest: #103f32; --mi-emerald: #236b55; --mi-mint: #e9f4ed;
        --mi-gold: #d6a93c; --mi-ink: #203b31; --mi-muted: #6b8177;
        --mi-line: rgba(16, 63, 50, .12); --mi-shadow: 0 18px 44px rgba(16, 63, 50, .08);
        width: min(100%, 1220px); margin: 0 auto; padding: 30px 30px 76px; color: var(--mi-ink); box-sizing: border-box;
    }
    .insights-clean-shell-v3 *, .insights-clean-shell-v3 *::before, .insights-clean-shell-v3 *::after { box-sizing: border-box; }
    .insights-clean-shell-v3 button, .insights-clean-shell-v3 input, .insights-clean-shell-v3 select { font: inherit; }
    .mi-pagebar-v3 { display:flex; align-items:end; justify-content:space-between; gap:24px; margin-bottom:22px; }
    .mi-pagebar-copy-v3 { max-width:760px; min-width:0; }
    .mi-pagebar-eyebrow-v3 { display:inline-flex; align-items:center; gap:8px; margin-bottom:10px; color:var(--mi-emerald); font-size:11px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; }
    .mi-pagebar-eyebrow-v3::before { content:""; width:22px; height:2px; border-radius:999px; background:var(--mi-gold); }
    .mi-pagebar-v3 h1 { margin:0; color:var(--mi-forest); font-size:clamp(2rem,4vw,3.1rem); line-height:1.02; letter-spacing:-.045em; }
    .mi-pagebar-v3 p { margin:10px 0 0; color:var(--mi-muted); font-size:1rem; line-height:1.65; max-width:680px; }
    .mi-tabs { position:sticky; top:14px; z-index:20; display:flex; gap:6px; width:max-content; max-width:100%; margin:0 0 22px; padding:6px; overflow-x:auto; background:rgba(255,255,255,.9); border:1px solid var(--mi-line); border-radius:16px; box-shadow:0 8px 22px rgba(16,63,50,.06); backdrop-filter:blur(12px); }
    .mi-tab { display:inline-flex; align-items:center; gap:8px; min-height:42px; padding:0 15px; border:0; border-radius:11px; background:transparent; color:var(--mi-muted); font-size:.88rem; font-weight:750; white-space:nowrap; cursor:pointer; transition:background .2s ease,color .2s ease,transform .2s ease; }
    .mi-tab:hover { color:var(--mi-forest); background:var(--mi-mint); }
    .mi-tab.active { color:#fff; background:var(--mi-forest); box-shadow:0 7px 18px rgba(16,63,50,.16); }
    .mi-tab:focus-visible,.mi-action:focus-visible,.mi-periods button:focus-visible,.mi-history-search:focus-visible,.mi-sort:focus-visible { outline:3px solid rgba(214,169,60,.45); outline-offset:2px; }
    .mi-tab svg { width:17px; height:17px; flex:0 0 auto; }
    .insight-section { display:none; animation:mi-fade-in .28s ease both; }
    .insight-section.active { display:block; }
    @keyframes mi-fade-in { from { opacity:0; transform:translateY(5px); } to { opacity:1; transform:translateY(0); } }
    .mi-hero { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:center; gap:24px; padding:clamp(22px,4vw,36px); margin-bottom:18px; overflow:hidden; border:1px solid #d9e9dd; border-radius:24px; background:radial-gradient(circle at 92% 12%,rgba(214,169,60,.15),transparent 180px),linear-gradient(135deg,#f5fbf6,#eef7f0 58%,#fffdf7); box-shadow:var(--mi-shadow); }
    .mi-hero-copy { max-width:720px; }
    .mi-eyebrow,.mi-card-kicker { display:block; margin-bottom:8px; color:var(--mi-emerald); font-size:.72rem; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
    .mi-hero h2 { margin:0; color:var(--mi-forest); font-size:clamp(1.55rem,3vw,2.25rem); letter-spacing:-.035em; line-height:1.12; }
    .mi-hero p { margin:11px 0 0; color:var(--mi-muted); line-height:1.7; max-width:640px; }
    .mi-hero-visual { display:grid; place-items:center; width:104px; height:104px; border-radius:30px; background:rgba(255,255,255,.86); border:1px solid #d9e9dd; box-shadow:0 14px 28px rgba(16,63,50,.1); }
    .mi-hero-visual img { width:78px; height:78px; object-fit:contain; }
    .mi-action { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:44px; padding:0 16px; border:1px solid transparent; border-radius:11px; color:#fff; background:var(--mi-forest); font-size:.86rem; font-weight:800; text-decoration:none; cursor:pointer; transition:transform .2s ease,background .2s ease,box-shadow .2s ease; }
    .mi-action:hover { transform:translateY(-2px); background:var(--mi-emerald); box-shadow:0 10px 22px rgba(16,63,50,.16); }
    .mi-action--secondary { color:var(--mi-forest); background:#fff; border-color:#cfe1d6; }
    .mi-action--secondary:hover { background:var(--mi-mint); }
    .mi-hero-actions,.mi-recommendation-actions { display:flex; flex-wrap:wrap; gap:9px; margin-top:18px; }
    .mi-metrics { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:18px; }
    .mi-metric { min-width:0; padding:18px; border:1px solid var(--mi-line); border-radius:18px; background:#fff; box-shadow:0 9px 24px rgba(16,63,50,.045); }
    .mi-metric-label { display:block; color:var(--mi-muted); font-size:.76rem; font-weight:750; }
    .mi-metric-value { display:block; margin-top:8px; color:var(--mi-forest); font-size:1.75rem; font-weight:850; letter-spacing:-.04em; line-height:1; overflow-wrap:anywhere; }
    .mi-metric-note { display:block; margin-top:7px; color:var(--mi-muted); font-size:.77rem; line-height:1.45; }
    .mi-main-grid { display:grid; grid-template-columns:minmax(0,1.4fr) minmax(280px,.8fr); gap:16px; }
    .mi-overview-grid { display:grid; grid-template-columns:minmax(0,1.2fr) minmax(280px,.8fr); gap:16px; }
    .mi-overview-card { min-width:0; padding:clamp(18px,3vw,25px); border:1px solid var(--mi-line); border-radius:20px; background:#fff; box-shadow:var(--mi-shadow); }
    .mi-overview-card h3 { margin:0; color:var(--mi-forest); font-size:1.1rem; letter-spacing:-.02em; }
    .mi-overview-card p { color:var(--mi-muted); line-height:1.6; }
    .mi-overview-greeting { display:flex; align-items:flex-end; justify-content:space-between; gap:18px; margin-bottom:16px; }
    .mi-overview-greeting h2 { margin:0; color:var(--mi-forest); font-size:clamp(1.55rem,3vw,2.25rem); letter-spacing:-.035em; line-height:1.1; }
    .mi-overview-greeting p { margin:8px 0 0; }
    .mi-overview-snapshot { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; margin-top:16px; }
    .mi-overview-snapshot article { min-width:0; padding:14px; border:1px solid #e0ede3; border-radius:14px; background:#f7fbf8; }
    .mi-overview-snapshot span { display:block; color:var(--mi-muted); font-size:.76rem; font-weight:750; }
    .mi-overview-snapshot strong { display:block; margin-top:7px; color:var(--mi-forest); font-size:1.35rem; overflow-wrap:anywhere; }
    .mi-overview-snapshot small { display:block; margin-top:5px; color:var(--mi-muted); line-height:1.4; }
    .mi-overview-actions { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px; margin-top:16px; }
    .mi-overview-actions a { display:flex; align-items:center; justify-content:center; min-height:42px; padding:0 10px; border:1px solid #cfe1d6; border-radius:10px; color:var(--mi-emerald); background:#fff; font-size:.8rem; font-weight:800; text-align:center; text-decoration:none; }
    .mi-overview-actions a:hover { color:var(--mi-forest); background:var(--mi-mint); }
    .mi-overview-list { display:grid; gap:9px; margin-top:14px; }
    .mi-overview-list-item { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:11px 12px; border-radius:12px; background:#f7fbf8; }
    .mi-overview-list-item strong { color:var(--mi-ink); font-size:.84rem; overflow-wrap:anywhere; }
    .mi-overview-list-item span { flex:0 0 auto; color:var(--mi-muted); font-size:.74rem; }
    .mi-card,.mi-modern-card { min-width:0; padding:clamp(18px,3vw,25px); border:1px solid var(--mi-line); border-radius:20px; background:#fff; box-shadow:var(--mi-shadow); }
    .mi-card-head { display:flex; align-items:start; justify-content:space-between; gap:12px; margin-bottom:16px; }
    .mi-card h3 { margin:0; color:var(--mi-forest); font-size:1.1rem; letter-spacing:-.02em; }
    .mi-card p { color:var(--mi-muted); line-height:1.6; }
    .mi-chip { display:inline-flex; align-items:center; min-height:29px; padding:0 10px; border-radius:99px; background:var(--mi-mint); color:var(--mi-emerald); font-size:.76rem; font-weight:800; white-space:nowrap; }
    .mi-emotion-list { display:grid; gap:12px; }
    .mi-emotion-label { display:flex; align-items:center; justify-content:space-between; gap:12px; color:var(--mi-ink); font-size:.82rem; font-weight:700; }
    .mi-emotion-label b { color:var(--mi-emerald); font-size:.75rem; }
    .mi-emotion-track { height:8px; margin-top:7px; overflow:hidden; border-radius:99px; background:#edf3ee; }
    .mi-emotion-fill { display:block; height:100%; min-width:4px; border-radius:inherit; background:linear-gradient(90deg,#75ad8f,#236b55); }
    .mi-empty { display:grid; gap:6px; place-items:start; padding:22px; border:1px dashed #cfe1d6; border-radius:15px; background:#f8fcf9; }
    .mi-empty strong { color:var(--mi-forest); }
    .mi-empty span { color:var(--mi-muted); font-size:.9rem; }
    .mi-empty a,.mi-modern-link { color:#12664b; font-weight:800; text-decoration:none; }
    .mi-empty a:hover,.mi-modern-link:hover { text-decoration:underline; }
    .mi-appointment { padding:15px; border-radius:14px; background:#f6fbf7; border:1px solid #dcebe0; }
    .mi-appointment small { display:block; color:var(--mi-emerald); font-size:.74rem; font-weight:800; text-transform:uppercase; letter-spacing:.08em; }
    .mi-appointment strong { display:block; margin-top:8px; color:var(--mi-forest); }
    .mi-appointment p { margin:6px 0 0; font-size:.88rem; }
    .mi-appointment-actions { display:flex; flex-wrap:wrap; gap:12px; margin-top:17px; }
    .mi-appointment-actions a { color:#12664b; font-size:.82rem; font-weight:800; text-decoration:none; }
    .mi-appointment-actions a.primary { padding:9px 12px; color:#fff; border-radius:9px; background:var(--mi-forest); }
    .mi-section-head { display:flex; align-items:end; justify-content:space-between; gap:18px; margin-bottom:16px; }
    .mi-section-head h2 { margin:0; color:var(--mi-forest); font-size:clamp(1.5rem,3vw,2rem); letter-spacing:-.035em; }
    .mi-section-head p { margin:7px 0 0; color:var(--mi-muted); line-height:1.6; }
    .mi-periods { display:flex; flex-wrap:wrap; gap:7px; margin:16px 0 20px; }
    .mi-periods button { padding:8px 11px; border:1px solid #cfe1d6; border-radius:9px; color:var(--mi-emerald); background:#fff; font-size:.78rem; font-weight:750; cursor:pointer; }
    .mi-periods button[aria-pressed="true"] { color:#fff; border-color:var(--mi-forest); background:var(--mi-forest); }
    .mi-chart-wrap { min-width:0; overflow-x:auto; padding:6px 0 2px; }
    .mi-chart { display:flex; align-items:end; gap:clamp(8px,2vw,18px); min-height:190px; min-width:520px; padding:16px 6px 2px; border-bottom:1px solid #dce9e1; }
    .mi-bar-group { display:flex; flex:1 0 48px; min-width:48px; height:170px; flex-direction:column; align-items:center; justify-content:end; color:var(--mi-muted); font-size:.7rem; }
    .mi-bar-group strong { color:var(--mi-forest); font-size:.74rem; }
    .mi-bar { width:min(36px,70%); min-height:3px; margin-top:5px; border-radius:8px 8px 3px 3px; background:linear-gradient(180deg,#82bea0,#236b55); transition:height .3s ease; }
    .mi-bar-group span { margin-top:7px; white-space:nowrap; }
    .mi-dist { display:flex; flex-wrap:wrap; gap:7px; margin-top:17px; }
    .mi-dist .mi-chip { background:#f1f8f2; }
    .mi-note { margin:12px 0 0; font-size:.82rem; }
    .chart-empty-state { margin:13px 0 0; color:var(--mi-muted); font-size:.9rem; }
    .mi-pattern { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-top:16px; }
    .mi-pattern article { padding:15px; border-radius:14px; background:#f7fbf8; border:1px solid #e0ede3; }
    .mi-pattern strong { display:block; color:var(--mi-forest); font-size:1.05rem; }
    .mi-pattern span { display:block; margin-top:5px; color:var(--mi-muted); font-size:.78rem; line-height:1.45; }
    .mi-history-toolbar { display:grid; grid-template-columns:minmax(0,1fr) auto auto; gap:9px; margin-bottom:17px; }
    .mi-history-search,.mi-sort { width:100%; min-height:42px; padding:0 12px; border:1px solid #cfe1d6; border-radius:10px; color:var(--mi-ink); background:#fff; }
    .mi-history-search::placeholder { color:#8aa096; }
    .mi-history { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .mi-history-card { display:flex; min-width:0; flex-direction:column; padding:17px; border:1px solid #dce9e1; border-radius:15px; background:#fff; transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease; }
    .mi-history-card:hover { transform:translateY(-2px); border-color:#aacdb7; box-shadow:0 11px 24px rgba(16,63,50,.07); }
    .mi-history-card[hidden] { display:none; }
    .mi-history-card h3 { margin:0; color:var(--mi-forest); font-size:1rem; overflow-wrap:anywhere; }
    .mi-history-card time { display:block; margin-top:7px; color:var(--mi-muted); font-size:.76rem; }
    .mi-history-card p { display:-webkit-box; margin:12px 0 16px; overflow:hidden; color:var(--mi-muted); font-size:.86rem; line-height:1.55; -webkit-box-orient:vertical; -webkit-line-clamp:3; }
    .mi-history-card .mi-modern-link { margin-top:auto; font-size:.82rem; }
    .mi-history-empty { padding:32px; border:1px dashed #cfe1d6; border-radius:15px; text-align:center; background:#f8fcf9; }
    .mi-history-empty strong { display:block; color:var(--mi-forest); }
    .mi-history-empty p { margin:7px 0 15px; color:var(--mi-muted); }
    .mi-magi-panel { display:grid; grid-template-columns:minmax(0,.85fr) minmax(0,1.15fr); gap:16px; margin-bottom:16px; }
    .mi-magi-intro { display:flex; min-height:240px; flex-direction:column; justify-content:space-between; padding:24px; border-radius:20px; color:#fff; background:radial-gradient(circle at 85% 10%,rgba(244,200,78,.2),transparent 150px),linear-gradient(145deg,#103f32,#236b55); box-shadow:var(--mi-shadow); }
    .mi-magi-intro h2 { margin:0; color:#fff; font-size:1.65rem; letter-spacing:-.03em; }
    .mi-magi-intro p { margin:9px 0 0; color:rgba(255,255,255,.78); line-height:1.6; }
    .mi-magi-intro img { width:66px; height:66px; margin-bottom:18px; object-fit:contain; filter:drop-shadow(0 9px 15px rgba(0,0,0,.16)); }
    .mi-magi-intro .mi-action { color:var(--mi-forest); background:#fff; }
    .mi-magi-intro .mi-action:hover { background:#f4fbf5; }
    .mi-recommendation-card { min-width:0; padding:22px; border:1px solid #dce9e1; border-radius:20px; background:#fff; box-shadow:var(--mi-shadow); }
    .mi-recommendation-card h3 { margin:0; color:var(--mi-forest); font-size:1.08rem; }
    .mi-recommendation-card > p { margin:7px 0 16px; color:var(--mi-muted); font-size:.88rem; line-height:1.55; }
    .mi-recommendation-card .magi-recommendations { color:var(--mi-ink); }
    .mi-recommendation-card .magi-recommendations__item { border-color:#dce9e1; background:#fbfefb; }
    .mi-recommendation-card .magi-recommendations__item h3 { font-size:.98rem; }
    .mi-recommendation-card .magi-recommendations__refresh { color:#fff; border-color:var(--mi-forest); background:var(--mi-forest); font-weight:800; }
    .mi-recommendation-card .magi-recommendations__refresh:hover { background:var(--mi-emerald); }
    .sr-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
    @media (max-width:980px) { .insights-clean-shell-v3 { padding:24px 20px 58px; } .mi-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); } .mi-main-grid,.mi-overview-grid,.mi-magi-panel { grid-template-columns:1fr; } }
    @media (max-width:640px) { .insights-clean-shell-v3 { min-width:0; max-width:100%; padding:16px 10px 48px; overflow-x:clip; } .mi-pagebar-v3 { margin-bottom:14px; } .mi-pagebar-v3 h1 { font-size:1.75rem; } .mi-pagebar-v3 p { margin-top:7px; font-size:.82rem; line-height:1.5; } .mi-pagebar-eyebrow-v3 { margin-bottom:7px; font-size:.65rem; } .mi-tabs { top:8px; width:100%; justify-content:flex-start; gap:4px; margin-bottom:16px; padding:4px; border-radius:12px; overscroll-behavior-x:contain; scrollbar-width:none; scroll-padding-inline:4px; } .mi-tabs::-webkit-scrollbar { display:none; } .mi-tab { flex:0 0 auto; min-height:39px; justify-content:center; padding:0 9px; font-size:.72rem; } .mi-tab svg { display:none; } .mi-hero { grid-template-columns:1fr; gap:13px; padding:16px; border-radius:17px; } .mi-hero h2 { font-size:1.35rem; } .mi-hero p { margin-top:8px; font-size:.83rem; line-height:1.5; } .mi-hero-visual { width:64px; height:64px; border-radius:18px; } .mi-hero-visual img { width:48px; height:48px; } .mi-hero-actions,.mi-recommendation-actions { gap:7px; margin-top:13px; } .mi-action { min-height:40px; padding:0 11px; font-size:.78rem; } .mi-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); gap:7px; } .mi-metric { padding:11px; border-radius:13px; } .mi-metric-label,.mi-metric-note { font-size:.69rem; } .mi-metric-value { font-size:1.25rem; } .mi-card,.mi-overview-card,.mi-modern-card,.mi-recommendation-card { min-width:0; padding:13px; border-radius:14px; } .mi-overview-card h3,.mi-recommendation-card h3 { font-size:.98rem; } .mi-overview-card p,.mi-recommendation-card > p { font-size:.82rem; } .mi-section-head,.mi-overview-greeting { display:block; } .mi-pattern { grid-template-columns:1fr; } .mi-history-toolbar { grid-template-columns:1fr; } .mi-history { grid-template-columns:1fr; } .mi-magi-intro { min-height:190px; padding:16px; } }
    @media (max-width:640px) {
        .mi-pagebar-v3 p { max-width:38ch; }
        .mi-tabs { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:5px; overflow:visible; }
        .mi-tab { position:relative; width:100%; min-width:0; min-height:44px; padding:0; }
        .mi-tab svg { display:block; width:20px; height:20px; }
        .mi-tab-label { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
        .mi-overview-greeting { margin-bottom:16px; }
        .mi-overview-greeting h2 { max-width:24ch; font-size:clamp(1.4rem,5.8vw,1.6rem); line-height:1.12; text-wrap:balance; }
        .mi-overview-greeting p { margin-top:7px; font-size:.82rem; line-height:1.45; }
        .mi-overview-greeting > .mi-action { display:flex; width:max-content; min-height:40px; margin:12px 0 0 auto; }
    }
    @media (prefers-reduced-motion:reduce) { .insights-clean-shell-v3 *,.insights-clean-shell-v3 *::before,.insights-clean-shell-v3 *::after { animation-duration:.01ms !important; transition-duration:.01ms !important; scroll-behavior:auto !important; } }

    <style>
    /* UI/UX enhancements – generated automatically */
    *:focus-visible {outline: 3px solid var(--color-primary); outline-offset: 2px;}
    button, .account-profile__button, .au-create, .action-btn-primary, .action-btn-secondary {
        transition: background 0.2s, transform 0.2s, box-shadow 0.2s;
    }
    button:hover, .account-profile__button:hover, .au-create:hover, .action-btn-primary:hover, .action-btn-secondary:hover {
        transform: translateY(-2px);
    }
    .account-profile__field input, .account-profile__field textarea, .au-search input {
        border-color: var(--color-border-base);
    }
    .account-profile__field input:focus-visible, .account-profile__field textarea:focus-visible, .au-search input:focus-visible {
        outline: 3px solid var(--color-primary);
        outline-offset: 2px;
    }
    </style>

</style>

@include('student.partials.insights-compact-styles')
@include('student.partials.insights-content-compact')

<script>
(() => {
    const root = document.querySelector('[data-insights-page]'); if (!root) return;
    const sections = ['overview','statistics','conversations','recommendations'];
    const showSection = (sectionName, moveFocus = false) => { const section = sections.includes(sectionName) ? sectionName : 'overview'; root.querySelectorAll('.insight-section').forEach((panel) => { const active = panel.id === `section-${section}`; panel.classList.toggle('active', active); panel.hidden = !active; }); root.querySelectorAll('.mi-tab').forEach((tab) => { const active = tab.dataset.miSection === section; tab.classList.toggle('active', active); tab.setAttribute('aria-selected', String(active)); tab.tabIndex = active ? 0 : -1; if (active && moveFocus) tab.focus(); }); if (history.replaceState) history.replaceState(null, '', `#${section}`); };
    window.showSection = showSection; root.querySelectorAll('.mi-tab').forEach((tab, index, tabs) => { tab.addEventListener('click', () => showSection(tab.dataset.miSection)); tab.addEventListener('keydown', (event) => { let nextIndex = null; if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length; if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length; if (event.key === 'Home') nextIndex = 0; if (event.key === 'End') nextIndex = tabs.length - 1; if (nextIndex !== null) { event.preventDefault(); showSection(tabs[nextIndex].dataset.miSection, true); } }); });
    const nativeTrendCounts = @json($nativeTrendCounts);
    const nativePeriod = @json($insightsPeriod);
    const nativeCanvas = root.querySelector('#mi-native-trend-chart');
    const nativeStatus = root.querySelector('#mi-native-chart-status');
    const nativeLegend = root.querySelector('#mi-native-chart-legend');
    const nativeSearch = root.querySelector('#mi-native-search');
    const nativeCheckboxes = nativeCanvas ? [...root.querySelectorAll('[data-native-label]')] : [];
    const nativeColors = ['#236b55','#d6ad55','#7a9e88','#6a7fa8','#a66f72'];
    const drawNativeTrend = () => {
        if (!nativeCanvas) return;
        const selected = nativeCheckboxes.filter((input) => input.checked).map((input) => input.value);
        if (!selected.length) {
            nativeCheckboxes.filter((input) => input.checked === false).slice(0,3).forEach((input)=>{input.checked=true;});
        }
        const labels = nativeCheckboxes.filter((input) => input.checked).map((input) => input.value).slice(0,5);
        nativeStatus.textContent = labels.length ? `Showing ${labels.map((label)=>label.replace(/_/g,' ')).join(', ')}.` : 'Choose native emotion labels to compare.';
        if (nativeLegend) {
            nativeLegend.replaceChildren();
            labels.forEach((label,labelIndex)=>{
                const item=document.createElement('span');
                item.style.setProperty('--legend-color',nativeColors[labelIndex%nativeColors.length]);
                item.textContent=label.replace(/_/g,' ');
                nativeLegend.append(item);
            });
        }
        const rect = nativeCanvas.getBoundingClientRect();
        const width = Math.max(320, Math.round(rect.width || 640));
        const mobile = width < 500;
        const height = mobile ? 286 : 250;
        const ratio = window.devicePixelRatio || 1;
        nativeCanvas.width = width * ratio;
        nativeCanvas.height = height * ratio;
        nativeCanvas.style.height = `${height}px`;
        const ctx = nativeCanvas.getContext('2d');
        ctx.setTransform(ratio,0,0,ratio,0,0);
        ctx.clearRect(0,0,width,height);
        if (!labels.length) return;
        const now = new Date();
        const count = nativePeriod === '7d' ? 7 : 12;
        const buckets = [];
        for (let index=count-1; index>=0; index-=1) {
            let date = new Date(now);
            if (nativePeriod === '7d') date.setDate(date.getDate()-index);
            else if (nativePeriod === '12w') date = new Date(now.getFullYear(),now.getMonth(),now.getDate()-((now.getDay()+6)%7)-(index*7));
            else date = new Date(now.getFullYear(),now.getMonth()-index,1);
            const key = `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(nativePeriod==='12m'?1:date.getDate()).padStart(2,'0')}`;
            buckets.push({key,label:nativePeriod==='12m'?date.toLocaleDateString(undefined,{month:'short'}):date.toLocaleDateString(undefined,{month:'short',day:'numeric'})});
        }
        const values = labels.map((label)=>buckets.map((bucket)=>Number(nativeTrendCounts[bucket.key]?.[label]||0)));
        const rawMax = Math.max(1,...values.flat());
        const magnitude = 10 ** Math.floor(Math.log10(rawMax));
        const max = Math.ceil(rawMax / magnitude) * magnitude;
        const left = mobile ? 34 : 44;
        const right = mobile ? 8 : 16;
        const top = 14;
        const bottom = mobile ? 42 : 38;
        const plotWidth = width-left-right;
        const plotHeight = height-top-bottom;
        ctx.font='11px Plus Jakarta Sans, sans-serif';
        ctx.textAlign='right';
        ctx.textBaseline='middle';
        ctx.strokeStyle='#dce7df';
        ctx.fillStyle='#708078';
        ctx.lineWidth=1;
        for(let step=0;step<=4;step+=1){
            const y=top+plotHeight-(step/4)*plotHeight;
            ctx.beginPath();
            ctx.moveTo(left,y);
            ctx.lineTo(width-right,y);
            ctx.stroke();
            ctx.fillText(String(Math.round(max*step/4)),left-8,y);
        }
        ctx.textAlign='center';
        ctx.textBaseline='top';
        ctx.fillStyle='#708078';
        buckets.forEach((bucket,index)=>{
            const every = buckets.length>7 && mobile && index%2!==0;
            if (every) return;
            const x=left+(buckets.length===1?plotWidth/2:(index/(buckets.length-1))*plotWidth);
            ctx.fillText(bucket.label,x,height-bottom+12);
        });
        labels.forEach((label,labelIndex)=>{
            const points=buckets.map((bucket,index)=>({x:left+(buckets.length===1?plotWidth/2:(index/(buckets.length-1))*plotWidth),y:top+plotHeight-(values[labelIndex][index]/max)*plotHeight}));
            ctx.beginPath();ctx.strokeStyle=nativeColors[labelIndex%nativeColors.length];ctx.lineWidth=mobile?2:2.5;
            points.forEach((point,index)=>index?ctx.lineTo(point.x,point.y):ctx.moveTo(point.x,point.y));ctx.stroke();
            ctx.fillStyle=nativeColors[labelIndex%nativeColors.length];points.forEach((point)=>{ctx.beginPath();ctx.arc(point.x,point.y,mobile?2.5:3.5,0,Math.PI*2);ctx.fill();});
        });
    };
    nativeSearch?.addEventListener('input',()=>{
        const term=nativeSearch.value.trim().toLowerCase();
        root.querySelectorAll('[data-native-option]').forEach((option)=>{option.hidden=!option.textContent.toLowerCase().includes(term);});
    });
    nativeCheckboxes.forEach((input)=>{
        input.addEventListener('change',()=>{
            const selected=nativeCheckboxes.filter((item)=>item.checked);
            if(selected.length>5){input.checked=false;nativeStatus.textContent='Choose no more than five native labels.';return;}
            drawNativeTrend();
        });
    });
    if(nativeCanvas){const defaults=nativeCheckboxes.filter((input)=>input.closest('[data-native-option]')).slice(0,3);defaults.forEach((input)=>{input.checked=true;});drawNativeTrend();window.addEventListener('resize',drawNativeTrend,{passive:true});}
    const search=root.querySelector('#mi-history-search'), sort=root.querySelector('#mi-history-sort'), list=root.querySelector('#mi-history-list'), noMatch=root.querySelector('#mi-history-no-match');
    const filterHistory = () => { if (!list) return; const term=(search?.value||'').trim().toLocaleLowerCase(), cards=[...list.querySelectorAll('[data-history-card]')]; cards.sort((a,b)=>{const diff=Number(a.dataset.historyTime||0)-Number(b.dataset.historyTime||0); return sort?.value==='oldest'?diff:-diff;}).forEach((card)=>list.append(card)); let shown=0; cards.forEach((card)=>{const visible=card.textContent.toLocaleLowerCase().includes(term); card.hidden=!visible; if(visible)shown+=1;}); if(noMatch) noMatch.hidden=shown!==0; };
    search?.addEventListener('input',filterHistory); sort?.addEventListener('change',filterHistory);
    const insightsInfo=root.querySelector('#mi-insights-info'), openInfo=root.querySelector('[data-open-insights-info]');
    openInfo?.addEventListener('click',()=>{ if(typeof insightsInfo?.showModal==='function') insightsInfo.showModal(); });
    const hash=window.location.hash.replace('#',''); if(sections.includes(hash)) showSection(hash); else showSection('overview');
})();
</script>
@endsection
