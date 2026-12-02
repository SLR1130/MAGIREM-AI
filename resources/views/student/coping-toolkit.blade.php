@extends('layouts.app')

@section('title', 'Coping Toolkit - MAGIREM AI')

@push('head')
    @vite(['resources/css/coping-toolkit-experience.css', 'resources/js/coping-toolkit-runner.js'])
@endpush

@section('content')
@php
    $categoryLabel = fn ($category) => ucwords(str_replace(['-', '_'], ' ', (string) $category));
    $activityContent = [
        '4-7-8 breathing' => [
            'description' => 'A paced breathing option with a pause you can skip or shorten.',
            'instructions' => 'Breathe in gently for 4 counts, pause for up to 7 only if comfortable, then breathe out for up to 8. You do not need to reach a number. Return to normal breathing or stop if uncomfortable.',
        ],
        'box breathing' => [
            'description' => 'A steady breathing rhythm with optional pauses.',
            'instructions' => 'Try an even, comfortable inhale and exhale. Pause only if it feels comfortable. You can skip either pause, breathe normally, or stop at any time.',
        ],
        'deep belly breathing' => [
            'description' => 'A gentle breathing practice without forcing deeper or slower breaths.',
            'instructions' => 'If comfortable, rest a hand on your abdomen and notice an ordinary breath. Let the breath stay easy; there is no need to breathe deeply or change your pace. Stop if uncomfortable.',
        ],
        'body scan meditation' => [
            'description' => 'Notice ordinary sensations in different areas without needing to change them.',
            'instructions' => 'Stay seated or choose another comfortable position. Notice one area at a time, without judging or trying to change a sensation. Skip any area or stop whenever you choose.',
        ],
        'mindful observation' => [
            'description' => 'Use a nearby object as a gentle focus for noticing details.',
            'instructions' => 'Choose an object that is comfortable to look at. Notice its color, shape, edges, or the way light falls on it. Looking is enough; you do not need to touch or describe it.',
        ],
        '5-minute meditation' => [
            'description' => 'A short attention practice with no goal to clear your mind.',
            'instructions' => 'Settle in a comfortable position, with your eyes open or closed. Notice ordinary breathing. When attention wanders, gently notice that and return if you want. Stop whenever you choose.',
        ],
        '5-4-3-2-1 grounding' => [
            'description' => 'A sensory check-in with optional steps you can skip.',
            'instructions' => 'Notice 5 things you see, 4 things you feel, 3 sounds, 2 scents if comfortable, and 1 taste if comfortable. You can skip smell or taste, or stop at any point.',
        ],
        'grounding technique (5-4-3-2-1)' => [
            'description' => 'A sensory check-in with optional steps you can skip.',
            'instructions' => 'Notice 5 things you see, 4 things you feel, 3 sounds, 2 scents if comfortable, and 1 taste if comfortable. You can skip smell or taste, or stop at any point.',
        ],
        'feet on ground' => [
            'description' => 'Notice the support beneath your feet without pressing hard.',
            'instructions' => 'Stay seated or standing, as you prefer. Notice where your feet meet the floor. If comfortable, gently press and release; there is no need to push. Stop if any movement feels uncomfortable.',
        ],
        'cold water splash' => [
            'description' => 'An optional cool-water sensory cue, with a gentler alternative.',
            'instructions' => 'If it feels comfortable and safe for you, use mildly cool water on your hands. Do not use ice or extreme temperatures. Stop if uncomfortable, or choose the feet-on-ground practice instead.',
        ],
        'progressive muscle relaxation' => [
            'description' => 'Notice and release tension, with tensing always optional.',
            'instructions' => 'Move through one area at a time. Gently tense only if comfortable, then release; release-only is also available. Do not tense a painful area or hold your breath. Stop if anything hurts.',
        ],
        'journaling' => [
            'description' => 'Write privately in this page if reflection feels useful.',
            'instructions' => 'Write a few words or leave the space blank. You do not need to share or solve anything. Stop if writing feels overwhelming. Your words are not saved or sent.',
        ],
        'expressive journaling' => [
            'description' => 'Write privately in this page if reflection feels useful.',
            'instructions' => 'Write a few words or leave the space blank. You do not need to share or solve anything. Stop if writing feels overwhelming. Your words are not saved or sent.',
        ],
        'take a walk' => [
            'description' => 'Choose comfortable, accessible movement without a speed or distance goal.',
            'instructions' => 'If it feels safe and comfortable, choose a short walk or another gentle movement. You can stay seated, change the activity, or stop at any time. There is no required pace or distance.',
        ],
        'physical activity' => [
            'description' => 'Choose comfortable, accessible movement without a speed or distance goal.',
            'instructions' => 'Choose a movement that suits your circumstances, including a seated option. There is no required pace or distance. Adjust or stop whenever you choose.',
        ],
        'cognitive reframing' => [
            'description' => 'Look for a fair alternative thought without forcing a positive answer.',
            'instructions' => 'If useful, note a thought and consider what supports it, what may be missing, and one fair alternative. You do not need to reach a positive conclusion or write anything down.',
        ],
    ];
    $activityCopy = function ($activity) use ($activityContent) {
        $name = mb_strtolower(trim((string) data_get($activity, 'name', '')), 'UTF-8');
        return $activityContent[$name] ?? [
            'description' => (string) (data_get($activity, 'description') ?: 'A guided wellness practice from the MAGIREM AI toolkit.'),
            'instructions' => trim((string) data_get($activity, 'instructions', '')),
        ];
    };
    $activityTutorial = function ($activity) {
        $name = mb_strtolower(trim((string) data_get($activity, 'name', '')), 'UTF-8');
        return match ($name) {
            'deep belly breathing' => [
                'id' => 'ucla-diaphragmatic-breathing',
                'videoId' => 'g2wo2Impnfg',
                'title' => 'Diaphragmatic Breathing',
                'source' => 'UCLA Health',
                'duration' => '7:30',
                'captions' => 'English captions (auto-generated)',
            ],
            '5-minute meditation' => [
                'id' => 'ucla-breathing-meditation',
                'videoId' => 'YFSc7Ck0Ao0',
                'title' => 'Breathing Meditation | UCLA Mindful Awareness Research Center',
                'source' => 'UCLA Health',
                'duration' => '5:32',
                'captions' => 'English captions',
            ],
            default => null,
        };
    };
    $baseSearchParams = array_filter([
        'q' => $copingSearchQuery !== '' ? $copingSearchQuery : null,
        'public_sources' => $includePublicSources ? 1 : null,
    ], fn ($value) => $value !== null);
    $featuredActivity = collect($canonicalActivities)->first(
        fn ($activity) => str_contains(mb_strtolower(trim((string) data_get($activity, 'name', '')), 'UTF-8'), 'box breathing')
    ) ?? collect($canonicalActivities)->first();
    $featuredCopy = $featuredActivity ? $activityCopy($featuredActivity) : null;
