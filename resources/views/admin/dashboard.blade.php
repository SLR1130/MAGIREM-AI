@extends('layouts.app')

@section('title', 'Admin Dashboard · MAGIREM AI')

@section('content')
<style>
.admin-dash,
.admin-dash *,
.admin-dash *::before,
.admin-dash *::after { box-sizing:border-box; }

.admin-dash {
    --forest:#103F32;
    --forest-2:#174F3F;
    --emerald:#236B55;
    --mint:#E6F1EB;
    --mint-2:#D9ECE3;
    --ivory:#F8FAF7;
    --white:#FFFFFF;
    --gold:#F4C84E;
    --text:#263A33;
    --muted:#71837A;
    --soft:#92A39A;
    --line:rgba(16,63,50,.10);
    --danger:#B95E57;
    --danger-bg:#FFF2F0;
    --blue:#4B7E8F;
    --blue-bg:#EDF5F7;
    --shadow:0 16px 44px rgba(16,63,50,.055);

    width:100%;
    max-width:1480px;
    margin:0 auto;
    padding:18px 22px 36px;
    color:var(--text);
    font-family:Inter,"Plus Jakarta Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
}

.admin-dash a { text-decoration:none; }

.adm-head {
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    gap:24px;
    margin-bottom:16px;
}

.adm-eyebrow {
    display:inline-flex;
    align-items:center;
    gap:9px;
    margin-bottom:8px;
    color:var(--emerald);
    font-size:10px;
    font-weight:850;
    letter-spacing:.14em;
    text-transform:uppercase;
}
.adm-eyebrow::before {
    content:"";
    width:20px;
    height:2px;
    border-radius:999px;
    background:var(--gold);
}
.adm-head h1 {
    margin:0;
    color:var(--forest);
    font-size:clamp(34px,3.2vw,48px);
    line-height:1;
    letter-spacing:-.045em;
    font-weight:850;
}
.adm-head p {
    max-width:780px;
    margin:10px 0 0;
    color:var(--muted);
    font-size:11px;
    line-height:1.6;
}
.adm-date {
    min-width:190px;
    padding:12px 14px;
    border:1px solid var(--line);
    border-radius:13px;
    background:#fff;
}
.adm-date strong {
    display:block;
    color:var(--forest);
    font-size:10px;
    font-weight:820;
}
.adm-date span {
    display:block;
    margin-top:4px;
    color:var(--muted);
    font-size:8px;
}

.adm-hero {
    display:grid;
    grid-template-columns:minmax(0,1.25fr) minmax(300px,.75fr);
    gap:12px;
    margin-bottom:12px;
}
.adm-hero-main,
.adm-health {
    border:1px solid var(--line);
    border-radius:18px;
    box-shadow:var(--shadow);
}
.adm-hero-main {
    position:relative;
    overflow:hidden;
    padding:22px;
    background:
        radial-gradient(circle at 100% 0%,rgba(216,235,226,.8),transparent 23rem),
        #fff;
}
.adm-hero-main::after {
    content:"";
    position:absolute;
    width:260px;
    height:260px;
    right:-130px;
    bottom:-165px;
    border:1px solid rgba(35,107,85,.11);
    border-radius:50%;
}
.adm-hero-main > * { position:relative; z-index:1; }
.adm-hero-main small {
    color:var(--emerald);
    font-size:8px;
    font-weight:850;
    letter-spacing:.1em;
    text-transform:uppercase;
}
.adm-hero-main h2 {
    max-width:710px;
    margin:8px 0 0;
    color:var(--forest);
    font-size:23px;
    line-height:1.15;
    letter-spacing:-.025em;
    font-weight:830;
}
.adm-hero-main p {
    max-width:740px;
    margin:8px 0 0;
    color:var(--muted);
    font-size:9px;
    line-height:1.65;
}
.adm-health {
    padding:19px;
    background:#fff;
}
.adm-health-top {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
}
.adm-health-label {
    display:flex;
    align-items:center;
    gap:7px;
    color:var(--forest);
    font-size:9px;
    font-weight:820;
}
.adm-health-dot {
    width:9px;
    height:9px;
    border-radius:50%;
    background:#36A36F;
    box-shadow:0 0 0 4px rgba(54,163,111,.10);
}
.adm-health-badge {
    min-height:24px;
    display:inline-flex;
    align-items:center;
    padding:0 8px;
    border-radius:999px;
    background:#EDF8F3;
    color:#2F8767;
    font-size:7px;
    font-weight:850;
}
.adm-health strong {
    display:block;
    margin-top:13px;
    color:var(--forest);
    font-size:26px;
    line-height:1;
    letter-spacing:-.04em;
}
.adm-health p {
    margin:7px 0 0;
    color:var(--muted);
    font-size:8px;
    line-height:1.55;
}

