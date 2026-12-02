<style>
    /* A quieter, denser layout; keep recorded values and consent information visible. */
    .mi-compact { max-width:1120px; padding:26px 26px 76px; }
    .mi-compact .mi-pagebar-v3 { margin-bottom:16px; }
    .mi-compact .mi-pagebar-eyebrow-v3 { margin-bottom:6px; font-size:.66rem; letter-spacing:.1em; }
    .mi-compact .mi-pagebar-v3 h1 { font-size:clamp(1.8rem,3vw,2.6rem); line-height:1.1; }
    .mi-compact .mi-tabs { position:static; width:100%; max-width:680px; margin-bottom:24px; padding:5px; gap:4px; background:#fff; border-radius:14px; box-shadow:none; backdrop-filter:none; }
    .mi-compact .mi-tab { flex:1 1 0; justify-content:center; min-width:0; min-height:46px; padding:0 10px; font-size:.81rem; }
    .mi-compact .mi-tab.active { box-shadow:none; }
    .mi-compact .mi-overview-greeting { align-items:center; margin:0 0 20px; }
    .mi-compact .mi-overview-greeting h2 { max-width:28ch; font-size:clamp(1.4rem,2.5vw,2rem); line-height:1.2; overflow-wrap:anywhere; }
    .mi-compact .mi-overview-greeting p { margin:0 0 5px; color:var(--mi-muted); font-size:.8rem; }
    .mi-compact .mi-overview-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .mi-compact .mi-card,.mi-compact .mi-overview-card,.mi-compact .mi-modern-card,.mi-compact .mi-recommendation-card { padding:20px; border-radius:16px; box-shadow:0 5px 18px rgba(16,63,50,.04); }
    .mi-compact .mi-card-head { align-items:center; margin-bottom:14px; }
    .mi-compact .mi-card-kicker { margin-bottom:4px; font-size:.63rem; letter-spacing:.1em; }
    .mi-compact .mi-card h3,.mi-compact .mi-overview-card h3 { font-size:1rem; }
    .mi-compact .mi-chip { min-height:27px; font-size:.72rem; }
    .mi-label-list { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
    .mi-label-item { display:flex; align-items:center; justify-content:space-between; gap:8px; min-width:0; padding:11px 12px; border:1px solid #e0ede3; border-radius:11px; background:#f7fbf8; }
    .mi-label-item span { min-width:0; color:#506d5f; font-size:.82rem; font-weight:700; overflow-wrap:anywhere; }
    .mi-label-item strong { color:var(--mi-forest); font-size:1rem; }
    .mi-hybrid-cues { margin-top:14px; padding-top:12px; border-top:1px solid #e5eee7; }
    .mi-hybrid-cues-head { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px; }
    .mi-hybrid-cues-head strong { color:var(--mi-forest); font-size:.78rem; }
    .mi-hybrid-cues-head span { color:var(--mi-muted); font-size:.68rem; }
    .mi-hybrid-cue-list { display:flex; flex-wrap:wrap; gap:6px; }
    .mi-hybrid-cue { display:inline-flex; align-items:center; gap:6px; min-height:28px; padding:5px 8px; border:1px solid #dce9df; border-radius:9px; background:#f8fbf8; color:#416556; font-size:.72rem; font-weight:700; }
    .mi-hybrid-cue::before { content:""; width:7px; height:7px; flex:none; border-radius:50%; background:var(--cue-color,#91A098); }
    .mi-cue-details { margin-top:9px; color:var(--mi-forest); font-size:.72rem; }
    .mi-cue-details summary { display:flex; align-items:center; min-height:44px; cursor:pointer; font-weight:700; padding:6px 0; }
    .mi-cue-details summary:focus-visible { outline:2px solid var(--mi-forest); outline-offset:2px; }
    .mi-cue-details-list { display:grid; gap:5px; margin-top:5px; }
    .mi-cue-details-list div { display:flex; flex-wrap:wrap; justify-content:space-between; gap:4px 12px; padding:7px 8px; border:1px solid #dce9df; border-radius:8px; background:#f8fbf8; }
    .mi-cue-details-list span { color:var(--mi-muted); }
    .mi-compact .mi-note { margin:12px 0 0; color:var(--mi-muted); font-size:.77rem; line-height:1.5; }
    .mi-compact .mi-empty { gap:8px; padding:15px; font-size:.84rem; }
    .mi-compact .mi-appointment { padding:13px; }
    .mi-compact .mi-appointment strong { margin-top:0; font-size:.9rem; }
    .mi-compact .mi-appointment small + strong { margin-top:6px; }
    .mi-compact .mi-appointment p { margin-top:5px; font-size:.82rem; }
    .mi-compact .mi-appointment-actions { gap:10px 18px; margin-top:14px; }
    .mi-compact .mi-overview-actions { margin-top:0; }
    .mi-compact .mi-overview-list { margin-top:0; }
    .mi-compact .mi-overview-list-item { align-items:start; }
    .mi-compact .mi-modern-link,.mi-action--text { color:#12664b; font-size:.82rem; font-weight:800; text-decoration:none; }
    .mi-compact .mi-section-head { align-items:center; margin-bottom:16px; }
    .mi-compact .mi-section-head h2 { font-size:clamp(1.3rem,2.5vw,1.75rem); line-height:1.2; }
    .mi-compact .mi-section-head p { margin:5px 0 0; font-size:.85rem; line-height:1.45; }
    .mi-compact .mi-metrics { gap:10px; margin-bottom:12px; }
    .mi-compact .mi-metric { padding:15px; border-radius:14px; box-shadow:none; }
    .mi-compact .mi-metric-value { font-size:1.45rem; }
    .mi-compact .mi-label-value { font-size:1.05rem; line-height:1.25; }
    .mi-compact .mi-metric-note { margin-top:5px; font-size:.74rem; }
    .mi-compact .mi-periods { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:6px; margin:15px 0 14px; }
    .mi-compact .mi-periods button { min-height:40px; padding:7px 5px; }
    .mi-compact .mi-chart { min-width:0; gap:7px; }
    .mi-compact .mi-chart[data-period="week"],.mi-compact .mi-chart[data-period="month"] { min-width:600px; }
    .mi-compact .mi-bar-group { min-width:0; flex:1 1 0; }
    .mi-compact .mi-chart[data-period="week"] .mi-bar-group,.mi-compact .mi-chart[data-period="month"] .mi-bar-group { min-width:40px; }
    .mi-compact .mi-chart[hidden],.mi-compact .mi-dist[hidden],.mi-compact .chart-empty-state[hidden],.mi-compact .mi-history-empty[hidden] { display:none; }
    .mi-activity-summary { margin:15px 0 0; color:var(--mi-muted); font-size:.78rem; }
    .mi-compact .mi-recommendation-card h2 { margin:8px 0; color:var(--mi-forest); font-size:1.16rem; }
    .mi-compact .magi-recommendations__content > p { margin:8px 0; color:var(--mi-muted); font-size:.88rem; line-height:1.55; }
    .mi-compact .mi-recommendation-actions { gap:12px 20px; margin-top:18px; }
    .mi-compact .mi-history-toolbar { grid-template-columns:minmax(0,1fr) minmax(140px,.55fr) minmax(125px,.45fr); }
    .mi-compact .mi-history-card { padding:15px; }
    .mi-compact .mi-history-card p { -webkit-line-clamp:2; }
    .mi-compact .mi-pagebar-v3 p { margin:7px 0 0; color:var(--mi-muted); font-size:.9rem; }
    .mi-magi-welcome { display:grid; grid-template-columns:72px minmax(0,1fr) auto; align-items:center; gap:18px; margin-bottom:14px; padding:18px 20px; border:1px solid #dce8df; border-radius:16px; background:#f5faf6; }
    .mi-magi-welcome-avatar { width:72px; height:72px; object-fit:contain; }
    .mi-magi-welcome h2 { margin:3px 0 4px; color:var(--mi-forest); font-size:1.35rem; letter-spacing:-.02em; }
    .mi-magi-welcome p { margin:0; color:var(--mi-muted); font-size:.86rem; }
    .mi-reflection-labels { display:flex; flex-wrap:wrap; gap:7px; margin:10px 0; }
    .mi-reflection-labels span { padding:6px 9px; border:1px solid #dce9df; border-radius:999px; color:#416556; background:#f8fbf8; font-size:.74rem; font-weight:700; }
    .mi-native-chart { display:grid; gap:10px; margin-top:10px; }
    .mi-native-row { display:grid; grid-template-columns:minmax(110px,.8fr) minmax(120px,2fr) 36px; align-items:center; gap:10px; min-height:28px; }
    .mi-native-row > span { color:var(--mi-ink); font-size:.78rem; font-weight:700; }
    .mi-native-row > div { height:8px; overflow:hidden; border-radius:999px; background:#edf3ee; }
    .mi-native-row i { display:block; height:100%; min-width:0; border-radius:999px; background:#236b55; }
    .mi-native-row strong { color:var(--mi-forest); text-align:right; font-size:.78rem; }
    .mi-native-all { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:6px; margin-top:10px; }
    .mi-native-all div { display:flex; justify-content:space-between; gap:8px; padding:8px 10px; border:1px solid #e0ede3; border-radius:8px; font-size:.76rem; }
    .mi-native-all strong { color:var(--mi-forest); }
    .mi-activity-chart { display:flex; align-items:end; gap:8px; min-height:180px; padding-top:18px; border-bottom:1px solid #dce9e1; }
    .mi-activity-bar { display:flex; flex:1 1 0; min-width:24px; height:150px; flex-direction:column; align-items:center; justify-content:end; gap:5px; }
    .mi-activity-bar i { display:block; width:min(32px,70%); min-height:0; border-radius:7px 7px 2px 2px; background:#236b55; }
    .mi-activity-bar strong { color:var(--mi-forest); font-size:.72rem; }
    .mi-activity-bar span { min-height:28px; color:var(--mi-muted); font-size:.62rem; text-align:center; }
    .mi-history-search-wrap { position:relative; min-width:0; }
    .mi-history-search-wrap svg { position:absolute; left:12px; top:50%; width:18px; height:18px; transform:translateY(-50%); color:#708078; pointer-events:none; }
    .mi-history-search-wrap .mi-history-search { padding-left:38px; }
    .mi-history-card { display:grid !important; grid-template-columns:44px minmax(0,1fr) 44px; align-items:center; gap:10px; }
    .mi-history-card-icon { display:grid; width:44px; height:44px; place-items:center; border-radius:12px; color:#236b55; background:#edf6ef; }
    .mi-history-card-icon svg { width:21px; height:21px; stroke-width:1.8; }
    .mi-history-card-copy { min-width:0; }
    .mi-history-card-copy h3 { margin:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .mi-history-card-copy time { margin-top:5px; }
    .mi-history-card > .mi-modern-link { display:grid; width:44px; height:44px; place-items:center; border:1px solid #dce9e1; border-radius:10px; }
    .mi-resource-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; margin-top:12px; }
    .mi-resource-card { display:flex; min-height:150px; flex-direction:column; padding:18px; border:1px solid #dce9e1; border-radius:16px; color:var(--mi-ink); background:#fff; text-decoration:none; box-shadow:0 5px 18px rgba(16,63,50,.04); }
    .mi-resource-card strong { color:var(--mi-forest); font-size:1rem; }
    .mi-resource-card p { margin:8px 0 12px; color:var(--mi-muted); font-size:.82rem; line-height:1.5; }
    .mi-resource-action { margin-top:auto; color:#12664b; font-size:.78rem; font-weight:800; }
    .mi-insights-dialog { width:min(520px,calc(100vw - 24px)); max-height:min(720px,calc(100dvh - 24px)); padding:0; border:1px solid #dce9e1; border-radius:16px; color:var(--mi-ink); background:#fff; box-shadow:0 24px 70px rgba(16,63,50,.22); }
    .mi-insights-dialog::backdrop { background:rgba(16,63,50,.38); }
    .mi-insights-dialog form { margin:0; }
    .mi-insights-dialog-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:16px 18px; border-bottom:1px solid #e5eee7; }
    .mi-insights-dialog-head h2 { margin:0; color:var(--mi-forest); font-size:1.15rem; }
    .mi-insights-dialog-head button { width:44px; height:44px; border:0; border-radius:10px; color:var(--mi-forest); background:#edf6ef; font-size:1.4rem; cursor:pointer; }
    .mi-insights-dialog-body { display:grid; gap:12px; padding:18px; }
    .mi-insights-dialog-body p { margin:0; color:var(--mi-muted); font-size:.88rem; line-height:1.55; }
    .mi-insights-dialog-body strong { color:var(--mi-forest); }
    .mi-native-selector { display:grid; gap:8px; margin:12px 0; }
    .mi-native-selector > label { color:var(--mi-forest); font-size:.76rem; font-weight:800; }
    .mi-native-selector input[type="search"] { width:min(100%,320px); min-height:44px; padding:0 12px; border:1px solid #cfe1d6; border-radius:10px; background:#fff; color:var(--mi-ink); }
    .mi-native-options { display:flex; max-height:132px; overflow:auto; flex-wrap:wrap; gap:6px; overscroll-behavior:contain; }
    .mi-native-options label { display:inline-flex; min-height:44px; align-items:center; gap:7px; padding:7px 9px; border:1px solid #dce9e1; border-radius:10px; background:#fff; color:var(--mi-ink); font-size:.72rem; cursor:pointer; }
    .mi-native-options label[hidden] { display:none; }
    .mi-native-options input { width:16px; height:16px; accent-color:#236b55; }
    .mi-native-trend-chart { width:100%; min-height:220px; max-height:280px; margin-top:8px; }
    .mi-native-chart-legend { display:flex; flex-wrap:wrap; gap:7px 12px; margin-top:6px; }
    .mi-native-chart-legend span { display:inline-flex; align-items:center; gap:6px; color:var(--mi-ink); font-size:.72rem; text-transform:capitalize; }
    .mi-native-chart-legend span::before { content:""; width:18px; height:3px; border-radius:999px; background:var(--legend-color); }
    @media (max-width:700px) {
        .mi-compact { padding:14px 12px calc(110px + env(safe-area-inset-bottom,0px)); }
        .mi-compact .mi-pagebar-v3 { margin-bottom:12px; }
        .mi-compact .mi-pagebar-v3 h1 { font-size:1.7rem; }
        .mi-compact .mi-tabs { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:3px; margin-bottom:20px; overflow:visible; }
        .mi-compact .mi-tab { display:flex; flex-direction:column; gap:3px; min-height:58px; padding:5px 2px; font-size:.65rem; line-height:1.15; }
        .mi-compact .mi-tab svg { display:block; width:18px; height:18px; }
        .mi-compact .mi-tab-label { position:static; width:auto; height:auto; margin:0; padding:0; overflow:visible; clip:auto; white-space:normal; text-align:center; }
        .mi-compact .mi-overview-greeting { display:flex; flex-wrap:wrap; align-items:end; gap:10px; margin-bottom:16px; }
        .mi-compact .mi-overview-greeting h2 { max-width:100%; font-size:1.35rem; text-wrap:balance; }
        .mi-compact .mi-overview-greeting > .mi-action { width:auto; min-height:40px; margin:0; }
        .mi-compact .mi-overview-grid { grid-template-columns:1fr; gap:10px; }
        .mi-compact .mi-card,.mi-compact .mi-overview-card,.mi-compact .mi-modern-card,.mi-compact .mi-recommendation-card { padding:16px; }
        .mi-compact .mi-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
        .mi-compact .mi-metric { padding:12px; }
        .mi-hybrid-cue { max-width:100%; }
        .mi-compact .mi-section-head { display:flex; align-items:start; flex-wrap:wrap; gap:10px; }
        .mi-compact .mi-history-toolbar { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .mi-compact .mi-history-toolbar input[type="search"] { grid-column:1/-1; }
        .mi-compact .mi-history-toolbar input,.mi-compact .mi-history-toolbar select { min-width:0; }
        .mi-compact .mi-history-toolbar input[type="date"],.mi-compact .mi-history-toolbar select { padding-left:8px; font-size:.76rem; }
        .mi-compact .mi-history-toolbar select { padding-right:22px; }
        .mi-compact .mi-chart { min-height:165px; padding-left:0; padding-right:0; }
        .mi-compact .mi-bar-group { height:150px; font-size:.62rem; }
        .mi-compact .mi-action { min-height:40px; }
    }
    @media (max-width:360px) { .mi-compact { padding-left:8px; padding-right:8px; } .mi-compact .mi-tab { font-size:.6rem; } .mi-label-list { grid-template-columns:1fr; } }
    @media (max-width:700px) {
        .mi-magi-welcome { grid-template-columns:56px minmax(0,1fr); gap:12px; padding:14px; }
        .mi-magi-welcome-avatar { width:56px; height:56px; }
        .mi-magi-welcome h2 { font-size:1.08rem; }
        .mi-magi-welcome p { font-size:.78rem; }
        .mi-magi-welcome .mi-action { grid-column:1/-1; width:100%; }
        .mi-native-row { grid-template-columns:minmax(92px,.7fr) minmax(80px,1.3fr) 32px; }
        .mi-native-all { grid-template-columns:1fr; }
        .mi-activity-chart { gap:4px; }
        .mi-activity-bar span { max-width:54px; overflow-wrap:anywhere; }
        .mi-resource-grid { grid-template-columns:1fr; }
        .mi-history-card { grid-template-columns:40px minmax(0,1fr) 44px; }
        .mi-history-card-icon { width:40px; height:40px; }
        .mi-history-card-copy h3 { white-space:normal; }
    }
</style>