@endphp

{{-- <style>
    .coping-page{--cp-ink:#143e32;--cp-green:#0c5946;--cp-mint:#eaf4ed;--cp-gold:#d8aa32;--cp-muted:#687b72;max-width:1440px;margin:0 auto;padding:1.1rem clamp(.9rem,2.3vw,2rem) 3.5rem;color:#29473c;font-family:inherit}
    .coping-page *{box-sizing:border-box}
    .coping-page .visually-hidden{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    .coping-page a:focus-visible,.coping-page button:focus-visible,.coping-page input:focus-visible,.coping-page summary:focus-visible{outline:3px solid #164b36;outline-offset:3px}
    .coping-hero{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:1.2rem;margin:0 0 1rem;padding:1.15rem clamp(1.1rem,2.4vw,2rem);border:1px solid #d9e7dd;border-radius:18px;background:linear-gradient(112deg,#f0f7ef 0%,#fff 72%);box-shadow:0 8px 24px rgba(13,69,51,.055)}
    .coping-kicker{display:inline-flex;align-items:center;gap:.55rem;color:#34705b;font-size:.69rem;font-weight:850;letter-spacing:.14em;text-transform:uppercase}.coping-kicker:before{width:1.3rem;height:2px;background:var(--cp-gold);content:""}
    .coping-hero h1{margin:.32rem 0 .3rem;color:var(--cp-ink);font-family:Georgia,'Times New Roman',serif;font-size:clamp(1.65rem,3vw,2.25rem);letter-spacing:-.035em;line-height:1.12}
    .coping-hero p{max-width:760px;margin:0;color:#63766d;font-size:.9rem;line-height:1.5}
    .coping-safety{max-width:260px;padding:.7rem .85rem;border-left:3px solid var(--cp-gold);border-radius:0 10px 10px 0;background:#fff9e9;color:#63531f;font-size:.77rem;line-height:1.45}
    .coping-safety strong{display:block;margin-bottom:.15rem;color:#4e431c;font-size:.78rem}
    .coping-search{margin:0 0 1.35rem;padding:.75rem .85rem;border:1px solid #d8e6dc;border-radius:15px;background:#fff;box-shadow:0 10px 26px rgba(11,62,49,.075)}
    .coping-search-main{display:flex;align-items:center;gap:.65rem;min-height:3.05rem;padding:0 .75rem;border:1px solid #d3e2d8;border-radius:11px;background:#fbfdfb}
    .coping-search-icon{width:1.2rem;height:1.2rem;flex:0 0 auto;fill:none;stroke:#47715f;stroke-width:2}
    .coping-search input{width:100%;min-width:0;min-height:3rem;border:0;outline:0;background:transparent;color:#24483a;font:inherit;font-size:.95rem}
    .coping-search input::placeholder{color:#87958d}
    .coping-search-submit{display:grid;width:3rem;height:3rem;flex:0 0 3rem;place-items:center;border:0;border-radius:9px;background:#0b503f;color:#fff;cursor:pointer;transition:background .18s ease,transform .18s ease}
    .coping-search-submit:hover{background:#08735c;transform:translateY(-1px)}.coping-search-submit svg{width:1.25rem;height:1.25rem;fill:none;stroke:currentColor;stroke-width:2.2}
    .coping-search-options{display:flex;align-items:center;justify-content:space-between;gap:.8rem;flex-wrap:wrap;padding:.62rem .25rem .05rem;color:#6e7e75;font-size:.76rem}
    .coping-public-optin{display:flex;align-items:flex-start;gap:.55rem;max-width:850px;cursor:pointer;line-height:1.45}.coping-public-optin input{width:1rem;height:1rem;flex:0 0 auto;margin:.12rem 0 0;accent-color:#0b684f}.coping-public-optin strong{color:#345a49}.coping-clear{color:#176148;font-weight:800;text-decoration:none}.coping-clear:hover{text-decoration:underline}
    .coping-section{margin:1.5rem 0 0}.coping-section-head{display:flex;align-items:end;justify-content:space-between;gap:1rem;margin:0 0 .8rem}.coping-section h2{margin:0;color:var(--cp-ink);font-family:Georgia,'Times New Roman',serif;font-size:clamp(1.3rem,2.2vw,1.7rem);letter-spacing:-.025em;line-height:1.15}.coping-section-intro{margin:.28rem 0 0;color:#718178;font-size:.85rem;line-height:1.45}.coping-result-count{flex:0 0 auto;color:#426c57;font-size:.82rem;font-weight:800}
    .activity-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.85rem}.activity-card{display:flex;min-width:0;min-height:100%;flex-direction:column;padding:1rem;border:1px solid #dce8df;border-radius:15px;background:#fff;box-shadow:0 7px 20px rgba(11,62,49,.055);transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}.activity-card:hover{transform:translateY(-2px);border-color:#b4d0bd;box-shadow:0 12px 25px rgba(11,62,49,.1)}
    .activity-card-top{display:flex;align-items:flex-start;gap:.7rem}.activity-icon{display:grid;width:2.65rem;height:2.65rem;flex:0 0 auto;place-items:center;border:1px solid #d7e9dc;border-radius:12px;background:#eaf4ed;color:#1c7255;font-size:1.25rem;font-weight:750}.activity-title-wrap{min-width:0;flex:1}.activity-card h3{margin:.08rem 0 0;color:#123f32;font-family:Georgia,'Times New Roman',serif;font-size:1.05rem;line-height:1.3;overflow-wrap:anywhere}
    .activity-icon:before{font-size:1.35rem;line-height:1}.activity-icon-breathing:before{content:"\25cc"}.activity-icon-grounding:before{content:"\25ce"}.activity-icon-journal:before{content:"\270e"}.activity-icon-stress:before{content:"\223f"}.activity-icon-mindfulness:before{content:"\2727"}.activity-icon-movement:before{content:"\2197"}.activity-icon-general:before{content:"\2726"}
    .activity-meta{display:flex;flex-wrap:wrap;gap:.35rem;margin:.7rem 0 .55rem}.activity-meta span{display:inline-flex;align-items:center;min-height:1.5rem;padding:.2rem .55rem;border:1px solid #dbe9df;border-radius:999px;background:#f2f7f2;color:#3c6a54;font-size:.69rem;font-weight:800}.activity-meta .activity-duration{background:#fff8e8;border-color:#f1e2b5;color:#6a571e}
    .activity-card p{margin:.2rem 0;color:#63766d;font-size:.84rem;line-height:1.52}.activity-card details{margin-top:.65rem;border-top:1px solid #e8eee9;padding-top:.55rem}.activity-card summary{color:#236b55;font-size:.8rem;font-weight:800;cursor:pointer}.activity-card details p{margin:.55rem 0 0;white-space:pre-line;overflow-wrap:anywhere}
    .activity-card-actions{display:flex;align-items:center;gap:.5rem;margin-top:auto;padding-top:.85rem}.exercise-button{display:inline-flex;align-items:center;justify-content:center;min-height:2.55rem;width:100%;border:1px solid #0b503f;border-radius:9px;padding:.55rem .8rem;background:#0b503f;color:#fff;font:inherit;font-size:.82rem;font-weight:850;cursor:pointer;transition:background .16s ease}.exercise-button:hover{background:#08735c}.activity-unavailable{color:#728178;font-size:.76rem;font-weight:700}
    .coping-empty{padding:1rem 1.1rem;border:1px dashed #b8d1c0;border-radius:13px;background:#f7faf6;color:#61766b;font-size:.9rem;line-height:1.5}.coping-category-filters{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;margin:.8rem 0 0}.category-filter-label{margin-right:.2rem;color:#516e5e;font-size:.76rem;font-weight:850}.category-chip{display:inline-flex;align-items:center;min-height:2rem;padding:.34rem .68rem;border:1px solid #d4e3d8;border-radius:999px;background:#fff;color:#315d49;font-size:.75rem;font-weight:750;text-decoration:none;transition:background .16s,border-color .16s}.category-chip:hover,.category-chip[aria-current="true"]{border-color:#0b503f;background:#0b503f;color:#fff}
    .related-resource-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.8rem}.related-resource-card{min-width:0;padding:.9rem;border:1px solid #dce7de;border-radius:13px;background:#f9fbf8}.related-resource-card h3{margin:.3rem 0;color:#163f33;font-size:.98rem;line-height:1.35}.related-resource-card p{margin:.35rem 0;color:#68786f;font-size:.8rem;line-height:1.45}.resource-source-label{color:#22654d;font-size:.69rem;font-weight:850;letter-spacing:.04em;text-transform:uppercase}.resource-link{display:inline-flex;margin-top:.45rem;color:#0d634c;font-size:.8rem;font-weight:850;text-decoration:underline;text-underline-offset:2px}.resource-attribution{font-size:.69rem!important}
    .coping-status{margin:.7rem 0 0;padding:.65rem .8rem;border:1px solid #e1e8de;border-radius:10px;background:#f8faf7;color:#64756c;font-size:.8rem;line-height:1.45}.coping-status.error{border-color:#e9c8c0;background:#fff8f6;color:#7b4538}.coping-status.notice{border-color:#ecdba8;background:#fff9e8;color:#67531a}
    .coping-footer{margin-top:2rem;padding:.9rem 1rem;border:1px solid #efdfae;border-radius:12px;background:#fff9e9;color:#62541f;font-size:.82rem;line-height:1.5}.coping-footer a{color:#175a45;font-weight:850;text-decoration:underline;text-underline-offset:2px}
    @media(max-width:1000px){.activity-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.related-resource-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:700px){.coping-page{padding:1rem .85rem 2.5rem}.coping-hero{grid-template-columns:1fr;gap:.65rem;padding:1rem 1.05rem;border-radius:14px}.coping-safety{max-width:none;padding:.55rem .7rem}.coping-search{padding:.6rem}.coping-search-options{align-items:flex-start}.coping-search-main{gap:.45rem;padding:0 .55rem}.coping-search-submit{width:2.8rem;height:2.8rem;flex-basis:2.8rem}.activity-grid,.related-resource-grid{grid-template-columns:1fr}.activity-card{padding:.9rem}.coping-section-head{align-items:flex-start;flex-direction:column;gap:.25rem}.coping-result-count{white-space:normal}}
    @media(max-width:390px){.coping-page{padding-inline:.65rem}.coping-search-options{font-size:.72rem}.category-chip{font-size:.71rem;padding-inline:.58rem}}
    @media(prefers-reduced-motion:reduce){.activity-card,.category-chip,.exercise-button{transition:none}}
    .coping-page{--cp-ink:#164b36;--cp-green:#164b36;--cp-mint:#e6f3eb;--cp-gold:#d6ad55;--cp-muted:#586f63;max-width:1320px;padding:1.35rem clamp(1rem,3vw,2.4rem) 4rem;color:#29473c}
    .coping-hero{grid-template-columns:minmax(0,1fr) minmax(210px,.42fr);gap:clamp(1rem,3vw,2.5rem);margin-bottom:1.4rem;padding:clamp(1.35rem,3vw,2.35rem);border:1px solid #d5e5d9;border-radius:22px;background:#f8f7f0;box-shadow:0 12px 30px rgba(22,75,54,.06)}
    .coping-kicker{color:#315f49;font-size:.74rem;letter-spacing:.11em}
    .coping-hero h1{max-width:18ch;font-family:inherit;font-size:clamp(1.9rem,4vw,3rem);font-weight:750;letter-spacing:-.035em;line-height:1.12;text-wrap:balance}
    .coping-hero p{max-width:62ch;color:#536b60;font-size:1rem;line-height:1.6}
    .coping-safety{max-width:none;padding:1rem 1.1rem;border:1px solid #e8d9ad;border-left:4px solid #d6ad55;border-radius:14px;background:#fffdf6;color:#4f482f;font-size:.86rem;line-height:1.55}
    .coping-safety strong{color:#164b36;font-size:.9rem}
    .coping-search{margin-bottom:1.55rem;padding:.9rem;border-color:#d5e5d9;border-radius:16px;box-shadow:0 8px 22px rgba(22,75,54,.045)}
    .coping-search-main{min-height:3.4rem;border-color:#cddfd2;border-radius:12px;background:#fff}
    .coping-search input{min-height:3.2rem;font-size:1rem}
    .coping-search-submit{width:3.1rem;height:3.1rem;flex-basis:3.1rem;border-radius:10px;background:#164b36}
    .coping-section{margin-top:2rem}
    .coping-section-head{align-items:flex-end;margin-bottom:1rem}
    .coping-section h2{font-family:inherit;font-size:clamp(1.35rem,2.4vw,1.8rem);font-weight:720;letter-spacing:-.02em}
    .coping-section-intro{max-width:68ch;color:#586f63;font-size:.9rem;line-height:1.55}
    .coping-result-count{color:#315f49}
    .activity-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem}
    .activity-card{min-height:100%;padding:0;overflow:hidden;border:1px solid #d8e6db;border-radius:18px;background:#fff;box-shadow:0 6px 20px rgba(22,75,54,.055);transition:border-color .18s ease,box-shadow .18s ease}
    .activity-card:hover{transform:none;border-color:#d8e6db;box-shadow:0 6px 20px rgba(22,75,54,.055)}
    .activity-illustration{position:relative;display:grid;min-height:150px;aspect-ratio:7/4;place-items:center;overflow:hidden;background:#f8f7f0}
    .activity-illustration img{display:block;width:100%;height:100%;object-fit:cover}
    .activity-illustration-breathing,.activity-illustration-grounding,.activity-illustration-mindfulness{background:#edf5ee}
    .activity-illustration-movement,.activity-illustration-water{background:#f8f7f0}
    .activity-video-label{position:absolute;inset:auto 12px 12px auto;padding:.28rem .55rem;border:1px solid rgba(22,75,54,.15);border-radius:999px;background:#fff;color:#164b36;font-size:.68rem;font-weight:800}
    .activity-card-content{display:flex;min-width:0;flex:1;flex-direction:column;padding:1rem 1rem .35rem}
    .activity-card-top{align-items:center}
    .activity-title-wrap{min-width:0}
    .activity-card h3{margin:0;color:#164b36;font-family:inherit;font-size:1.08rem;font-weight:720;line-height:1.32;overflow-wrap:anywhere}
    .activity-meta{gap:.4rem;margin:.7rem 0 .55rem}
    .activity-meta span{min-height:1.65rem;padding:.25rem .6rem;border-color:#d7e6da;background:#f4f8f3;color:#315f49;font-size:.72rem}
    .activity-meta .activity-duration{border-color:#e8d9ad;background:#fffaf0;color:#5a491f}
    .activity-card-content>p{margin:.25rem 0;color:#536b60;font-size:.9rem;line-height:1.55}
    .activity-card details{margin-top:.75rem;border-top:1px solid #e8eee8;padding-top:.7rem}
    .activity-card summary{min-height:2.5rem;display:flex;align-items:center;color:#164b36;font-size:.84rem;text-underline-offset:3px}
    .activity-card details p{margin:.35rem 0 .2rem;color:#536b60;font-size:.84rem;line-height:1.55;white-space:pre-line}
    .activity-card-actions{align-items:stretch;gap:.55rem;margin:0;padding:1rem}
    .exercise-button,.tutorial-button{min-height:2.75rem;border-radius:10px;padding:.65rem .85rem;font-size:.84rem;font-weight:750}
    .exercise-button{flex:1 1 11rem;width:auto;border-color:#164b36;background:#164b36}
    .tutorial-button{flex:0 0 auto;border:1px solid #a9cbb6;background:#f4f8f3;color:#164b36;cursor:pointer}
    .exercise-button:hover{background:#16845b}
    .tutorial-button:hover{border-color:#16845b;background:#e6f3eb}
    .activity-unavailable{margin:.2rem 0 0;padding:.65rem 0;color:#5d6e65;font-size:.82rem;font-weight:600}
    .tutorial-panel{margin:0 1rem 1rem;padding:.85rem;border:1px solid #d8e6db;border-radius:13px;background:#f8faf7;overscroll-behavior:contain}
    .tutorial-panel[hidden]{display:none!important}
    .tutorial-privacy-note,.tutorial-attribution{margin:.1rem 0 .65rem;color:#536b60;font-size:.78rem;line-height:1.5}
    .tutorial-frame{width:100%;overflow:hidden;border-radius:10px;background:#153b30;aspect-ratio:16/9}
    .tutorial-frame iframe{display:block;width:100%;height:100%;border:0}
    .tutorial-panel-actions{display:flex;align-items:center;justify-content:space-between;gap:.65rem;flex-wrap:wrap}
    .tutorial-panel-actions a,.tutorial-panel-actions button{min-height:2.75rem;display:inline-flex;align-items:center;color:#164b36;font:inherit;font-size:.8rem;font-weight:750}
    .tutorial-panel-actions button{border:0;background:transparent;text-decoration:underline;text-underline-offset:3px;cursor:pointer}
    .coping-category-filters{gap:.55rem;margin:1rem 0 0}
    .category-filter-label{color:#425f50;font-size:.8rem}
    .category-chip{min-height:2.6rem;padding:.45rem .8rem;border-color:#cddfd2;color:#315f49;font-size:.79rem}
    .category-chip[aria-current="true"]{border-color:#164b36;background:#164b36}
    .coping-empty{border-color:#b9d1c2;background:#f8faf7;color:#536b60}
    .coping-footer{margin-top:2.3rem;padding:1rem 1.1rem;border-color:#e8d9ad;border-radius:14px;background:#fffaf0;color:#514a35;font-size:.88rem}
    @media (hover:hover){.activity-card:hover{border-color:#b8d5c1;box-shadow:0 12px 28px rgba(22,75,54,.1)}.category-chip:hover{border-color:#16845b;background:#16845b;color:#fff}.exercise-button:hover{background:#16845b}.tutorial-button:hover{border-color:#16845b;background:#e6f3eb}}
    @media(max-width:1000px){.activity-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:700px){.coping-page{padding:1rem .9rem 3rem}.coping-hero{grid-template-columns:1fr;gap:.9rem;padding:1.15rem;border-radius:18px}.coping-safety{padding:.8rem .9rem}.coping-search{padding:.65rem}.activity-grid{grid-template-columns:1fr}.activity-card{display:grid;grid-template-columns:minmax(94px,.42fr) minmax(0,1fr);grid-template-rows:auto auto}.activity-illustration{grid-row:1/3;min-height:100%;aspect-ratio:auto}.activity-illustration img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}.activity-card-content{padding:.85rem .85rem .25rem}.activity-card h3{font-size:1rem}.activity-card-content>p{font-size:.84rem}.activity-card-actions{grid-column:2;display:flex;align-items:stretch;flex-wrap:wrap;padding:.65rem .85rem .9rem}.exercise-button{flex:1 1 100%;min-height:2.75rem}.tutorial-button{flex:1 1 100%;min-height:2.75rem}.tutorial-panel{grid-column:1/-1;margin:0 .8rem .8rem}.coping-section-head{align-items:flex-start}.coping-category-filters{gap:.4rem}.category-chip{min-height:2.55rem}}
    @media(max-width:390px){.coping-page{padding-inline:.7rem}.coping-hero h1{font-size:1.8rem}.activity-card{grid-template-columns:88px minmax(0,1fr)}.activity-card-content{padding:.75rem .7rem .2rem}.activity-card-actions{padding:.6rem .7rem .75rem}.exercise-button,.tutorial-button{font-size:.8rem}.tutorial-panel{margin:0 .65rem .65rem}}
    @media(max-width:360px){.activity-card{grid-template-columns:76px minmax(0,1fr)}.activity-card details summary{min-height:2.75rem}}
    @media(prefers-reduced-motion:reduce){.activity-card,.exercise-button,.tutorial-button,.category-chip{transition:none!important;animation:none!important;transform:none!important}}
</style> --}}

<div class="coping-page" id="coping-toolkit" data-demonstrations-enabled="{{ config('coping.demonstrations_public', false) ? 'true' : 'false' }}">
    <header class="coping-page-heading" aria-labelledby="coping-title">
        <div>
            <span class="coping-kicker">Coping Toolkit</span>
            <h1 id="coping-title">Find a practice that feels right for you.</h1>
        </div>
        <details class="coping-wellness-resources">
            <summary>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M12 11v6m0-9.5v.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <span>Wellness resources</span>
            </summary>
            <form class="coping-resource-form" method="get" action="{{ route('student.coping-toolkit') }}">
                <input type="hidden" name="q" value="{{ $copingSearchQuery }}">
                <label class="coping-public-optin">
                    <input type="checkbox" name="public_sources" value="1" @checked($includePublicSources)>
                    <span><strong>Include MedlinePlus</strong><small>Send only the selected topic for informational results. Do not enter personal, journal, appointment, or crisis details.</small></span>
                </label>
                <button type="submit" class="coping-resource-submit">Apply resource search</button>
            </form>
        </details>
    </header>

    <nav class="coping-primary-tabs" data-coping-tabs aria-label="Coping Toolkit sections" role="tablist">
        <button type="button" class="coping-primary-tab is-active" role="tab" id="coping-tab-activities" aria-controls="coping-panel-activities" aria-selected="true" data-coping-tab="activities">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <span>Activities</span>
        </button>
        <button type="button" class="coping-primary-tab" role="tab" id="coping-tab-videos" aria-controls="coping-panel-videos" aria-selected="false" data-coping-tab="videos">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="6" width="18" height="12" rx="3" stroke="currentColor" stroke-width="1.8"/><path d="m10 9 5 3-5 3V9Z" fill="currentColor"/></svg>
            <span>Video Resources</span>
        </button>
    </nav>

    <section class="coping-tab-panel" id="coping-panel-activities" role="tabpanel" aria-labelledby="coping-tab-activities" data-coping-panel="activities">

    <form class="coping-search" method="get" action="{{ route('student.coping-toolkit') }}" role="search" data-coping-search>
        @if($copingCategory !== '')<input type="hidden" name="category" value="{{ $copingCategory }}">@endif
        <div class="coping-search-main">
            <svg class="coping-search-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.6"></circle><path d="m16 16 4.5 4.5"></path></svg>
            <label class="visually-hidden" for="coping-query">Search coping activities</label>
            <input id="coping-query" type="search" name="q" value="{{ $copingSearchQuery }}" maxlength="120" placeholder="Find an activity..." autocomplete="off">
            @if($copingSearchQuery !== '')
                <a class="coping-search-clear" href="{{ route('student.coping-toolkit', $copingCategory !== '' ? ['category' => $copingCategory] : []) }}" aria-label="Clear search" title="Clear search">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                </a>
            @endif
            <button class="coping-search-submit" type="submit" aria-label="Search coping activities" title="Search coping activities">
                <span>Search</span>
            </button>
        </div>
    </form>

    @if(!$hasCopingSearch && $featuredActivity)
        @php
            $featuredName = (string) data_get($featuredActivity, 'name', 'Box Breathing');
            $featuredCategory = $categoryLabel(data_get($featuredActivity, 'category', 'breathing'));
            $featuredDuration = (int) data_get($featuredActivity, 'duration_minutes', data_get($featuredActivity, 'duration', 0));
            $featuredDescription = trim((string) ($featuredCopy['description'] ?? data_get($featuredActivity, 'description', '')));
            $featuredInstructions = trim((string) ($featuredCopy['instructions'] ?? data_get($featuredActivity, 'instructions', '')));
        @endphp
        <section class="coping-featured" aria-labelledby="featured-title">
            <div class="coping-featured-copy">
                <span class="coping-featured-kicker">Featured activity</span>
                <div class="coping-featured-meta"><span>{{ $featuredCategory }}</span>@if($featuredDuration > 0)<span>{{ $featuredDuration }} min</span>@endif</div>
                <h2 id="featured-title">{{ $featuredName }}</h2>
                @if($featuredDescription !== '')<p>{{ $featuredDescription }}</p>@endif
                <button
                    type="button"
                    class="coping-featured-action"
                    data-activity-launch
                    data-practice-launch
                    data-activity-name="{{ $featuredName }}"
                    data-activity-kind="{{ data_get($featuredActivity, 'category', 'breathing') }}"
                    data-activity-duration="{{ $featuredDuration }}"
                    data-activity-instructions="{{ $featuredInstructions }}"
                >
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 5.75v12.5L19 12 9 5.75Z" fill="currentColor"/></svg>
                    <span>Begin</span>
                </button>
            </div>
            <div class="coping-featured-art" data-featured-preview aria-hidden="true">
                <img data-featured-preview-image alt="" loading="eager" decoding="async" hidden>
            </div>
        </section>
    @endif

    @if($hasCopingSearch)
        <section class="coping-section" aria-labelledby="matching-title" aria-live="polite">
            <div class="coping-section-head">
                <div><h2 id="matching-title">Guided activities</h2><p class="coping-section-intro">Only existing activities with matching names, descriptions, categories or practice keywords appear here.</p></div>
                <span class="coping-result-count">{{ $searchedStrategies->count() }} {{ $searchedStrategies->count() === 1 ? 'activity' : 'activities' }} found</span>
            </div>
            @if($searchedStrategies->isNotEmpty())
                <div class="activity-grid">
                    @foreach($searchedStrategies as $activity)
                        @include('student.partials.coping-activity-card', ['activity' => $activity, 'categoryLabel' => $categoryLabel, 'activityCopy' => $activityCopy, 'activityTutorial' => $activityTutorial])
                    @endforeach
                </div>
            @else
                <div class="coping-empty">No guided activity matched this search{{ $copingSearchQuery !== '' ? ' for "' . $copingSearchQuery . '"' : '' }}. Try a different term or choose a category below.</div>
            @endif
        </section>

        <div class="coping-category-section">
            <h2 class="category-filter-heading">Explore activities</h2>
            <nav class="coping-category-filters" aria-label="Filter coping activities by category">
                <a class="category-chip" href="{{ route('student.coping-toolkit', $baseSearchParams) }}" @if($copingCategory === '') aria-current="true" @endif>All</a>
                @foreach($activityCategories as $category)
                    @php $categoryParams = $baseSearchParams + ['category' => $category]; @endphp
                    <a class="category-chip" href="{{ route('student.coping-toolkit', $categoryParams) }}" @if($copingCategory === $category) aria-current="true" @endif>{{ $categoryLabel($category) }}</a>
                @endforeach
            </nav>
        </div>

        @if($searchData && $includePublicSources && $searchData['mapping_note'])<p class="coping-status notice" role="status">{{ $searchData['mapping_note'] }}</p>@endif
        @if($searchData && $includePublicSources)
            @foreach($searchData['errors'] as $error)<p class="coping-status {{ str_contains(mb_strtolower($error), 'temporarily unavailable') || str_contains(mb_strtolower($error), 'not configured') ? 'error' : 'notice' }}" role="status">{{ $error }}</p>@endforeach
            @if($searchData['remote']->isNotEmpty())
                <section class="coping-section" aria-labelledby="related-resources-title">
                    <div class="coping-section-head"><div><h2 id="related-resources-title">Related wellness resources</h2><p class="coping-section-intro">Informational MedlinePlus results are separate from guided practices.</p></div><span class="coping-result-count">{{ $searchData['remote']->count() }} {{ $searchData['remote']->count() === 1 ? 'resource' : 'resources' }}</span></div>
                    <div class="related-resource-grid">
                        @foreach($searchData['remote'] as $result)
                            <article class="related-resource-card"><span class="resource-source-label">{{ $result['provider'] }}</span><h3>{{ $result['title'] }}</h3>@if($result['summary'])<p>{{ $result['summary'] }}</p>@endif<p class="resource-attribution">{{ $result['attribution'] }}</p><a class="resource-link" href="{{ $result['url'] }}" target="_blank" rel="noopener noreferrer">Open official source</a></article>
                        @endforeach
                    </div>
                </section>
            @elseif(empty($searchData['errors']))
                <p class="coping-status">MedlinePlus returned no related articles for this topic. Guided activity results above are unchanged.</p>
            @endif
        @endif

        @if($relatedStrategies->isNotEmpty())
            <section class="coping-section" aria-labelledby="related-practices-title">
                <div class="coping-section-head"><div><h2 id="related-practices-title">Related practices</h2><p class="coping-section-intro">Optional starting points based on your latest check-in. Choose what feels useful; this is not a clinical assessment.</p></div></div>
                <div class="activity-grid">@foreach($relatedStrategies as $activity)@include('student.partials.coping-activity-card', ['activity' => $activity, 'categoryLabel' => $categoryLabel, 'activityCopy' => $activityCopy, 'activityTutorial' => $activityTutorial])@endforeach</div>
            </section>
        @endif
    @else
        <div class="coping-category-section">
            <h2 class="category-filter-heading">Explore activities</h2>
            <nav class="coping-category-filters" aria-label="Browse coping activities by category">
                <a class="category-chip" href="{{ route('student.coping-toolkit') }}" aria-current="true">All</a>
                @foreach($activityCategories as $category)
                    @php $categoryParams = ['category' => $category]; @endphp
                    <a class="category-chip" href="{{ route('student.coping-toolkit', $categoryParams) }}">{{ $categoryLabel($category) }}</a>
                @endforeach
            </nav>
        </div>
        @if($relatedStrategies->isNotEmpty())
            <section class="coping-section" aria-labelledby="suggested-title">
                <div class="coping-section-head"><div><h2 id="suggested-title">Optional starting points</h2><p class="coping-section-intro">Based on your latest check-in, if available. These are suggestions only—choose what feels useful to you.</p></div></div>
                <div class="activity-grid">@foreach($relatedStrategies as $activity)@include('student.partials.coping-activity-card', ['activity' => $activity, 'categoryLabel' => $categoryLabel, 'activityCopy' => $activityCopy, 'activityTutorial' => $activityTutorial])@endforeach</div>
            </section>
        @endif
    @endif

    @if($otherActivities->isNotEmpty())
        <section class="coping-section" aria-labelledby="activities-title">
            <div class="coping-section-head"><div><h2 id="activities-title">{{ $hasCopingSearch ? 'Other guided activities' : 'Guided activities' }}</h2><p class="coping-section-intro">Choose a practice, then review its guidance before you begin.</p></div></div>
            <div class="activity-grid">@foreach($otherActivities as $activity)@include('student.partials.coping-activity-card', ['activity' => $activity, 'categoryLabel' => $categoryLabel, 'activityCopy' => $activityCopy, 'activityTutorial' => $activityTutorial])@endforeach</div>
        </section>
    @elseif($allStrategies->isEmpty())
        <p class="coping-status">No additional database activities are available yet. The core practices above remain available.</p>
    @endif

    <aside class="coping-footer">If a practice feels uncomfortable, stop it. You can request support through <a href="{{ route('student.counseling-requests') }}">Counseling Requests</a>. For immediate danger, use <a href="{{ route('student.emergency-resources') }}">Emergency Resources</a>.</aside>
    </section>

    <section class="coping-tab-panel" id="coping-panel-videos" role="tabpanel" aria-labelledby="coping-tab-videos" data-coping-panel="videos" hidden
        data-video-search-url="{{ route('student.resources.search') }}">
        <form class="coping-video-search" data-coping-video-search role="search">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.6" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <label class="visually-hidden" for="coping-video-query">Find a wellness tutorial</label>
            <input id="coping-video-query" type="search" name="q" maxlength="120" placeholder="Find a wellness tutorial..." autocomplete="off" data-coping-video-query>
            <button type="button" class="coping-video-clear" data-coping-video-clear aria-label="Clear video search" hidden>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
            <button type="submit" class="coping-video-submit">Search</button>
        </form>

        <nav class="coping-video-topics" data-coping-video-topics aria-label="Popular wellness video topics">
            <button type="button" data-video-topic="Breathing exercises">Breathing exercises</button>
            <button type="button" data-video-topic="Progressive muscle relaxation">Progressive muscle relaxation</button>
            <button type="button" data-video-topic="Cognitive reframing">Cognitive reframing</button>
            <button type="button" data-video-topic="Grounding techniques">Grounding techniques</button>
            <button type="button" data-video-topic="Mindfulness">Mindfulness</button>
            <button type="button" data-video-topic="Academic stress">Academic stress</button>
            <button type="button" data-video-topic="Sleep wellness">Sleep wellness</button>
            <button type="button" data-video-topic="Reflective journaling">Reflective journaling</button>
            <button type="button" data-video-topic="Gentle movement">Gentle movement</button>
            <button type="button" data-video-topic="Emotional wellness">Emotional wellness</button>
        </nav>

        <div class="coping-video-status" data-coping-video-status role="status" aria-live="polite" hidden></div>
        <div class="coping-video-heading" data-coping-video-heading hidden>
            <div>
                <h2 data-coping-video-heading-title>Video resources</h2>
                <p data-coping-video-heading-copy>Real educational videos from reviewed and eligible sources.</p>
            </div>
        </div>
        <div class="coping-video-grid" data-coping-video-grid></div>
        <button type="button" class="coping-video-load-more" data-coping-video-load-more hidden>Load more</button>
    </section>
</div>

<dialog class="coping-video-dialog" data-coping-video-dialog aria-labelledby="coping-video-dialog-title">
    <section class="coping-video-dialog-panel">
        <header class="coping-video-dialog-head">
            <button type="button" class="coping-video-dialog-back" data-coping-video-dialog-close aria-label="Close video">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h11" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <h2 id="coping-video-dialog-title" data-coping-video-dialog-title>Video Tutorial</h2>
        </header>
        <div class="coping-video-player" data-coping-video-player></div>
        <div class="coping-video-dialog-meta">
            <h3 data-coping-video-dialog-video-title></h3>
            <p data-coping-video-dialog-channel></p>
            <p data-coping-video-dialog-description></p>
            <a data-coping-video-dialog-source target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer" hidden>Open on YouTube</a>
        </div>
    </section>
</dialog>

@include('student.partials.coping-practice-runner')
@endsection