.adm-stats {
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:9px;
    margin-bottom:12px;
}
.adm-stat {
    min-width:0;
    padding:14px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#fff;
}
.adm-stat-icon {
    width:32px;
    height:32px;
    display:grid;
    place-items:center;
    border-radius:9px;
    background:var(--mint);
    color:var(--forest);
}
.adm-stat-icon.blue { background:var(--blue-bg); color:var(--blue); }
.adm-stat-icon.gold { background:#FFF8E8; color:#A8781E; }
.adm-stat-icon svg { width:20px; height:20px; stroke-width:1.9; }
.adm-stat strong {
    display:block;
    margin-top:10px;
    color:var(--forest);
    font-size:24px;
    line-height:1;
    letter-spacing:-.035em;
    font-weight:850;
}
.adm-stat span {
    display:block;
    margin-top:5px;
    color:var(--forest);
    font-size:8.5px;
    font-weight:820;
}
.adm-stat small {
    display:block;
    margin-top:3px;
    color:var(--muted);
    font-size:7.3px;
}

.adm-tabs {
    position:sticky;
    top:0;
    z-index:20;
    display:flex;
    gap:5px;
    padding:5px;
    margin-bottom:12px;
    border:1px solid var(--line);
    border-radius:13px;
    background:rgba(255,255,255,.94);
    backdrop-filter:blur(14px);
    box-shadow:0 8px 24px rgba(16,63,50,.035);
}
.adm-tab {
    flex:1;
    min-height:40px;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:7px;
    border:0;
    border-radius:9px;
    background:transparent;
    color:var(--muted);
    font:inherit;
    font-size:8.6px;
    font-weight:820;
    cursor:pointer;
}
.adm-tab svg { width:16px; height:16px; stroke-width:1.9; flex:0 0 auto; }
.adm-tab:hover { background:var(--ivory); color:var(--forest); }
.adm-tab.active { background:var(--mint); color:var(--forest); }

.adm-panel { display:none; }
.adm-panel.active { display:block; animation:admFade .18s ease; }
@keyframes admFade {
    from { opacity:0; transform:translateY(4px); }
    to { opacity:1; transform:none; }
}

.adm-grid {
    display:grid;
    grid-template-columns:minmax(0,1.25fr) minmax(320px,.75fr);
    gap:12px;
    align-items:start;
}
.adm-card {
    border:1px solid var(--line);
    border-radius:16px;
    background:#fff;
    box-shadow:0 10px 30px rgba(16,63,50,.035);
    overflow:hidden;
}
.adm-card-head {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding:13px 15px;
    border-bottom:1px solid var(--line);
}
.adm-card-title {
    display:flex;
    align-items:center;
    gap:8px;
    color:var(--forest);
    font-size:10px;
    font-weight:830;
}
.adm-card-title svg {
    width:17px;
    height:17px;
    flex:0 0 auto;
    color:var(--emerald);
    stroke-width:1.9;
}
.adm-pill {
    min-height:24px;
    display:inline-flex;
    align-items:center;
    padding:0 8px;
    border-radius:999px;
    background:var(--mint);
    color:var(--forest);
    font-size:7px;
    font-weight:850;
}
.adm-card-body { padding:13px 15px 15px; }

.adm-mix {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:10px;
}
.adm-mix-row {
    padding:13px;
    border:1px solid var(--line);
    border-radius:11px;
    background:var(--ivory);
}
.adm-mix-row strong {
    color:var(--forest);
    font-size:9px;
}
.adm-mix-row p {
    margin:5px 0 10px;
    color:var(--muted);
    font-size:7.4px;
}
.adm-track {
    height:7px;
    overflow:hidden;
    border-radius:999px;
    background:#E9EFEB;
}
.adm-fill {
    height:100%;
    border-radius:999px;
    background:var(--emerald);
}
.adm-fill.gold { background:#D4AC4E; }

.adm-shortcuts {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:8px;
}
.adm-shortcut {
    min-height:100px;
    display:flex;
    flex-direction:column;
    align-items:flex-start;
    justify-content:space-between;
    padding:12px;
    border:1px solid var(--line);
    border-radius:11px;
    background:var(--ivory);
    color:var(--forest)!important;
    transition:.16s ease;
}
.adm-shortcut:hover {
    transform:translateY(-2px);
    background:#fff;
    box-shadow:0 9px 20px rgba(16,63,50,.05);
}
.adm-shortcut-icon {
    width:31px;
    height:31px;
    display:grid;
    place-items:center;
    border-radius:9px;
    background:var(--mint);
}
.adm-shortcut-icon svg { width:18px; height:18px; stroke-width:1.9; }
.adm-shortcut strong { display:block; font-size:8.5px; }
.adm-shortcut span span {
    display:block;
    margin-top:3px;
    color:var(--muted);
    font-size:7.2px;
    line-height:1.4;
}

.adm-activity {
    display:grid;
    gap:7px;
}
.adm-entry {
    display:grid;
    grid-template-columns:38px minmax(0,1fr) auto;
    gap:10px;
    align-items:center;
    padding:10px 11px;
    border:1px solid var(--line);
    border-radius:11px;
    background:var(--ivory);
}
.adm-entry-icon {
    width:38px;
    height:38px;
    display:grid;
    place-items:center;
    border-radius:10px;
    background:var(--mint);
    color:var(--forest);
}
.adm-entry-icon svg { width:19px; height:19px; stroke-width:1.9; }
.adm-entry-copy { min-width:0; }
.adm-entry-copy strong {
    display:block;
    overflow:hidden;
    color:var(--forest);
    font-size:8.8px;
    white-space:nowrap;
    text-overflow:ellipsis;
}
.adm-entry-copy p {
    margin:4px 0 0;
    overflow:hidden;
    color:var(--muted);
    font-size:7.6px;
    line-height:1.45;
    white-space:nowrap;
    text-overflow:ellipsis;
}
.adm-entry-time {
    color:var(--soft);
    font-size:7px;
    white-space:nowrap;
}
.adm-empty {
    padding:50px 18px;
    text-align:center;
    color:var(--muted);
    font-size:8px;
}
.adm-empty strong {
    display:block;
    margin-bottom:4px;
    color:var(--forest);
    font-size:10px;
}

.adm-tools-grid {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:10px;
}
.adm-tool {
    min-height:150px;
    position:relative;
    overflow:hidden;
    display:flex;
    flex-direction:column;
    align-items:flex-start;
    justify-content:flex-end;
    padding:16px;
    border:1px solid var(--line);
    border-radius:14px;
    background:#fff;
    color:var(--forest)!important;
    transition:.18s ease;
}
.adm-tool::after {
    content:"";
    position:absolute;
    width:110px;
    height:110px;
    right:-44px;
    top:-44px;
    border-radius:50%;
    background:var(--mint);
    opacity:.8;
}
.adm-tool:hover {
    transform:translateY(-2px);
    box-shadow:0 12px 28px rgba(16,63,50,.06);
}
.adm-tool-icon {
    position:relative;
    z-index:1;
    width:36px;
    height:36px;
    display:grid;
    place-items:center;
    margin-bottom:18px;
    border-radius:10px;
    background:var(--forest);
    color:#fff;
}
.adm-tool-icon svg { width:19px; height:19px; stroke-width:1.9; }
.adm-tool strong {
    position:relative;
    z-index:1;
    font-size:10px;
}
.adm-tool p {
    position:relative;
    z-index:1;
    margin:5px 0 0;
    color:var(--muted);
    font-size:7.7px;
    line-height:1.5;
}

@media(max-width:1050px) {
    .adm-hero,
    .adm-grid { grid-template-columns:1fr; }
    .adm-stats { grid-template-columns:repeat(2,minmax(0,1fr)); }
}
@media(max-width:700px) {
    .admin-dash { padding-inline:12px; }
    .adm-head { align-items:flex-start; flex-direction:column; }
    .adm-date { width:100%; }
    .adm-pill { flex:0 0 auto; white-space:nowrap; }
    .adm-stats,
    .adm-mix,
    .adm-shortcuts,
    .adm-tools-grid { grid-template-columns:1fr; }
    .adm-tabs { overflow-x:auto; }
    .adm-tab { min-width:130px; }
    .adm-entry { grid-template-columns:36px minmax(0,1fr); }
    .adm-entry-time { grid-column:2; }
}

/* Calm, purposeful motion for the admin workspace. */
.adm-tab { transition:background-color 180ms ease, color 180ms ease; }
.adm-tab svg,
.adm-shortcut-icon svg,
.adm-tool-icon svg { transition:transform 200ms cubic-bezier(.22,1,.36,1); }
.adm-tab:hover svg,
.adm-tab:focus-visible svg,
.adm-shortcut:hover .adm-shortcut-icon svg,
.adm-shortcut:focus-visible .adm-shortcut-icon svg,
.adm-tool:hover .adm-tool-icon svg,
.adm-tool:focus-visible .adm-tool-icon svg { transform:translateY(-2px); }
.adm-tab:focus-visible,
.adm-shortcut:focus-visible,
.adm-tool:focus-visible { outline:2px solid #B48624; outline-offset:2px; }

@keyframes adminDashboardRise {
    from { opacity:0; transform:translateY(10px); }
    to { opacity:1; transform:translateY(0); }
}
@media (prefers-reduced-motion: no-preference) {
    .admin-dash .adm-head,
    .admin-dash .adm-hero,
    .admin-dash .adm-stat,
    .admin-dash .adm-tabs,
    .admin-dash .adm-panel.active .adm-card,
    .admin-dash .adm-panel.active .adm-tool {
        animation:adminDashboardRise 400ms cubic-bezier(.22,1,.36,1) backwards;
    }
    .admin-dash .adm-hero { animation-delay:40ms; }
    .admin-dash .adm-stat:nth-child(1) { animation-delay:70ms; }
    .admin-dash .adm-stat:nth-child(2) { animation-delay:100ms; }
    .admin-dash .adm-stat:nth-child(3) { animation-delay:130ms; }
    .admin-dash .adm-stat:nth-child(4) { animation-delay:160ms; }
    .admin-dash .adm-tabs { animation-delay:170ms; }
}
@media (prefers-reduced-motion: reduce) {
    .admin-dash .adm-panel.active,
    .admin-dash .adm-shortcut,
    .admin-dash .adm-tool,
    .admin-dash .adm-tab,
    .admin-dash .adm-tab svg,
    .admin-dash .adm-shortcut-icon svg,
    .admin-dash .adm-tool-icon svg { animation:none !important; transition:none !important; }
    .admin-dash .adm-shortcut:hover,
    .admin-dash .adm-tool:hover,
    .admin-dash .adm-tab:hover svg,
    .admin-dash .adm-tab:focus-visible svg,
    .admin-dash .adm-shortcut:hover .adm-shortcut-icon svg,
    .admin-dash .adm-shortcut:focus-visible .adm-shortcut-icon svg,
    .admin-dash .adm-tool:hover .adm-tool-icon svg,
    .admin-dash .adm-tool:focus-visible .adm-tool-icon svg { transform:none; }
}
</style>
@include('admin.partials.workspace-polish')

<style>
.admin-dash .adm-hybrid-card { margin-top:12px; }
.admin-dash .adm-hybrid-card .adm-card-head { align-items:flex-start; }
.admin-dash .adm-hybrid-note { margin:4px 0 0; color:var(--muted); font-size:8px; line-height:1.5; }
.admin-dash .adm-hybrid-body { display:grid; grid-template-columns:minmax(0,1.15fr) minmax(220px,.85fr); gap:18px; }
.admin-dash .adm-hybrid-list { display:grid; gap:9px; }
.admin-dash .adm-hybrid-row { display:grid; grid-template-columns:minmax(108px,1fr) minmax(80px,2fr) auto; align-items:center; gap:10px; }
.admin-dash .adm-hybrid-label { min-width:0; color:var(--forest); font-size:9px; font-weight:800; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.admin-dash .adm-hybrid-track { min-width:0; height:7px; overflow:hidden; border-radius:8px; background:#edf3ee; }
.admin-dash .adm-hybrid-fill { display:block; height:100%; min-width:3px; border-radius:inherit; background:var(--hybrid-color,#236b55); }
.admin-dash .adm-hybrid-count { color:var(--muted); font-size:8px; font-weight:750; white-space:nowrap; }
.admin-dash .adm-hybrid-empty { padding:13px; border:1px dashed rgba(16,63,50,.17); border-radius:11px; color:var(--muted); font-size:8px; line-height:1.5; }
.admin-dash .adm-hybrid-empty strong { display:block; margin-bottom:3px; color:var(--forest); font-size:9px; }
.admin-dash .adm-hybrid-trend { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:6px; align-items:end; min-height:112px; padding:10px 0 0; }
.admin-dash .adm-hybrid-day { display:grid; grid-template-rows:20px 1fr auto; gap:5px; min-width:0; height:100%; align-items:end; text-align:center; }
.admin-dash .adm-hybrid-day strong { color:var(--forest); font-size:8px; }
.admin-dash .adm-hybrid-bar { width:100%; min-height:3px; height:var(--hybrid-height,3%); border-radius:6px 6px 2px 2px; background:var(--emerald); }
.admin-dash .adm-hybrid-day span { color:var(--muted); font-size:7px; white-space:nowrap; }
.admin-dash .adm-hybrid-foot { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-top:10px; color:var(--muted); font-size:8px; }
.admin-dash .adm-hybrid-foot a { color:var(--emerald); font-weight:800; }
.admin-dash .adm-native-details { margin:0 16px 16px; border-top:1px solid rgba(16,63,50,.12); padding-top:10px; }
.admin-dash .adm-native-details summary { display:flex; align-items:center; min-height:44px; cursor:pointer; color:var(--forest); font-size:12px; font-weight:800; }
.admin-dash .adm-native-details summary:focus-visible { outline:2px solid var(--forest); outline-offset:3px; }
.admin-dash .adm-native-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(165px,1fr)); gap:6px; margin-top:9px; }
.admin-dash .adm-native-item { display:flex; justify-content:space-between; gap:8px; padding:7px 9px; border:1px solid rgba(16,63,50,.12); border-radius:8px; font-size:12px; color:var(--forest); text-transform:capitalize; }
.admin-dash .adm-native-item span { color:var(--muted); }
.admin-dash .adm-native-analytics { margin-block:0 12px; }
.admin-dash .adm-native-analytics-grid { display:grid; grid-template-columns:minmax(0,2fr) minmax(260px,1fr); gap:12px; padding:0 15px 15px; }
.admin-dash .adm-native-analytics-grid[data-native-layout="distribution-primary"] { grid-template-columns:minmax(0,1fr); }
.admin-dash .adm-grid,
.admin-dash .adm-hybrid-card { display:none !important; }
.admin-dash .adm-native-chart-wrap { position:relative; display:flex; flex-direction:column; height:300px; min-width:0; padding:8px 12px 12px; }
.admin-dash .adm-native-chart-wrap[hidden] { display:none !important; }
.admin-dash .adm-native-chart-canvas { position:relative; flex:1; min-height:0; }
.admin-dash .adm-native-chart-status { display:grid; min-height:24px; place-content:center; margin:0; color:var(--muted); font-size:11px; line-height:1.5; text-align:center; }
.admin-dash .adm-native-chart-status[hidden] { display:none; }
.admin-dash .adm-native-chart-state { margin:0 15px 10px; border-radius:9px; padding:10px 12px; background:#edf3ee; text-align:start; }
.admin-dash .adm-native-controls { display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:8px; }
.admin-dash .adm-native-controls[hidden],
.admin-dash .adm-trend-view-panel[hidden] { display:none !important; }
.admin-dash .adm-trend-view-switch { display:flex; flex-wrap:wrap; gap:8px; margin:0 15px 12px; }
.admin-dash .adm-trend-view-switch button { min-height:44px; flex:1 1 140px; border:1px solid var(--line); border-radius:9px; padding:8px 12px; background:#fff; color:var(--forest); font:inherit; font-size:12px; font-weight:800; cursor:pointer; }
.admin-dash .adm-trend-view-switch button[aria-pressed="true"] { border-color:#103f32; background:#103f32; color:#fff; }
.admin-dash .adm-trend-view-switch button:focus-visible { outline:2px solid #103f32; outline-offset:2px; }
.admin-dash .adm-native-period { min-height:44px; border:1px solid var(--line); border-radius:10px; padding:8px 10px; background:#fff; color:var(--forest); font:inherit; font-size:12px; }
.admin-dash .adm-native-selector { position:relative; }
.admin-dash .adm-native-selector summary { min-height:44px; display:flex; align-items:center; border:1px solid var(--line); border-radius:10px; padding:8px 12px; background:#fff; color:var(--forest); font-size:12px; font-weight:800; cursor:pointer; list-style:none; }
.admin-dash .adm-native-selector summary::-webkit-details-marker { display:none; }
.admin-dash .adm-native-selector-panel { position:absolute; z-index:30; right:0; top:calc(100% + 6px); width:min(360px,calc(100vw - 32px)); max-height:380px; overflow-y:auto; overscroll-behavior:contain; border:1px solid var(--line); border-radius:12px; padding:10px; background:#fff; box-shadow:0 16px 44px rgba(16,63,50,.12); }
.admin-dash .adm-native-search { width:100%; min-height:44px; margin-bottom:8px; border:1px solid var(--line); border-radius:9px; padding:8px 10px; font:inherit; font-size:13px; }
.admin-dash .adm-native-options { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:4px; }
.admin-dash .adm-native-option { min-height:40px; display:flex; align-items:center; gap:8px; border-radius:8px; padding:6px 8px; color:var(--forest); font-size:12px; }
.admin-dash .adm-native-option[hidden] { display:none; }
.admin-dash .adm-native-option input { width:16px; height:16px; accent-color:var(--emerald); }
.admin-dash .adm-native-selector-actions { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:8px; }
.admin-dash .adm-native-selector-actions button { min-height:44px; border:1px solid var(--line); border-radius:9px; padding:7px; background:#fff; color:var(--forest); font:inherit; font-size:11px; font-weight:800; cursor:pointer; }
.admin-dash .adm-native-selector-actions [data-native-apply] { border-color:#103f32; background:#103f32; color:#fff; }
.admin-dash .adm-native-distribution { display:grid; gap:8px; }
.admin-dash .adm-native-bar-row { display:grid; grid-template-columns:minmax(0,1fr) minmax(80px,1.5fr) auto; align-items:center; gap:8px; min-height:28px; min-width:0; }
.admin-dash .adm-native-bar-label { color:var(--forest); font-size:11px; font-weight:750; text-transform:capitalize; }
.admin-dash .adm-native-bar-track { height:8px; overflow:hidden; border-radius:999px; background:#edf3ee; }
.admin-dash .adm-native-bar-fill { display:block; height:100%; border-radius:999px; background:var(--native-color,#236b55); }
.admin-dash .adm-native-bar-count { color:var(--muted); font-size:11px; font-variant-numeric:tabular-nums; white-space:nowrap; }
.admin-dash .adm-native-privacy { margin:8px 0 0; color:var(--muted); font-size:11px; line-height:1.5; }
.admin-dash .adm-native-methodology-body { display:grid; gap:8px; padding:0 0 10px; color:var(--muted); font-size:11px; line-height:1.55; }
.admin-dash .adm-native-methodology-body p { margin:0; }
.admin-dash .adm-native-coverage { color:var(--forest); font-weight:800; }
@media(max-width:780px) { .admin-dash .adm-hybrid-body { grid-template-columns:1fr; } .admin-dash .adm-hybrid-row { grid-template-columns:minmax(92px,1fr) minmax(68px,2fr) auto; } }
@media(max-width:780px) { .admin-dash .adm-guidance-summary { grid-template-columns:1fr !important; } }
@media(max-width:780px) {
    .admin-dash .adm-native-analytics-grid { grid-template-columns:1fr; }
    .admin-dash .adm-native-chart-wrap { height:260px; }
    .admin-dash .adm-native-options { grid-template-columns:1fr; }
    .admin-dash .adm-native-selector-actions { grid-template-columns:1fr; }
}
</style>

@php
    $peopleTotal = max(1, $totalStudents + $totalCounselors + $totalAdmins);
    $studentShare = round(($totalStudents / $peopleTotal) * 100, 1);
    $counselorShare = round(($totalCounselors / $peopleTotal) * 100, 1);
    $adminShare = round(($totalAdmins / $peopleTotal) * 100, 1);
    $nativePeriod = $dashboardHybrid['native_period'] ?? '30';
    $unifiedCatalog = $dashboardHybrid['unified_catalog'] ?? collect();
    $unifiedDistribution = $dashboardHybrid['unified_distribution'] ?? collect();
    $unifiedDistributionCompact = $dashboardHybrid['unified_distribution_compact'] ?? collect();
    $unifiedDistributionEmptyState = $dashboardHybrid['unified_distribution_empty_state'] ?? 'unavailable';
    $unifiedTrends = $dashboardHybrid['unified_trends'] ?? collect();
    $unifiedTrendStates = $dashboardHybrid['unified_trend_states'] ?? collect();
    $unifiedTrendRenderMetadata = $dashboardHybrid['unified_trend_render_metadata'] ?? collect();
    $unifiedDates = $dashboardHybrid['unified_dates'] ?? collect();
    $unifiedDefaultKeys = $dashboardHybrid['unified_default_keys'] ?? collect();
    $unifiedGranularity = $dashboardHybrid['unified_granularity'] ?? 'Weekly';
    $unifiedChartInitialVisible = $dashboardHybrid['unified_chart_initial_visible'] ?? false;
    $unifiedChartInitialMessage = $dashboardHybrid['unified_chart_initial_message'] ?? '';
@endphp

<div class="admin-dash">
    <header class="adm-head">
        <div>
            <span class="adm-eyebrow">Administrator workspace</span>
            <h1>Dashboard<span class="visually-hidden"> Platform control center</span></h1>
            <p>Platform activity and emotional trends.</p>
        </div>

        <form class="adm-date" method="get" action="{{ route('admin.dashboard') }}">
            @if($demoMode)
                <input type="hidden" name="demo" value="1">
            @endif
            <label for="dashboard-period" style="display:block;color:var(--forest);font-size:10px;font-weight:800;margin-bottom:4px">Reporting period</label>
            <select id="dashboard-period" name="period" onchange="this.form.submit()" style="width:100%;min-height:44px;border:1px solid var(--line);border-radius:9px;padding:8px 10px;background:#fff;color:var(--forest);font:inherit;font-size:12px">
                <option value="7" @selected($nativePeriod === '7')>Last 7 days</option>
                <option value="30" @selected($nativePeriod === '30')>Last 30 days</option>
                <option value="90" @selected($nativePeriod === '90')>Last 90 days</option>
            </select>
            <small style="display:block;margin-top:4px;color:var(--muted);font-size:8px">Operational reporting period</small>
        </form>
        @if($demoModeAvailable)
            <a href="{{ route('admin.dashboard', $demoMode ? ['period' => $nativePeriod] : ['period' => $nativePeriod, 'demo' => 1]) }}" style="min-height:42px;display:inline-flex;align-items:center;padding:8px 12px;border:1px solid var(--emerald);border-radius:9px;background:#fff;color:var(--forest);font-size:12px;font-weight:750;text-decoration:none">
                {{ $demoMode ? 'Exit demonstration mode' : 'Open synthetic demo' }}
            </a>
        @endif
    </header>

    <section class="adm-stats">
        <article class="adm-stat">
            <span class="adm-stat-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8"/></svg>
            </span>
            <strong>{{ $totalStudents }}</strong>
            <span>Students</span>
            <small>Registered student accounts</small>
        </article>

        <article class="adm-stat">
            <span class="adm-stat-icon blue">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12a9 9 0 1118 0 9 9 0 01-18 0zm9-5v5l3 2"/></svg>
            </span>
            <strong>{{ $operations['active_students']['value'] ?? ($operations['active_students']['state'] === 'suppressed' ? 'Withheld' : 'Unavailable') }}</strong>
            <span>Active Students</span>
            <small>Seen in the selected period</small>
        </article>

        <article class="adm-stat">
            <span class="adm-stat-icon gold">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.5v13m0-13C10.7 5.5 9.2 5 7.5 5S4.3 5.5 3 6.5v13c1.3-1 2.8-1.5 4.5-1.5s3.2.5 4.5 1.5m0-13C13.3 5.5 14.8 5 16.5 5S19.7 5.5 21 6.5v13c-1.3-1-2.8-1.5-4.5-1.5s-3.2.5-4.5 1.5"/></svg>
            </span>
            <strong>{{ $totalEntries === null ? ($operations['ai_interactions']['state'] === 'suppressed' ? 'Withheld' : 'Unavailable') : $totalEntries }}</strong>
            <span>Consented AI interactions</span>
            <small>{{ $nativePeriod === '7' ? 'Last 7 days' : ($nativePeriod === '90' ? 'Last 90 days' : 'Last 30 days') }} · minimum five distinct students</small>
        </article>

        <article class="adm-stat">
            <span class="adm-stat-icon blue">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3M5 10h14M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2zm3 9h3m3 0h3"/></svg>
            </span>
            <strong>{{ $operations['pending_backlog'] === null ? 'Unavailable' : $operations['pending_backlog'] }}</strong>
            <span>Pending appointments</span>
            <small>Current operational queue</small>
        </article>

    </section>

    <section class="adm-card adm-native-analytics" aria-labelledby="unified-emotion-trends-title">
        <div class="adm-card-head">
            <div>
                <div class="adm-card-title" id="unified-emotion-trends-title">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V9m5 10V5m5 14v-7m5 7V3"/></svg>
                    Emotional Trends
                </div>
                <p class="adm-hybrid-note" id="unified-trend-subtitle">Unified MAGIREM emotions · {{ $nativePeriod === '7' ? 'Last 7 days' : ($nativePeriod === '90' ? 'Last 90 days' : 'Last 30 days') }} · {{ $unifiedGranularity }} counts</p>
                @if($demoMode)
                    <p class="adm-native-privacy" role="note">Synthetic demonstration data — not actual student emotional records. Not institutional approval.</p>
                @elseif(config('privacy.legacy_emotion_analytics.synthetic_test.enabled'))
                    <p class="adm-native-privacy" role="note">Developer-authorized synthetic test data · Not institutional approval</p>
                @endif
            </div>
            <div class="adm-native-controls" data-native-controls>
                <details class="adm-native-selector">
                    <summary>Choose emotions</summary>
                    <div class="adm-native-selector-panel">
                        <input type="search" class="adm-native-search" placeholder="Search supported emotions..." aria-label="Search supported emotions">
                        <div class="adm-native-options">
                            @foreach($unifiedCatalog as $emotion)
                                <label class="adm-native-option" data-native-option>
                                    <input type="checkbox" value="{{ $emotion['key'] }}" data-native-checkbox>
                                    <span>{{ $emotion['display_name'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="adm-native-selector-actions">
                            <button type="button" data-native-clear>Clear selection</button>
                            <button type="button" data-native-apply>Apply selection</button>
                        </div>
                        <p class="adm-native-privacy" data-unified-selection-status role="status" aria-live="polite"></p>
                    </div>
                </details>
            </div>
        </div>
        @if($unifiedChartInitialMessage !== '')
            <p class="adm-native-chart-status adm-native-chart-state" id="unified-trend-state" role="status" aria-live="polite">{{ $unifiedChartInitialMessage }}</p>
        @else
            <p class="adm-native-chart-status adm-native-chart-state" id="unified-trend-state" role="status" aria-live="polite" hidden></p>
        @endif
        <div class="adm-native-analytics-grid" data-native-layout="{{ $unifiedChartInitialVisible ? 'chart' : 'distribution-primary' }}">
            <div class="adm-native-chart-wrap" data-native-chart-wrap @if(!$unifiedChartInitialVisible) hidden @endif>
                <div class="adm-native-chart-canvas">
                    <canvas id="adminUnifiedEmotionChart" aria-label="Unified MAGIREM emotion trend by {{ strtolower($unifiedGranularity) }} interval" aria-describedby="unified-trend-state" role="img" @if(!$unifiedChartInitialVisible) hidden @endif></canvas>
                </div>
            </div>
            <div>
                <div class="adm-card-title">Emotion distribution</div>
                <p class="adm-native-privacy">Each eligible interaction contributes at most one accepted primary classification.</p>
                <div class="adm-native-distribution" style="margin-top:10px">
                    @forelse($unifiedDistributionCompact as $item)
                        @php
                            $unifiedMax = max(1, (int) ($unifiedDistribution->max('count') ?? 1));
                            $unifiedCount = $item['count'];
                            $unifiedWidth = round(($unifiedCount / $unifiedMax) * 100, 1);
                        @endphp
                        <div class="adm-native-bar-row">
                            <span class="adm-native-bar-label">{{ $item['display_name'] }}</span>
                            <span class="adm-native-bar-track"><span class="adm-native-bar-fill" style="width:{{ $unifiedWidth }}%;--native-color:{{ $item['chart_color'] }}"></span></span>
                            <span class="adm-native-bar-count">{{ number_format($unifiedCount) }}</span>
                        </div>
                    @empty
                        <p class="adm-native-chart-status" role="status">
                            @if($unifiedDistributionEmptyState === 'withheld')
                                Emotion counts are withheld to protect privacy.
                            @elseif($unifiedDistributionEmptyState === 'unavailable')
                                Stored classification output is unavailable for this period.
                            @elseif($unifiedDistributionEmptyState === 'abstained')
                                Classifications completed, but no accepted primary label was recorded.
                            @else
                                No consent-eligible emotional classifications are available for this period.
                            @endif
                        </p>
                    @endforelse
                </div>
                <p class="adm-native-privacy">Counts combine eligible legacy and current classifications. They are not a measure of wellbeing or clinical status.</p>
                <details class="adm-native-details">
                    <summary>View all {{ $unifiedCatalog->count() }} supported labels</summary>
                    <div class="adm-native-distribution" style="margin-top:8px">
                        @foreach($unifiedDistribution as $item)
                            @php
                                $unifiedCount = $item['count'];
                                $unifiedState = $item['state'];
                                $unifiedMaxAll = max(1, (int) ($unifiedDistribution->max('count') ?? 1));
                                $unifiedWidthAll = $unifiedState === 'count' && $unifiedCount > 0
                                    ? round(($unifiedCount / $unifiedMaxAll) * 100, 1)
                                    : 0;
                            @endphp
                            <div class="adm-native-bar-row">
                                <span class="adm-native-bar-label">{{ $item['display_name'] }}</span>
                                <span class="adm-native-bar-track"><span class="adm-native-bar-fill" style="width:{{ $unifiedWidthAll }}%;--native-color:{{ $item['chart_color'] }}"></span></span>
                                <span class="adm-native-bar-count">{{ $unifiedState === 'count' ? number_format($unifiedCount) : ($unifiedState === 'zero' ? '0' : ($unifiedState === 'withheld' ? 'Withheld' : ($unifiedState === 'abstained' ? 'Abstained' : 'Unavailable'))) }}</span>
                            </div>
                        @endforeach
                    </div>
                </details>
            </div>
        </div>
        <details class="adm-native-details adm-native-methodology">
            <summary>About analytics data</summary>
            <div class="adm-native-methodology-body">
                <p>The unified taxonomy includes MAGIREM's canonical emotions and categories, mapped GoEmotions labels, and native labels without a canonical mapping. Original label and classification source are retained for deterministic selection; each eligible interaction contributes at most one primary label.</p>
                <p>Selection precedence is accepted hybrid primary, stored canonical detail, validated stored emotion, authorized six-class output, category-only fallback, then an accepted native GoEmotions label. Successful empty-label abstentions are not converted to Neutral. Shadow-only classifications remain excluded unless the existing Admin gate is enabled.</p>
                <p>Prospective records require the existing event-time AI-processing, general-analytics, and emotion-analytics authorization. Legacy records are eligible only where the existing analytics gate finds recorded consent timestamps predating that interaction; missing consent evidence is never inferred or backfilled.</p>
                <p>Seven-day trends use daily intervals; thirty-day and ninety-day trends use non-overlapping weekly intervals. Small groups and complementary values are suppressed under the existing five-distinct-student threshold. Withheld values are not zero.</p>
                <p>These classifications are administrative summaries, not measures of wellbeing or clinical status.</p>
            </div>
        </details>
    </section>

    <nav class="adm-tabs" aria-label="Admin dashboard sections">
        <button type="button" class="adm-tab active" data-adm-tab="overview" aria-pressed="true">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 13h6V4H4v9zm10 7h6V11h-6v9zM4 20h6v-3H4v3zm10-13h6V4h-6v3z"/></svg>
            Overview
        </button>
        <button type="button" class="adm-tab" data-adm-tab="activity" aria-pressed="false">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Recent Activity
        </button>
        <button type="button" class="adm-tab" data-adm-tab="tools" aria-pressed="false">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Administration
        </button>
    </nav>

    <section class="adm-panel active" data-adm-panel="overview">
        <div class="adm-guidance-summary" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:12px">
            <article class="adm-card">
                <div class="adm-card-head"><div class="adm-card-title">Guidance Operations</div><span class="adm-pill">Current</span></div>
                <div class="adm-card-body">
                    <div class="adm-mix">
                        <div class="adm-mix-row"><strong>Pending appointments</strong><p>{{ $operations['pending_backlog'] === null ? 'Unavailable' : number_format($operations['pending_backlog']) }}</p></div>
                        <div class="adm-mix-row"><strong>Active counselors</strong><p>{{ number_format($totalCounselors) }} approved counselor accounts</p></div>
                    </div>
                    <a href="{{ route('counselor.dashboard') }}" class="adm-hybrid-foot" style="display:inline-flex;margin-top:10px">Open Head Counselor workspace →</a>
                </div>
            </article>
            <article class="adm-card">
                <div class="adm-card-head"><div class="adm-card-title">Administrative Tasks</div><span class="adm-pill">Workspace</span></div>
                <div class="adm-card-body">
                    <div class="adm-shortcuts">
                        <a href="{{ route('admin.users') }}" class="adm-shortcut"><span><strong>User Management</strong><span>Accounts and roles</span></span></a>
                        <a href="{{ route('admin.account-verification.index') }}" class="adm-shortcut"><span><strong>Account Verification</strong><span>Pending applications</span></span></a>
                    </div>
                </div>
            </article>
        </div>
        <div class="adm-grid">
            <section class="adm-card">
                <div class="adm-card-head">
                    <div class="adm-card-title">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V9m5 10V5m5 14v-7m5 7V3"/></svg>
                        Platform composition
                    </div>
                    <span class="adm-pill">Accounts</span>
                </div>
                <div class="adm-card-body">
                    <div class="adm-mix">
                        <div class="adm-mix-row">
                            <strong>Students · {{ $studentShare }}%</strong>
                            <p>{{ $totalStudents }} registered student accounts.</p>
                            <div class="adm-track"><div class="adm-fill" style="width:{{ $studentShare }}%"></div></div>
                        </div>
                        <div class="adm-mix-row">
                            <strong>Counselors · {{ $counselorShare }}%</strong>
                            <p>{{ $totalCounselors }} active approved counselor-role accounts.</p>
                            <div class="adm-track"><div class="adm-fill gold" style="width:{{ $counselorShare }}%"></div></div>
                        </div>
                        <div class="adm-mix-row">
                            <strong>Administrators · {{ $adminShare }}%</strong>
                            <p>{{ $totalAdmins }} active approved administrator accounts; not counted as counselors.</p>
                            <div class="adm-track"><div class="adm-fill" style="width:{{ $adminShare }}%"></div></div>
                        </div>
                    </div>
                </div>
            </section>

            <aside class="adm-card">
                <div class="adm-card-head">
                    <div class="adm-card-title">Quick access</div>
                </div>
                <div class="adm-card-body">
                    <div class="adm-shortcuts">
                        <a href="{{ route('admin.users') }}" class="adm-shortcut">
                            <span class="adm-shortcut-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8"/></svg></span>
                            <span><strong>Users</strong><span>Manage platform accounts</span></span>
                        </a>
                        <a href="{{ route('admin.reports') }}" class="adm-shortcut">
                            <span class="adm-shortcut-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V9m5 10V5m5 14v-7m5 7V3"/></svg></span>
                            <span><strong>Reports</strong><span>Review wellbeing analytics</span></span>
                        </a>
                    </div>
                </div>
            </aside>
        </div>

        <section class="adm-card adm-hybrid-card" aria-labelledby="admin-hybrid-heading">
            <div class="adm-card-head">
                <div>
                    <div class="adm-card-title" id="admin-hybrid-heading">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V9m5 10V5m5 14v-7m5 7V3"/></svg>
                        Primary emotion outputs
                    </div>
                    <p class="adm-hybrid-note">Final primary labels from consented messages. GoEmotions cues are auxiliary. Uncertainty estimates are not calibrated.</p>
                </div>
                <span class="adm-pill">{{ $dashboardHybrid['classified_suppressed'] ? 'Suppressed for privacy' : $dashboardHybrid['classified'].' classified' }}</span>
            </div>
            <div class="adm-card-body adm-hybrid-body">
                <div>
                    @if($dashboardHybrid['primary']->isNotEmpty() && $dashboardHybrid['primary']->contains(fn ($item) => $item['count'] !== null))
                        @php($hybridMax = max(1, (int) ($dashboardHybrid['primary']->max('count') ?? 1)))
                        <div class="adm-hybrid-list" aria-label="Primary hybrid emotion ranking">
                            @foreach($dashboardHybrid['primary']->take(6) as $item)
                                <div class="adm-hybrid-row">
                                    <span class="adm-hybrid-label" title="{{ $item['display_name'] }}">{{ $item['display_name'] }}</span>
                                    @if($item['count'] === null)
                                        <span class="adm-hybrid-empty">Suppressed for privacy</span>
                                        <span class="adm-hybrid-count">Unavailable</span>
                                    @else
                                        <span class="adm-hybrid-track"><span class="adm-hybrid-fill" style="width:{{ round(($item['count'] / $hybridMax) * 100, 1) }}%;--hybrid-color:{{ $item['chart_color'] }}"></span></span>
                                        <span class="adm-hybrid-count">{{ $item['count'] }}{{ $item['percentage'] === null ? ' · share withheld' : ' · '.$item['percentage'].'%' }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="adm-hybrid-empty">
                            @if($dashboardHybrid['classified_suppressed'])
                                <strong>Aggregate withheld</strong>Classification counts are hidden until at least {{ $dashboardHybrid['privacy_minimum'] }} distinct consenting students are represented.
                            @elseif($dashboardHybrid['classified'] > 0)
                                <strong>Hybrid results are privacy-suppressed</strong>Individual-level signals stay hidden until the minimum consenting-student group is met.
                            @else
                        <strong>No visible primary classifications yet</strong>New consented records appear after the local emotion classifiers process a message.
                            @endif
                        </div>
                    @endif
                </div>
                <div>
                    <strong style="color:var(--forest);font-size:9px">Last 7 days</strong>
                    <div class="adm-hybrid-trend" aria-label="Hybrid classifications for the last seven days">
                        @php($hybridTrendMax = max(1, (int) $dashboardHybrid['daily']->max('count')))
                        @foreach($dashboardHybrid['daily'] as $day)
                            <div class="adm-hybrid-day" title="{{ $day['suppressed'] ? 'Suppressed for privacy' : ($day['count'] ?? 0).' classified messages' }}">
                                <strong>{{ $day['count'] === null ? '—' : $day['count'] }}</strong>
                                <span class="adm-hybrid-bar" style="--hybrid-height:{{ $day['count'] === null ? 3 : max(3, round(($day['count'] / $hybridTrendMax) * 100, 1)) }}%"></span>
                                <span>{{ $day['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="adm-hybrid-foot">
                <span>
                    @if($dashboardHybrid['primary_override_count'] !== null)
                        GoEmotions changed the primary on {{ $dashboardHybrid['primary_override_count'] }} of {{ $dashboardHybrid['classified'] }} messages; the base pipeline remained primary on {{ $dashboardHybrid['base_primary_count'] }}.
                    @elseif($dashboardHybrid['contribution_suppressed'])
                        Model-contribution counts are hidden until at least {{ $dashboardHybrid['privacy_minimum'] }} consenting students are represented.
                    @else
                        Primary-source details are unavailable for these records.
                    @endif
                    Minimum visible group: {{ $dashboardHybrid['privacy_minimum'] }} distinct consenting students.
                    @if($dashboardHybrid['uncertainty_estimate_available'])
                        @if($dashboardHybrid['uncertainty_estimate_count'] !== null)
                            Uncertainty marker: {{ $dashboardHybrid['uncertainty_estimate_count'] }} {{ $dashboardHybrid['uncertainty_estimate_count'] === 1 ? 'entry' : 'entries' }}.
                        @elseif($dashboardHybrid['uncertainty_estimate_suppressed'])
                            Uncertainty-marker count is hidden for a small group.
                        @endif
                    @else
                        Uncertainty markers are unavailable in this database schema.
                    @endif
                </span>
                <a href="{{ route('admin.reports', ['period' => '7']) }}">Open detailed reports →</a>
            </div>
            @if($dashboardHybrid['evidence_sources']->isNotEmpty())
                <details class="adm-native-details">
                    <summary>Evidence source breakdown</summary>
                    <p class="adm-hybrid-note">AI estimates and student-provided evidence are counted separately; small groups remain suppressed.</p>
                    <div class="adm-native-grid">
                        @foreach($dashboardHybrid['evidence_sources'] as $item)
                            <div class="adm-native-item"><strong>{{ str_replace('_', ' ', $item['key']) }}</strong><span>{{ $item['suppressed'] ? 'Suppressed' : $item['count'] }}</span></div>
                        @endforeach
                    </div>
                </details>
            @endif
        </section>
    </section>

    <section class="adm-panel" data-adm-panel="activity">
        <section class="adm-card">
            <div class="adm-card-head">
                <div class="adm-card-title">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Recent system activity
                </div>
                <span class="adm-pill">Privacy-safe aggregate</span>
            </div>
            <div class="adm-card-body">
                <div class="adm-activity">
                    @forelse($recentActivity as $activity)
                        <article class="adm-entry">
                            <span class="adm-entry-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V9m5 10V5m5 14v-7m5 7V3"/></svg>
                            </span>
                            <span class="adm-entry-copy">
                                <strong>{{ $activity['label'] }}</strong>
                            <p>
                                @if(($activity['state'] ?? null) === 'unavailable')
                                    Unavailable in this database
                                @elseif(($activity['state'] ?? null) === 'suppressed')
                                    Withheld · fewer than five students
                                @elseif($activity['count'] === 0)
                                    No records in this period
                                @else
                                    {{ number_format((int) $activity['count']) }} records
                                @endif
                            </p>
                            </span>
                            <span class="adm-entry-time">{{ $activity['date'] }}</span>
                        </article>
                    @empty
                        <div class="adm-empty">
                            <strong>No recent activity</strong>
                            No aggregate AI interaction activity was recorded in this period.
                        </div>
                    @endforelse
                </div>
                <p class="adm-hybrid-note">This panel contains account, appointment, and message volume only; personal journals and consent-scoped AI activity use the five-student privacy minimum. No message text, journal content, emotional labels, or identities appear here.</p>
                <a class="adm-hybrid-foot" href="{{ route('counselor.dashboard') }}">Open Head Counselor workspace →</a>
                <a class="adm-hybrid-foot" href="{{ route('admin.activity') }}">View all privacy-safe activity summaries →</a>
            </div>
        </section>
    </section>

    <section class="adm-panel" data-adm-panel="tools">
        <div class="adm-tools-grid">
            <a href="{{ route('admin.users') }}" class="adm-tool">
                <span class="adm-tool-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8"/></svg></span>
                <strong>Manage users</strong>
                <p>Review, organize, and administer student, counselor, and administrator accounts.</p>
            </a>

            <a href="{{ route('admin.create-user') }}" class="adm-tool">
                <span class="adm-tool-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 5v14m7-7H5"/></svg></span>
                <strong>Create user</strong>
                <p>Add a student or counselor account using the existing administration workflow.</p>
            </a>

            <a href="{{ route('admin.reports') }}" class="adm-tool">
                <span class="adm-tool-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V9m5 10V5m5 14v-7m5 7V3"/></svg></span>
                <strong>Reports & analytics</strong>
                <p>Open the dedicated trends, distribution, risk, and engagement workspace.</p>
            </a>

            <a href="{{ route('student.community') }}" class="adm-tool">
                <span class="adm-tool-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8M8 14h5m7-2a8 8 0 01-8 8c-1.4 0-2.7-.35-3.8-.96L4 20l.96-4.2A8 8 0 1120 12z"/></svg></span>
                <strong>Community Circle</strong>
                <p>Open the shared feed, with admin review and pin controls on each post.</p>
            </a>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const unifiedDates = @json($unifiedDates);
    const unifiedTrends = @json($unifiedTrends);
    const unifiedTrendStates = @json($unifiedTrendStates);
    const unifiedTrendRenderMetadata = @json($unifiedTrendRenderMetadata);
    const unifiedDefaultKeys = @json($unifiedDefaultKeys);
    const emotionCatalog = @json($unifiedCatalog->keyBy('key'));
    const unifiedKeys = Object.keys(emotionCatalog);
    const emotionNames = Object.fromEntries(Object.entries(emotionCatalog).map(function ([key, emotion]) {
        return [key, emotion.display_name];
    }));
    const chartCanvas = document.getElementById('adminUnifiedEmotionChart');
    const chartWrap = document.querySelector('[data-native-chart-wrap]');
    const chartState = document.getElementById('unified-trend-state');
    const analyticsGrid = document.querySelector('.adm-native-analytics-grid');
    const initialChartMessage = chartState ? chartState.textContent.trim() : '';
    const checkboxes = [...document.querySelectorAll('[data-native-checkbox]')];
    const selected = new Set(unifiedDefaultKeys);
    const palette = ['#236B55','#D6AD55','#4B7E8F','#A65D68','#728C62','#B95E57','#6C7FA3','#8A6F86'];
    const colorsByLabel = Object.fromEntries(unifiedKeys.map(function (label, index) {
        return [label, emotionCatalog[label].chart_color || palette[index % palette.length]];
    }));
    let chart = null;
    let selectionApplied = false;

    checkboxes.forEach(function (checkbox) {
        checkbox.checked = selected.has(checkbox.value);
    });

    const buildDatasets = function () {
        return [...selected].slice(0,5).map(function (label) {
            const rawValues = unifiedTrends[label] || [];
            const rawStates = unifiedTrendStates[label] || [];
            const points = unifiedDates.map(function (_, pointIndex) {
                let state = rawStates[pointIndex];
                if (!['count', 'zero', 'withheld', 'unavailable', 'abstained'].includes(state)) state = 'unavailable';
                const rawValue = rawValues[pointIndex];
                const value = typeof rawValue === 'number'
                    ? rawValue
                    : (typeof rawValue === 'string' && rawValue.trim() !== '' ? Number(rawValue) : NaN);
                const validValue = Number.isFinite(value)
                    && Number.isInteger(value)
                    && value >= 0
                    && !(state === 'zero' && value !== 0)
                    && (state === 'count' || state === 'zero');
                if (!validValue && (state === 'count' || state === 'zero')) state = 'unavailable';
                return { value: validValue ? value : null, state: state };
            });
            const publishablePointCount = points.filter(function (point) {
                return point.value !== null && (point.state === 'count' || point.state === 'zero');
            }).length;
            const hasAdjacentDrawableSegment = points.some(function (point, pointIndex) {
                return pointIndex > 0
                    && point.value !== null
                    && points[pointIndex - 1].value !== null
                    && (point.state === 'count' || point.state === 'zero')
                    && ['count', 'zero'].includes(points[pointIndex - 1].state);
            });
            const metadata = unifiedTrendRenderMetadata[label] || {};
            const hasDrawableLine = metadata.has_drawable_line === true && publishablePointCount >= 2;
            const index = unifiedKeys.indexOf(label);

            return {
                label: emotionNames[label] || label,
                type: 'line',
                data: points.map(function (point) { return point.value; }),
                pointStates: points.map(function (point) { return point.state; }),
                borderColor: colorsByLabel[label] || palette[index % palette.length],
                backgroundColor: colorsByLabel[label] || palette[index % palette.length],
                publishablePointCount: publishablePointCount,
                hasDrawableLine: hasDrawableLine,
                hasAdjacentDrawableSegment: metadata.has_adjacent_drawable_segment === true && hasAdjacentDrawableSegment,
                showLine: hasDrawableLine,
                fill: false,
                tension: 0.18,
                borderWidth: 2,
                pointRadius: 3,
                pointHoverRadius: 5,
                pointHitRadius: 12,
                spanGaps: false,
            };
        }).filter(function (dataset) {
            return dataset.publishablePointCount > 0;
        });
    };

    const selectedAvailability = function () {
        return [...selected].flatMap(function (label) { return unifiedTrendStates[label] || []; });
    };

    const messageForSelection = function (states, datasets) {
        const hasWithheld = states.includes('withheld');
        const hasUnavailable = states.includes('unavailable');
        const hasAbstained = states.includes('abstained');
        if (!selected.size) {
            return selectionApplied ? 'Select at least one emotion to view its trend.' : initialChartMessage;
        }
        const publishablePointCount = datasets.reduce(function (total, dataset) {
            return total + dataset.publishablePointCount;
        }, 0);
        const hasAdjacentSegment = datasets.some(function (dataset) {
            return dataset.hasAdjacentDrawableSegment;
        });
        if (publishablePointCount === 0) {
            return 'No publishable trend points are available for the selected scope.';
        }
        if (!hasAdjacentSegment) {
            const messages = [];
            const singlePointEmotions = datasets
                .filter(function (dataset) { return dataset.publishablePointCount === 1; })
                .map(function (dataset) { return dataset.label; });
            const gappedEmotions = datasets
                .filter(function (dataset) {
                    return dataset.publishablePointCount > 1 && !dataset.hasAdjacentDrawableSegment;
                })
                .map(function (dataset) { return dataset.label; });

            if (singlePointEmotions.length > 0) {
                messages.push(
                    'Only one publishable interval is available, so no continuous line can be drawn. Affected: '
                    + singlePointEmotions.join(', ')
                    + '.'
                );
            }
            if (gappedEmotions.length > 0) {
                messages.push(
                    (gappedEmotions.length === 1
                        ? gappedEmotions[0] + ' has'
                        : gappedEmotions.join(', ') + ' have')
                    + ' publishable points separated by withheld or unavailable intervals; lines do not cross these gaps.'
                );
            }
            return messages.join(' ');
        }

        const messages = [];
        if (datasets.some(function (dataset) { return dataset.publishablePointCount === 1; })) {
            messages.push('Some selected emotions have only one publishable interval; their points are shown without a line.');
        }
        if (hasWithheld || hasUnavailable || hasAbstained) {
            messages.push('Withheld and unavailable intervals remain gaps; lines do not cross them.');
        }
        if (!datasets.some(function (dataset) {
            return dataset.data.some(function (value) { return value !== null && value > 0; });
        })) {
            messages.push('No occurrences were recorded; publishable zero intervals are shown.');
        }
        return messages.join(' ');
    };

    const renderChart = function () {
        if (!chartCanvas || !chartWrap || !chartState || !analyticsGrid) return;

        if (!window.Chart) {
            if (chart) chart.destroy();
            chart = null;
            chartCanvas.hidden = true;
            chartWrap.hidden = true;
            analyticsGrid.dataset.nativeLayout = 'distribution-primary';
            chartState.hidden = false;
            chartState.textContent = 'Chart could not load. Reload the page to try again; the emotion distribution remains available.';
            return;
        }

        const datasets = buildDatasets();
        const hasPublishablePoints = datasets.some(function (dataset) {
            return dataset.publishablePointCount > 0;
        });
        const states = selectedAvailability();
        const message = messageForSelection(states, datasets);
        chartState.textContent = message;
        chartState.hidden = message === '';

        if (!hasPublishablePoints) {
            if (chart) chart.destroy();
            chart = null;
            chartCanvas.hidden = true;
            chartWrap.hidden = true;
            analyticsGrid.dataset.nativeLayout = 'distribution-primary';
            return;
        }

        chartCanvas.hidden = false;
        chartWrap.hidden = false;
        analyticsGrid.dataset.nativeLayout = 'chart';
        if (!chart) {
            chart = new Chart(chartCanvas, {
                type:'line',
                data:{ labels:unifiedDates, datasets:datasets },
                options:{
                    responsive:true,
                    maintainAspectRatio:false,
                    interaction:{ mode:'nearest', intersect:false },
                    plugins:{
                        legend:{ position:'bottom', labels:{ usePointStyle:true, boxWidth:8, font:{ size:11 } } },
                        tooltip:{ callbacks:{
                            title:function(context) {
                                return context[0]?.label || '';
                            },
                            label:function(context) {
                            const pointState = context.dataset.pointStates[context.dataIndex];
                            if (pointState === 'withheld') return context.dataset.label + ': Withheld for privacy';
                            if (pointState === 'unavailable') return context.dataset.label + ': Unavailable';
                            if (pointState === 'abstained') return context.dataset.label + ': No accepted label (threshold abstention)';
                            const value = context.parsed.y;
                            return context.dataset.label + ': ' + (Number.isFinite(value) ? value.toLocaleString() + ' entries' : 'No publishable value');
                        } } }
                    },
                    scales:{
                        x:{ grid:{display:false}, ticks:{maxRotation:0,autoSkip:true,maxTicksLimit:8,font:{size:10}} },
                        y:{ beginAtZero:true, title:{display:true,text:'Entries',font:{size:10}}, ticks:{ precision:0, font:{size:10} }, grid:{color:'rgba(16,63,50,.08)'} }
                    }
                }
            });
        } else {
            chart.data.labels = unifiedDates;
            chart.data.datasets = datasets;
            chart.update();
        }
    };

    document.querySelector('[data-native-apply]')?.addEventListener('click', function () {
        const checked = checkboxes.filter(function (checkbox) { return checkbox.checked; }).map(function (checkbox) { return checkbox.value; });
        const selectionStatus = document.querySelector('[data-unified-selection-status]');
        if (checked.length > 5) {
            if (selectionStatus) selectionStatus.textContent = 'Select no more than five emotions. Your current selection was not applied.';
            return;
        }

        selectionApplied = true;
        selected.clear();
        checked.forEach(function (label) { selected.add(label); });
        checkboxes.forEach(function (checkbox) { checkbox.checked = selected.has(checkbox.value); });
        if (selectionStatus) selectionStatus.textContent = '';
        renderChart();
        document.querySelector('.adm-native-selector')?.removeAttribute('open');
    });

    document.querySelector('[data-native-clear]')?.addEventListener('click', function () {
        selectionApplied = true;
        selected.clear();
        checkboxes.forEach(function (checkbox) { checkbox.checked = false; });
        const selectionStatus = document.querySelector('[data-unified-selection-status]');
        if (selectionStatus) selectionStatus.textContent = '';
        renderChart();
    });

    document.querySelector('.adm-native-search')?.addEventListener('input', function () {
        const query = this.value.toLowerCase();
        document.querySelectorAll('[data-native-option]').forEach(function (option) {
            option.hidden = !option.textContent.toLowerCase().includes(query);
        });
    });

    renderChart();

    const buttons = document.querySelectorAll('[data-adm-tab]');
    const panels = document.querySelectorAll('[data-adm-panel]');

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            const target = button.dataset.admTab;

            buttons.forEach(function (item) {
                item.classList.toggle('active', item === button);
                item.setAttribute('aria-pressed', String(item === button));
            });

            panels.forEach(function (panel) {
                panel.classList.toggle('active', panel.dataset.admPanel === target);
            });
        });
    });
});
</script>
@endsection
