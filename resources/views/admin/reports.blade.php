@extends('layouts.app')

@section('title', 'Emotional Analytics · MAGIREM AI')

@section('content')
@include('admin.partials.workspace-polish')
<style>
.admin-reports,
.admin-reports *,
.admin-reports *::before,
.admin-reports *::after { box-sizing:border-box; }
.admin-reports {
    --forest:#103F32;
    --emerald:#236B55;
    --mint:#E6F1EB;
    --ivory:#F8FAF7;
    --gold:#F4C84E;
    --text:#263A33;
    --muted:#526D60;
    --line:rgba(16,63,50,.12);
    width:100%;
    max-width:1480px;
    margin:0 auto;
    padding:18px 22px 36px;
    color:var(--text);
    font-family:Inter,"Plus Jakarta Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
}
.ar-head { display:flex; align-items:flex-end; justify-content:space-between; gap:22px; margin-bottom:16px; }
.ar-eyebrow { display:inline-flex; align-items:center; gap:9px; margin-bottom:8px; color:var(--emerald); font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
.ar-eyebrow::before { content:""; width:20px; height:2px; border-radius:999px; background:var(--gold); }
.ar-head h1 { margin:0; color:var(--forest); font-size:clamp(28px,3vw,42px); line-height:1.12; letter-spacing:-.03em; font-weight:800; }
.ar-head p { max-width:720px; margin:9px 0 0; color:var(--muted); font-size:14px; line-height:1.55; }
.ar-scope { min-width:190px; padding:12px 14px; border:1px solid var(--line); border-radius:12px; background:#fff; }
.ar-scope strong,.ar-scope span { display:block; }
.ar-scope strong { color:var(--forest); font-size:12px; }
.ar-scope span { margin-top:4px; color:var(--muted); font-size:12px; }
.ar-taxonomy-note { display:flex; flex-wrap:wrap; gap:6px; margin:0 0 14px; padding:11px 13px; border:1px solid var(--line); border-radius:10px; background:var(--ivory); color:var(--muted); font-size:13px; line-height:1.5; }
.ar-taxonomy-note strong { color:var(--forest); }
.ar-tabs { display:flex; gap:6px; padding:5px; margin:0 0 16px; border:1px solid var(--line); border-radius:12px; background:#fff; }
.ar-tab { flex:1; min-height:44px; display:flex; align-items:center; justify-content:center; gap:8px; padding:7px 10px; border:0; border-radius:8px; background:transparent; color:var(--muted); font:inherit; font-size:14px; font-weight:750; cursor:pointer; }
.ar-tab svg { width:17px; height:17px; flex:none; }
.ar-tab.active { background:var(--mint); color:var(--forest); }
.ar-tab:focus-visible,.ar-filter-toolbar :is(button,a,select):focus-visible,.ar-emotion-search input:focus-visible,.ar-selector input:focus-visible,.ar-methodology summary:focus-visible,.ar-chart-data summary:focus-visible { outline:3px solid #C99830; outline-offset:2px; }
.ar-panel { display:none; }
.ar-panel.active { display:block; }
.ar-report-stack { display:grid; gap:14px; }
.ar-intro { display:flex; align-items:flex-start; justify-content:space-between; gap:14px; margin-bottom:0; padding:13px 15px; border:1px solid var(--line); border-radius:11px; background:var(--ivory); }
.ar-intro strong { color:var(--forest); font-size:17px; }
.ar-intro p { max-width:760px; margin:5px 0 0; color:var(--muted); font-size:13px; line-height:1.5; }
.ar-pill,.ar-chart-label { flex:none; display:inline-flex; align-items:center; min-height:27px; padding:4px 9px; border-radius:999px; background:#eaf3ed; color:#185c46; font-size:12px; font-weight:750; }
.ar-filter-toolbar { display:grid; grid-template-columns:repeat(3,minmax(150px,1fr)) auto auto; align-items:end; gap:10px; padding:13px; border:1px solid var(--line); border-radius:11px; background:#fff; }
.ar-filter-field { display:grid; gap:5px; min-width:0; color:var(--forest); font-size:12px; font-weight:750; }
.ar-filter-field select { width:100%; min-width:0; min-height:42px; padding:8px 10px; border:1px solid #9AADA3; border-radius:8px; background:#fff; color:var(--text); font:inherit; font-size:14px; }
.ar-filter-toolbar button,.ar-filter-toolbar a { min-height:42px; display:inline-flex; align-items:center; justify-content:center; padding:8px 12px; border:1px solid var(--emerald); border-radius:8px; background:var(--emerald); color:#fff; font:inherit; font-size:13px; font-weight:750; text-decoration:none; white-space:nowrap; }
.ar-filter-toolbar a { background:#fff; color:var(--forest); }
.ar-report-note { margin:0; color:var(--muted); font-size:12px; line-height:1.5; }
.ar-unified-grid { display:grid; grid-template-columns:minmax(0,1.35fr) minmax(300px,.85fr); gap:14px; align-items:start; }
.ar-chart { min-width:0; padding:14px; border:1px solid var(--line); border-radius:12px; background:#fff; }
.ar-chart h2 { margin:0; color:var(--forest); font-size:17px; line-height:1.25; }
.ar-chart p { margin:5px 0 10px; color:var(--muted); font-size:13px; line-height:1.5; }
.ar-chart-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; }
.ar-chart-wrap { position:relative; height:330px; }
.ar-hint { min-height:20px; margin:8px 0!important; color:var(--muted); font-size:12px!important; }
.ar-emotion-search { display:grid; gap:6px; margin:11px 0 7px; color:var(--forest); font-size:13px; font-weight:750; }
.ar-emotion-search input { width:100%; min-height:42px; padding:8px 10px; border:1px solid #9AADA3; border-radius:8px; background:#fff; color:var(--text); font:inherit; font-size:14px; }
.ar-selector { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:5px; max-height:220px; overflow:auto; overscroll-behavior:contain; padding:6px; border:1px solid var(--line); border-radius:9px; }
.ar-selector label { display:flex; align-items:center; gap:8px; min-height:36px; padding:5px 7px; border-radius:7px; color:var(--text); font-size:13px; cursor:pointer; }
.ar-selector label[hidden],.ar-unified-bar[hidden] { display:none; }
.ar-selector input { width:17px; height:17px; flex:none; accent-color:var(--emerald); }
.ar-live-note { min-height:20px; margin:6px 0 0; color:var(--muted); font-size:12px; }
.ar-chart-data { margin-top:12px; border-top:1px solid var(--line); }
.ar-chart-data summary,.ar-methodology summary { min-height:44px; display:flex; align-items:center; color:var(--forest); font-size:13px; font-weight:750; cursor:pointer; }
.ar-table-scroll { overflow-x:auto; overscroll-behavior-inline:contain; }
.ar-data-table { width:100%; border-collapse:collapse; color:#304D40; font-size:12px; text-align:start; }
.ar-data-table th,.ar-data-table td { padding:8px 9px; border-bottom:1px solid var(--line); white-space:nowrap; }
.ar-data-table th { color:#406052; font-weight:750; }
.ar-data-table caption { padding:4px 0 9px; color:var(--muted); text-align:start; }
.ar-bars { display:grid; gap:7px; }
.ar-unified-bar { display:grid; gap:5px; padding:9px 10px; border:1px solid var(--line); border-radius:9px; background:#fff; }
.ar-bar-head { display:flex; align-items:center; justify-content:space-between; gap:10px; color:var(--text); font-size:13px; }
.ar-bar-head strong { min-width:0; overflow-wrap:anywhere; color:var(--forest); }
.ar-bar-value { flex:none; color:var(--forest); font-weight:800; font-variant-numeric:tabular-nums; }
.ar-bar-track { height:7px; overflow:hidden; border-radius:999px; background:#edf2ee; }
.ar-bar-track span { display:block; height:100%; border-radius:inherit; }
.ar-state { color:var(--muted); font-size:12px; }
.ar-state.withheld { color:#80520E; }
.ar-data-state { margin:8px 0; padding:12px; border:1px solid var(--line); border-radius:9px; background:var(--ivory); color:var(--muted); font-size:13px; line-height:1.5; }
.ar-data-state strong { display:block; color:var(--forest); }
.ar-methodology { padding:12px 14px; border:1px solid var(--line); border-radius:11px; background:#fff; }
.ar-methodology p,.ar-methodology li { color:var(--muted); font-size:13px; line-height:1.55; }
.ar-methodology ul { padding-inline-start:22px; }
.ar-native-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:7px; margin:8px 0; }
.ar-native-row { padding:8px 10px; border:1px solid var(--line); border-radius:8px; background:var(--ivory); color:var(--forest); font-size:12px; }
.ar-native-details { margin-top:8px; }
.ar-native-details summary { min-height:42px; display:flex; align-items:center; color:var(--forest); font-size:13px; font-weight:750; cursor:pointer; }
.ar-risk-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:9px; }
.ar-risk { padding:14px; border:1px solid var(--line); border-top:3px solid #2F8767; border-radius:11px; background:#fff; }
.ar-risk span { color:var(--muted); font-size:12px; letter-spacing:.04em; text-transform:uppercase; }
.ar-risk strong { display:block; margin-top:7px; color:var(--forest); font-size:24px; line-height:1.15; font-variant-numeric:tabular-nums; }
.ar-risk p { margin:5px 0 0; color:var(--muted); font-size:12px; }
.ar-empty { padding:26px 18px; border:1px solid var(--line); border-radius:11px; background:#fff; color:var(--muted); text-align:center; font-size:13px; }
.ar-empty strong { display:block; margin-bottom:5px; color:var(--forest); font-size:15px; }
.ar-engagement-chart { max-width:960px; }
.ar-engagement-chart .ar-chart-wrap { height:300px; }
.ar-panel[hidden] { display:none!important; }
@media (hover:hover) {
    .ar-tab:hover { background:var(--ivory); color:var(--forest); }
    .ar-selector label:hover { background:var(--ivory); }
    .ar-filter-toolbar a:hover { background:var(--ivory); }
}
@media (max-width:950px) {
    .ar-unified-grid { grid-template-columns:1fr; }
    .ar-filter-toolbar { grid-template-columns:repeat(2,minmax(0,1fr)); }
}
@media (max-width:620px) {
    .admin-reports { padding:16px 14px 30px; }
    .ar-head { align-items:flex-start; flex-direction:column; gap:12px; }
    .ar-scope { width:100%; }
    .ar-tabs { display:grid; grid-template-columns:1fr; }
    .ar-tab { justify-content:flex-start; min-height:44px; }
    .ar-filter-toolbar { grid-template-columns:1fr; }
    .ar-filter-toolbar :is(button,a) { width:100%; }
    .ar-intro { flex-direction:column; }
    .ar-unified-chart .ar-chart-wrap { height:270px; }
    .ar-selector { grid-template-columns:1fr; max-height:190px; }
    .ar-chart-head { align-items:flex-start; }
}
</style>

@php
    $nativeMethodologyLabels = array_values(array_filter((array) config('emotion_taxonomy.goemotions.labels', []), 'is_string'));
    $nativeMethodologyLabels = array_values(array_filter((array) config('emotion_taxonomy.goemotions.labels', []), 'is_string'));
    $maxUnifiedCount = max(1, (int) $unified_distribution->where('state', 'count')->max('count'));
    $reportPeriodText = 'Last '.$categoryPeriod.' days';
@endphp
<div class="admin-reports">
    <header class="ar-head">
        <div>
            <span class="ar-eyebrow">Wellbeing intelligence</span>
            <h1>Analytics &amp; reports</h1>
            <p>Consent-scoped, non-diagnostic emotional analytics. Reports contain no private conversation text or student identities.</p>
        </div>
        <aside class="ar-scope">
            <strong>Current reporting scope</strong>
            <span>Aggregated, privacy-protected data</span>
        </aside>
    </header>

    <p class="ar-taxonomy-note" role="note"><strong>Reading these reports:</strong> 0 is a true zero; Withheld is suppressed for privacy; Unavailable means source data is absent; Abstained means no accepted primary classification. The {{ $reportPrivacyMinimum }}-distinct-student minimum and complementary suppression remain in effect.</p>

    <nav class="ar-tabs" aria-label="Report sections">
        <button type="button" class="ar-tab active" data-report-tab="emotional" aria-controls="report-emotional" aria-pressed="true">
            <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 3a9 9 0 109 9h-9V3zm4 0v5h5a9 9 0 00-5-5z"/></svg>Emotional Analytics
        </button>
        <button type="button" class="ar-tab" data-report-tab="guidance" aria-controls="report-guidance" aria-pressed="false">
            <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3m0 4h.01M10.3 4.4L2.9 17.2A2 2 0 004.6 20h14.8a2 2 0 001.7-2.8L13.7 4.4a2 2 0 00-3.4 0z"/></svg>Guidance Operations
        </button>
        <button type="button" class="ar-tab" data-report-tab="engagement" aria-controls="report-engagement" aria-pressed="false">
            <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8"/></svg>Engagement
        </button>
    </nav>

    <section id="report-emotional" class="ar-panel active" data-report-panel="emotional" aria-labelledby="report-emotional-heading">
        <div class="ar-report-stack">
            <div class="ar-intro">
                <div>
                    <strong id="report-emotional-heading">Unified emotional analytics</strong>
                    <p>One accepted primary classification per eligible interaction, using the same unified dataset and taxonomy as the Admin Dashboard.</p>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                    <span class="ar-pill">{{ $reportPeriodText }} · {{ $unified_granularity }}</span>
                    @if($demoModeAvailable)
                        <a class="ar-chart-label" href="{{ route('admin.reports', $demoMode ? ['period' => $categoryPeriod] : ['period' => $categoryPeriod, 'demo' => 1]) }}">
                            {{ $demoMode ? 'Exit demonstration mode' : 'Open synthetic demo' }}
                        </a>
                    @endif
                </div>
            </div>

            @if($demoMode)
                <p class="ar-data-state" role="note">Synthetic demonstration data — not actual student emotional records. Not institutional approval.</p>
            @endif

            <form method="get" action="{{ route('admin.reports') }}" class="ar-filter-toolbar" aria-label="Emotional analytics filters">
                @if($demoMode)
                    <input type="hidden" name="demo" value="1">
                @endif
                <label class="ar-filter-field" for="report-period">Reporting period
                    <select id="report-period" name="period">
                        @foreach(['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) $categoryPeriod === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="ar-filter-field" for="report-source">Classification source
                    <select id="report-source" name="source">
                        @foreach(['all' => 'All sources', 'legacy_six_class' => 'Legacy six-class', 'canonical' => 'Canonical', 'hybrid' => 'Hybrid', 'goemotions_native' => 'Native GoEmotions', 'other' => 'Other / fallback'] as $value => $label)
                            <option value="{{ $value }}" @selected($classificationSource === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                @if($hasGoLanguageColumn)
                    <label class="ar-filter-field" for="report-language">Language
                        <select id="report-language" name="language">
                            @foreach(['all' => 'All languages', 'english' => 'English', 'filipino' => 'Filipino', 'taglish' => 'Taglish', 'unknown' => 'Unknown'] as $value => $label)
                                <option value="{{ $value }}" @selected($goemotionsLanguage === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <button type="submit">Apply filters</button>
                <a href="{{ route('admin.reports', $demoMode ? ['demo' => 1] : []) }}">Reset filters</a>
            </form>
            <p class="ar-report-note">Filters apply only to Emotional Analytics. No export route is available for this report. Source and language partitions are conservatively suppressed across supported periods to prevent differencing.</p>

            <div class="ar-unified-grid">
                <article class="ar-chart">
                    <div class="ar-chart-head">
                        <div><h2>Emotional Trends</h2><p>{{ $unified_granularity }} primary-classification counts; withheld and unavailable intervals remain gaps.</p></div>
                        <span class="ar-chart-label">{{ $reportPeriodText }}</span>
                    </div>
                    <div class="ar-chart-wrap">
                        <canvas id="unifiedEmotionTrendsChart" role="img" aria-label="Unified emotional trends. Exact publishable values and withheld states appear in the accessible data table."></canvas>
                    </div>
                    <p id="unified-chart-status" class="ar-hint" role="status">{{ $unified_chart_initial_message }}</p>
                    <label class="ar-emotion-search" for="unified-emotion-search">Search 48 emotions
                        <input id="unified-emotion-search" type="search" autocomplete="off" placeholder="Search emotions">
                    </label>
                    <div class="ar-selector" aria-label="Choose up to five emotions to compare">
                        @foreach($unified_catalog as $item)
                            <label data-emotion-option data-search-text="{{ strtolower($item['display_name'].' '.$item['category_key']) }}">
                                <input type="checkbox" value="{{ $item['key'] }}" data-unified-series @checked($unified_default_keys->contains($item['key']))>
                                <span>{{ $item['display_name'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p id="unified-selector-status" class="ar-live-note" role="status" aria-live="polite">Select up to five emotions.</p>
                    <details class="ar-chart-data" data-chart-resize>
                        <summary>View trend data table</summary>
                        <div class="ar-table-scroll" role="region" aria-label="Unified emotion trend data; scroll horizontally" tabindex="0">
                            <table class="ar-data-table">
                                <caption>{{ $unified_granularity }} unified counts. Withheld values are not zero.</caption>
                                <thead><tr><th scope="col">Emotion</th>@foreach($unified_dates as $date)<th scope="col">{{ $date }}</th>@endforeach</tr></thead>
                                <tbody>
                                    @foreach($unified_catalog as $item)
                                        <tr>
                                            <th scope="row">{{ $item['display_name'] }}</th>
                                            @foreach($unified_dates as $index => $date)
                                                @php
                                                    $state = $unified_trend_states->get($item['key'], collect())->get($index, 'unavailable');
                                                    $value = $unified_trends->get($item['key'], collect())->get($index);
                                                @endphp
                                                <td>{{ in_array($state, ['count', 'zero'], true) ? number_format((int) $value) : ($state === 'withheld' ? 'Withheld' : ($state === 'abstained' ? 'Abstained' : 'Unavailable')) }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                </article>

                <article class="ar-chart">
                    <div class="ar-chart-head"><div><h2>Emotion Distribution</h2><p>All 48 unified reporting items; bars compare only visible counts.</p></div><span class="ar-chart-label">{{ $reportPeriodText }}</span></div>
                    @if($unified_distribution_empty_state !== null)
                        <div class="ar-data-state" role="status">
                            <strong>{{ $unified_distribution_empty_state === 'withheld' ? 'Values withheld' : ($unified_distribution_empty_state === 'zero' ? 'No classified interactions' : 'Classifications unavailable') }}</strong>
                            <span>{{ $unified_distribution_empty_state === 'withheld' ? 'No publishable values are available for this filtered scope.' : 'The selected scope has no publishable unified classifications.' }}</span>
                        </div>
                    @endif
                    <div class="ar-bars" aria-label="Most frequent publishable emotions">
                        @forelse($unified_distribution_compact as $item)
                            <div class="ar-unified-bar">
                                <div class="ar-bar-head"><strong>{{ $item['display_name'] }}</strong><span class="ar-bar-value">{{ $item['state'] === 'zero' ? '0' : number_format((int) $item['count']) }}</span></div>
                                <div class="ar-bar-track" aria-hidden="true"><span style="width:{{ round(100 * (int) $item['count'] / $maxUnifiedCount, 1) }}%;background:{{ $item['chart_color'] }}"></span></div>
                                <span class="ar-state">{{ $item['state'] === 'count' ? 'Publishable count' : 'Zero' }}</span>
                            </div>
                        @empty
                            <p class="ar-report-note">No publishable positive counts to display.</p>
                        @endforelse
                    </div>
                    <label class="ar-emotion-search" for="unified-distribution-search">Search distribution
                        <input id="unified-distribution-search" type="search" autocomplete="off" placeholder="Search all 48 items">
                    </label>
                    <p id="unified-distribution-status" class="ar-live-note" role="status" aria-live="polite">All 48 reporting items are available below.</p>
                    <details class="ar-chart-data" data-chart-resize>
                        <summary>Browse all 48 emotions</summary>
                        <div id="unifiedDistributionList" class="ar-bars">
                            @foreach($unified_distribution as $item)
                                @php
                                    $stateLabel = match ($item['state']) {
                                        'count' => number_format((int) $item['count']),
                                        'zero' => '0',
                                        'withheld' => 'Withheld',
                                        'abstained' => 'Abstained',
                                        default => 'Unavailable',
                                    };
                                @endphp
                                <div class="ar-unified-bar" data-unified-dist-row data-search-text="{{ strtolower($item['display_name'].' '.$item['category_key']) }}">
                                    <div class="ar-bar-head"><strong>{{ $item['display_name'] }}</strong><span class="ar-bar-value">{{ $stateLabel }}</span></div>
                                    @if($item['state'] === 'count' && (int) $item['count'] > 0)
                                        <div class="ar-bar-track" aria-hidden="true"><span style="width:{{ round(100 * (int) $item['count'] / $maxUnifiedCount, 1) }}%;background:{{ $item['chart_color'] }}"></span></div>
                                    @endif
                                    <span class="ar-state {{ $item['state'] }}">{{ ucfirst($item['state']) }}{{ $item['state'] === 'withheld' ? ' for privacy' : '' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </details>
                </article>
            </div>

            <details class="ar-methodology">
                <summary>Classification Sources and Methodology</summary>
                <p>The main reports use one accepted primary classification per eligible interaction with deterministic source precedence. Historical six-class, canonical, accepted hybrid, native GoEmotions, and validated category-level fallbacks remain in scope. Original labels and evidence provenance remain stored; duplicate labels do not create duplicate primary counts.</p>
                <ul>
                    <li><strong>Legacy six-class:</strong> sadness, joy, anxiety, anger, neutral, and grief; used only when higher-precedence eligible classification evidence is absent.</li>
                    <li><strong>Canonical:</strong> detailed labels and validated category-level fallbacks from MAGIREM's existing taxonomy.</li>
                    <li><strong>Hybrid:</strong> accepted hybrid primary labels; secondary model cues are not counted as additional primary emotions.</li>
                    <li><strong>GoEmotions:</strong> native multilabel outputs are separate research measurements and are not equivalent to unified one-primary-per-interaction counts.</li>
                </ul>
                <p>Stored provenance distinguishes the trained classifier, canonical detailed labels, hybrid primary overrides, native GoEmotions outputs, category-level fallbacks, and student-provided evidence. Gemma shadow outputs remain subject to the existing explicit Admin gate.</p>
                <details class="ar-native-details">
                    <summary>Native GoEmotions labels and statistics ({{ count($nativeMethodologyLabels) }})</summary>
                    @if(! $hasGoEmotionsMetadata || $goemotionSummary === null)
                        <p>Native GoEmotions coverage is unavailable because this database does not include its status and label fields.</p>
                        <div class="ar-native-grid">
                            @foreach($nativeMethodologyLabels as $label)
                                <div class="ar-native-row"><strong>{{ ucfirst(str_replace('_', ' ', $label)) }}</strong></div>
                            @endforeach
                        </div>
                    @else
                        <p>Coverage distinguishes accepted outputs, abstentions, errors, and unavailable or restricted results. Counts are interaction records; the minimum is based on distinct students. These statuses are not converted into emotion labels.</p>
                        <div class="ar-native-grid">
                            @foreach($goemotionSummary['coverage'] as $item)
                                <div class="ar-native-row">
                                    <div class="ar-native-row-head"><strong>{{ $item['label'] === 'unavailable' ? 'Unavailable / restricted' : ucfirst($item['label']) }}</strong><span>{{ $item['suppressed'] ? 'Withheld' : number_format((int) $item['count']) }}</span></div>
                                </div>
                            @endforeach
                        </div>
                        <p>Native multilabel occurrence counts may include multiple labels per interaction and must not be interpreted as unified primary-classification counts.</p>
                        <div class="ar-native-grid">
                            @foreach($goemotionSummary['native'] as $item)
                                <div class="ar-native-row">
                                    <div class="ar-native-row-head"><strong>{{ ucfirst(str_replace('_', ' ', $item['label'])) }}</strong><span>{{ $item['suppressed'] ? 'Withheld' : number_format((int) $item['count']) }}</span></div>
                                </div>
                            @endforeach
                        </div>
                        <details class="ar-native-details">
                            <summary>Highest-scoring native label per accepted output</summary>
                            <p>This mutually exclusive top-label mix is still a native model measurement, not the unified MAGIREM primary distribution.</p>
                            <div class="ar-native-grid">
                                @foreach($goemotionSummary['top'] as $item)
                                    <div class="ar-native-row"><div class="ar-native-row-head"><strong>{{ ucfirst(str_replace('_', ' ', $item['label'])) }}</strong><span>{{ $item['suppressed'] ? 'Withheld' : number_format((int) $item['count']) }}</span></div></div>
                                @endforeach
                            </div>
                        </details>
                        <details class="ar-native-details">
                            <summary>Secondary native label occurrences</summary>
                            <p>Secondary labels may overlap across interactions. Each label is independently privacy-filtered.</p>
                            <div class="ar-native-grid">
                                @foreach($goemotionSummary['secondary'] as $item)
                                    <div class="ar-native-row"><div class="ar-native-row-head"><strong>{{ ucfirst(str_replace('_', ' ', $item['label'])) }}</strong><span>{{ $item['suppressed'] ? 'Withheld' : number_format((int) $item['count']) }}</span></div></div>
                                @endforeach
                            </div>
                        </details>
                        <details class="ar-native-details">
                            <summary>Original six-class base outputs</summary>
                            <p>Original base labels retain their stored model provenance and remain separate from unified primary results.</p>
                            <div class="ar-native-grid">
                                @foreach($goemotionSummary['base'] as $item)
                                    <div class="ar-native-row"><div class="ar-native-row-head"><strong>{{ ucfirst($item['label']) }}</strong><span>{{ $item['suppressed'] ? 'Withheld' : number_format((int) $item['count']) }}</span></div></div>
                                @endforeach
                            </div>
                        </details>
                        <p>Language compatibility, evidence source, and hybrid provenance remain in stored metadata; they are not added to the unified classification denominator.</p>
                    @endif
                </details>
                <details class="ar-native-details">
                    <summary>Canonical taxonomy and category-level fallbacks</summary>
                    <div class="ar-native-grid">
                        @foreach($taxonomy->categories() as $category)
                            <div class="ar-native-row"><strong>{{ $category['label'] }}</strong></div>
                        @endforeach
                    </div>
                    <p>Taxonomy categories, detailed labels, and category-level fallback records retain their original classification provenance. Classification coverage is not presented as a native-only measurement.</p>
                </details>
                <p>Unavailable metadata and abstentions are not converted into zero-valued classifications. Trend gaps do not connect across withheld or unavailable intervals.</p>
            </details>
        </div>
    </section>

    <section id="report-guidance" class="ar-panel" data-report-panel="guidance" aria-labelledby="report-guidance-heading" hidden>
        <div class="ar-report-stack">
            <div class="ar-intro"><div><strong id="report-guidance-heading">Guidance Operations</strong><p>Aggregate appointment status only. Private counseling content, reasons, notes, names, and case-specific safety details are excluded.</p></div><span class="ar-pill">{{ $reportPeriodText }}</span></div>
            @if($appointmentStatusStats->isNotEmpty())
                <div class="ar-risk-grid">
                    @foreach($appointmentStatusStats as $status)
                        <article class="ar-risk"><span>{{ str_replace('_', ' ', ucfirst($status['status'])) }}</span><strong>{{ number_format((int) $status['count']) }}</strong><p>appointment records in this reporting period</p></article>
                    @endforeach
                </div>
            @else
                <div class="ar-empty"><strong>No appointment operations recorded</strong>No appointment status counts are available.</div>
            @endif
        </div>
    </section>

    <section id="report-engagement" class="ar-panel" data-report-panel="engagement" aria-labelledby="report-engagement-heading" hidden>
        <div class="ar-report-stack">
            <div class="ar-intro"><div><strong id="report-engagement-heading">Engagement</strong><p>Six-month AI interaction activity is interaction volume, not emotional classification frequency. Counts are consent-scoped and small groups remain withheld.</p></div><span class="ar-pill">Last 6 months</span></div>
            <article class="ar-chart ar-engagement-chart">
                <div class="ar-chart-head"><div><h2>AI interaction activity</h2><p>Monthly aggregate interaction records among students currently eligible for analytics.</p></div><span class="ar-chart-label">6 months</span></div>
                <div class="ar-chart-wrap"><canvas id="monthlyTrendChart" role="img" aria-label="Consent-scoped AI interaction activity during the last six months. Withheld months are gaps."></canvas></div>
                <details class="ar-chart-data"><summary>View interaction data table</summary><div class="ar-table-scroll"><table class="ar-data-table"><caption>Monthly AI interactions. Withheld values are not zero.</caption><thead><tr><th scope="col">Month</th><th scope="col">Interactions</th></tr></thead><tbody>@foreach($monthlyLabels as $index => $month)<tr><th scope="row">{{ $month }}</th><td>{{ $monthlyData[$index] === null ? 'Withheld' : number_format($monthlyData[$index]) }}</td></tr>@endforeach</tbody></table></div></details>
            </article>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const reportTabs = Array.from(document.querySelectorAll('[data-report-tab]'));
    const reportPanels = Array.from(document.querySelectorAll('[data-report-panel]'));
    const charts = [];
    function openReportTab(name) {
        reportTabs.forEach(function (button) {
            const active = button.dataset.reportTab === name;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
        });
        reportPanels.forEach(function (panel) {
            const active = panel.dataset.reportPanel === name;
            panel.classList.toggle('active', active);
            panel.hidden = !active;
        });
        requestAnimationFrame(function () {
            charts.forEach(function (chart) { if (chart && chart.resize) chart.resize(); });
        });
    }
    reportTabs.forEach(function (button) {
        button.addEventListener('click', function () { openReportTab(button.dataset.reportTab); });
    });

    const emotionSearch = document.getElementById('unified-emotion-search');
    const emotionOptions = Array.from(document.querySelectorAll('[data-emotion-option]'));
    const selectorStatus = document.getElementById('unified-selector-status');
    const selectorInputs = emotionOptions.map(function (label) { return label.querySelector('[data-unified-series]'); });
    const distributionSearch = document.getElementById('unified-distribution-search');
    const distributionRows = Array.from(document.querySelectorAll('[data-unified-dist-row]'));
    const distributionStatus = document.getElementById('unified-distribution-status');

    emotionSearch?.addEventListener('input', function () {
        const query = emotionSearch.value.trim().toLowerCase();
        let visibleCount = 0;
        emotionOptions.forEach(function (label) {
            const visible = !query || label.dataset.searchText.includes(query);
            label.hidden = !visible;
            if (visible) visibleCount++;
        });
        if (selectorStatus) selectorStatus.textContent = visibleCount + ' of 48 emotions shown. Select up to five.';
    });
    distributionSearch?.addEventListener('input', function () {
        const query = distributionSearch.value.trim().toLowerCase();
        let visibleCount = 0;
        distributionRows.forEach(function (row) {
            const visible = !query || row.dataset.searchText.includes(query);
            row.hidden = !visible;
            if (visible) visibleCount++;
        });
        if (distributionStatus) distributionStatus.textContent = visibleCount + ' of 48 reporting items shown.';
        if (query) {
            const disclosure = distributionSearch.closest('article')?.querySelector('.ar-unified-details');
            if (disclosure) disclosure.open = true;
        }
    });

    const chartCanvas = document.getElementById('unifiedEmotionTrendsChart');
    if (typeof Chart !== 'undefined' && chartCanvas) {
        Chart.defaults.color = '#526D60';
        Chart.defaults.borderColor = 'rgba(16,63,50,.08)';
        Chart.defaults.font.family = 'Inter, sans-serif';
        Chart.defaults.font.size = 12;
        const trendLabels = @json($unified_dates->all());
        const trendDatasets = [
            @foreach($unified_catalog as $item)
                {
                    key: @json($item['key']),
                    label: @json($item['display_name']),
                    type: 'line',
                    data: @json($unified_trends->get($item['key'], collect())->all()),
                    states: @json($unified_trend_states->get($item['key'], collect())->all()),
                    publishablePointCount: @json($unified_trend_render_metadata->get($item['key'], [])['publishable_point_count'] ?? 0),
                    hasDrawableLine: @json($unified_trend_render_metadata->get($item['key'], [])['has_drawable_line'] ?? false),
                    hasAdjacentDrawableSegment: @json($unified_trend_render_metadata->get($item['key'], [])['has_adjacent_drawable_segment'] ?? false),
                    borderColor: @json($item['chart_color']),
                    backgroundColor: @json($item['chart_color']),
                    hidden: !@json($unified_default_keys->contains($item['key'])),
                    showLine: @json($unified_trend_render_metadata->get($item['key'], [])['has_drawable_line'] ?? false),
                    tension: 0.18,
                    spanGaps: false,
                    fill: false,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    pointHitRadius: 12
                },
            @endforeach
        ];
        trendDatasets.forEach(function (dataset) {
            const rawValues = Array.isArray(dataset.data) ? dataset.data : [];
            const rawStates = Array.isArray(dataset.states) ? dataset.states : [];
            const points = trendLabels.map(function (_, pointIndex) {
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
            dataset.data = points.map(function (point) { return point.value; });
            dataset.states = points.map(function (point) { return point.state; });
            const pointCount = points.filter(function (point) {
                return point.value !== null && (point.state === 'count' || point.state === 'zero');
            }).length;
            const hasAdjacentSegment = points.some(function (point, pointIndex) {
                return pointIndex > 0
                    && point.value !== null
                    && points[pointIndex - 1].value !== null
                    && (point.state === 'count' || point.state === 'zero')
                    && ['count', 'zero'].includes(points[pointIndex - 1].state);
            });
            dataset.publishablePointCount = pointCount;
            dataset.hasDrawableLine = dataset.hasDrawableLine === true && pointCount >= 2;
            dataset.hasAdjacentDrawableSegment = dataset.hasAdjacentDrawableSegment === true && hasAdjacentSegment;
            dataset.showLine = dataset.hasDrawableLine;
        });
        const trendChart = new Chart(chartCanvas, {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: trendDatasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 350 },
                interaction: { mode: 'nearest', intersect: false },
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            padding: 12,
                            filter: function (item, chartData) {
                                return chartData.datasets[item.datasetIndex]?.hidden !== true;
                            }
                        },
                        onClick: function () {}
                    },
                    tooltip: {
                        backgroundColor: '#103F32',
                        callbacks: {
                            title: function (context) {
                                return context[0]?.label || '';
                            },
                            label: function (context) {
                                const state = context.dataset.states[context.dataIndex];
                                if (state === 'withheld') return context.dataset.label + ': Withheld for privacy';
                                if (state === 'unavailable') return context.dataset.label + ': Unavailable';
                                if (state === 'abstained') return context.dataset.label + ': Abstained';
                                const value = context.parsed.y;
                                return context.dataset.label + ': ' + (Number.isFinite(value) ? value.toLocaleString() + ' interactions' : 'No publishable value');
                            }
                        }
                    }
                },
                scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(16,63,50,.07)' } } }
            }
        });
        charts.push(trendChart);
        const trendStatus = document.getElementById('unified-chart-status');
        function updateTrendStatus() {
            if (!trendStatus) return;
            const selectedDatasets = trendChart.data.datasets.filter(function (_, index) {
                return trendChart.isDatasetVisible(index);
            });
            const pointCount = selectedDatasets.reduce(function (total, dataset) {
                return total + dataset.publishablePointCount;
            }, 0);
            const hasAdjacentSegment = selectedDatasets.some(function (dataset) {
                return dataset.hasAdjacentDrawableSegment;
            });
            const states = selectedDatasets.flatMap(function (dataset) { return dataset.states; });
            let message = '';

            if (pointCount === 0) {
                message = 'No publishable trend points are available for the selected scope.';
            } else if (!hasAdjacentSegment) {
                if (pointCount === 1) {
                    message = 'Only one publishable interval is available, so no continuous line can be drawn.';
                } else if (selectedDatasets.every(function (dataset) { return dataset.publishablePointCount < 2; })) {
                    message = 'Each selected emotion has fewer than two publishable intervals; points are shown without connecting lines.';
                } else {
                    message = 'Publishable points are separated by withheld or unavailable intervals; lines do not cross these gaps.';
                }
            } else {
                const notices = [];
                if (selectedDatasets.some(function (dataset) { return dataset.publishablePointCount === 1; })) {
                    notices.push('Some selected emotions have only one publishable interval; their points are shown without a line.');
                }
                if (states.includes('withheld') || states.includes('unavailable') || states.includes('abstained')) {
                    notices.push('Withheld and unavailable intervals remain gaps; lines do not cross them.');
                }
                if (!selectedDatasets.some(function (dataset) {
                    return dataset.data.some(function (value) { return value !== null && value > 0; });
                })) {
                    notices.push('No occurrences were recorded; publishable zero intervals are shown.');
                }
                message = notices.join(' ');
            }

            trendStatus.textContent = message;
            trendStatus.hidden = message === '';
        }
        updateTrendStatus();
        function updateSelectedSeries(changedInput) {
            const selected = selectorInputs.filter(function (input) { return input.checked; });
            if (selected.length > 5) {
                changedInput.checked = false;
                if (selectorStatus) selectorStatus.textContent = 'Choose no more than five emotions.';
                return;
            }
            trendChart.data.datasets.forEach(function (dataset, index) {
                const input = selectorInputs.find(function (item) { return item.value === dataset.key; });
                const visible = Boolean(input && input.checked);
                dataset.hidden = !visible;
                trendChart.setDatasetVisibility(index, visible);
            });
            trendChart.update('none');
            if (selectorStatus) selectorStatus.textContent = selected.length + ' of 5 emotions selected.';
            updateTrendStatus();
        }
        selectorInputs.forEach(function (input) {
            input.addEventListener('change', function () { updateSelectedSeries(input); });
        });
    } else if (chartCanvas) {
        const message = document.createElement('p');
        message.className = 'ar-report-note';
        message.setAttribute('role', 'status');
        message.textContent = 'The trend chart could not load. The accessible data table remains available.';
        chartCanvas.replaceWith(message);
    }
    const monthlyCanvas = document.getElementById('monthlyTrendChart');
    if (typeof Chart !== 'undefined' && monthlyCanvas) {
        charts.push(new Chart(monthlyCanvas, {
            type: 'bar',
            data: { labels: @json($monthlyLabels), datasets: [{ label: 'AI interactions', data: @json($monthlyData), backgroundColor: 'rgba(35,107,85,.68)', hoverBackgroundColor: '#174F3F', borderColor: '#236B55', borderWidth: 1, borderRadius: 7, borderSkipped: false, maxBarThickness: 54 }] },
            options: { responsive: true, maintainAspectRatio: false, animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 350 }, plugins: { legend: { display: false }, tooltip: { backgroundColor: '#103F32' } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(16,63,50,.07)' } } } }
        }));
    } else if (monthlyCanvas) {
        const message = document.createElement('p');
        message.className = 'ar-report-note';
        message.setAttribute('role', 'status');
        message.textContent = 'The activity chart could not load. The accessible data table remains available.';
        monthlyCanvas.replaceWith(message);
    }
    document.querySelectorAll('[data-chart-resize]').forEach(function (details) {
        details.addEventListener('toggle', function () {
            if (details.open) requestAnimationFrame(function () {
                charts.forEach(function (chart) { if (chart && chart.resize) chart.resize(); });
            });
        });
    });
});
</script>
@endsection
