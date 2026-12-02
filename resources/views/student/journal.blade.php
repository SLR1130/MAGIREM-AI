@extends('layouts.app')

@section('title', 'Journal - MAGIREM AI')

@section('content')
<style>
    .journal-page,.journal-page *{box-sizing:border-box}
    .journal-page{--j-forest:#103f32;--j-forest-2:#175945;--j-mint:#eaf3ec;--j-mint-strong:#dcece0;--j-cream:#fbfcf9;--j-text:#193f35;--j-muted:#71847b;--j-soft:#96a79f;--j-line:rgba(16,63,50,.12);--j-gold:#eabf46;--j-ease:cubic-bezier(.22,1,.36,1);max-width:1280px;margin:0 auto;padding:14px 0 64px;color:var(--j-text);font-family:Inter,"Plus Jakarta Sans",ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
    body:has(.journal-page) .content-wrapper{max-width:1400px!important;width:100%!important}
    .journal-page button,.journal-page input,.journal-page textarea,.journal-page select{font:inherit}.journal-page button{cursor:pointer}.journal-page a{color:inherit}.journal-page .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    .journal-heading{display:flex;align-items:end;justify-content:space-between;gap:24px;margin-bottom:18px}.journal-kicker{display:inline-flex;align-items:center;gap:8px;color:#28745c;font-size:10px;font-weight:800;letter-spacing:.16em;text-transform:uppercase}.journal-kicker:before{content:"";width:20px;height:2px;border-radius:99px;background:var(--j-gold)}.journal-heading h1{margin:8px 0 6px;color:var(--j-forest);font-size:clamp(34px,4vw,50px);line-height:.98;letter-spacing:-.055em;font-weight:820}.journal-heading p{margin:0;color:var(--j-muted);font-size:13px;line-height:1.6}.journal-heading-link{display:inline-flex;align-items:center;gap:8px;padding:11px 15px;border:1px solid var(--j-line);border-radius:11px;background:#fff;color:var(--j-forest)!important;text-decoration:none;font-size:11px;font-weight:800;white-space:nowrap;box-shadow:0 8px 22px rgba(16,63,50,.06);transition:transform .18s var(--j-ease),box-shadow .18s ease,border-color .18s ease}.journal-heading-link:hover{transform:translateY(-2px);border-color:rgba(16,63,50,.25);box-shadow:0 12px 27px rgba(16,63,50,.1)}
    .journal-notice{margin:12px 0 0;padding:10px 12px;border-radius:9px;font-size:11px;line-height:1.45}.journal-notice.success{border:1px solid #c6e5d1;background:#effaf2;color:#276747}.journal-notice.error{border:1px solid #efc7c1;background:#fff6f4;color:#934c43}.journal-error-list{margin:5px 0 0;padding-left:18px}
    .journal-writing-grid{display:grid;grid-template-columns:minmax(0,1.58fr) minmax(300px,.82fr);gap:16px;align-items:stretch}.journal-panel{border:1px solid var(--j-line);border-radius:18px;background:#fff;box-shadow:0 14px 38px rgba(16,63,50,.055)}.journal-form-panel{padding:23px 26px 19px}.journal-panel-title{display:flex;align-items:start;justify-content:space-between;gap:16px;margin-bottom:12px}.journal-panel-title h2{margin:6px 0 0;color:var(--j-forest);font-size:18px;letter-spacing:-.025em}.journal-panel-title p{margin:4px 0 0;color:var(--j-muted);font-size:11px}.journal-private-pill{display:inline-flex;align-items:center;gap:5px;padding:6px 9px;border-radius:8px;background:var(--j-mint);color:#39735e;font-size:9px;font-weight:800;white-space:nowrap}.journal-private-pill svg{width:12px;height:12px}.journal-edit-badge{display:none;margin-top:5px;color:#b07e1b;font-size:10px;font-weight:800}.journal-form-panel.is-editing .journal-edit-badge{display:block}
    .journal-form label{display:block;margin:0 0 6px;color:#567269;font-size:10px;font-weight:800;letter-spacing:.03em}.journal-form label em{color:var(--j-soft);font-weight:500}.journal-title-input,.journal-form textarea{display:block;width:100%;border:0;border-bottom:1px solid var(--j-line);outline:none;color:var(--j-text);background:transparent}.journal-title-input{padding:7px 0 10px;font-size:13px}.journal-title-input::placeholder,.journal-form textarea::placeholder{color:#9aaba4}.journal-title-input:focus,.journal-form textarea:focus{border-color:#519274;box-shadow:0 2px 0 #519274}.journal-form textarea{min-height:160px;resize:vertical;padding:14px 0 17px;font-size:14px;line-height:1.7}.journal-writing-feedback{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:7px;color:var(--j-soft);font-size:10px}.journal-feedback-message{transition:color .18s ease}.journal-feedback-message.is-ready{color:#39735e}    .journal-form-footer{display:flex;align-items:end;justify-content:space-between;gap:14px;padding-top:13px}.journal-mood-group{display:flex;align-items:center;flex-wrap:wrap;gap:6px}.journal-mood-group>span{width:100%;margin-bottom:1px;color:var(--j-muted);font-size:9px}.journal-mood{padding:6px 9px;border:1px solid var(--j-line);border-radius:99px;background:#fff;color:#587067;font-size:10px;transition:transform .16s ease,border-color .16s ease,background .16s ease,color .16s ease}.journal-mood:hover{transform:translateY(-1px);border-color:#7eae91}.journal-mood.is-selected{border-color:#39735e;background:var(--j-mint-strong);color:var(--j-forest);font-weight:800;box-shadow:0 0 0 3px rgba(57,115,94,.08)}.journal-form-actions{display:flex;align-items:center;gap:10px}.journal-clear,.journal-cancel-edit{border:0;background:transparent;color:#7d9088;cursor:pointer;font-size:10px}.journal-cancel-edit{display:none}.journal-form-panel.is-editing .journal-cancel-edit{display:inline-block}.journal-submit{display:inline-flex;align-items:center;gap:8px;min-height:38px;padding:0 15px;border:0;border-radius:10px;background:var(--j-forest);color:#fff;cursor:pointer;font-size:10px;font-weight:800;box-shadow:0 8px 18px rgba(16,63,50,.17);transition:transform .18s var(--j-ease),background .18s ease}.journal-submit:hover{transform:translateY(-1px);background:var(--j-forest-2)}.journal-submit[disabled]{cursor:wait;opacity:.7;transform:none}.journal-submit svg{width:14px;height:14px}.journal-loading{display:none}.journal-submit.is-loading .journal-loading{display:inline-block}.journal-quick-start{margin-top:15px;padding-top:13px;border-top:1px solid rgba(16,63,50,.08)}.journal-quick-start-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}.journal-quick-start-head span{color:var(--j-muted);font-size:9px;font-weight:800;letter-spacing:.05em;text-transform:uppercase}.journal-quick-ideas{display:flex;flex-wrap:wrap;gap:6px}.journal-idea{padding:7px 9px;border:1px solid var(--j-line);border-radius:8px;background:#fff;color:#547168;text-align:left;font-size:10px;transition:transform .16s ease,border-color .16s ease,background .16s ease}.journal-idea:hover{transform:translateY(-1px);border-color:rgba(16,63,50,.25);background:var(--j-cream)}
    .journal-side{display:grid;grid-template-rows:minmax(0,1fr) auto;gap:10px}.journal-prompts{position:relative;overflow:hidden;padding:23px 22px 18px;background:var(--j-mint)}.journal-prompts:after{content:"";position:absolute;width:126px;height:126px;right:-42px;top:-50px;border:12px solid rgba(104,156,125,.14);border-radius:50%;box-shadow:0 0 0 11px rgba(104,156,125,.08);pointer-events:none}.journal-prompts h2{position:relative;z-index:1;margin:8px 0 5px;color:var(--j-forest);font-size:17px;letter-spacing:-.025em}.journal-prompts p{position:relative;z-index:1;margin:0 0 15px;color:#6a8378;font-size:11px;line-height:1.55}.journal-prompt-card{position:relative;z-index:1;min-height:91px;padding:13px 12px;border:1px solid rgba(16,63,50,.1);border-radius:10px;background:rgba(255,255,255,.7)}.journal-prompt-index{display:block;margin-bottom:6px;color:#7fa18f;font-size:9px;font-weight:800;letter-spacing:.08em}.journal-prompt-text{display:block;min-height:32px;color:var(--j-text);font-size:11px;line-height:1.45}.journal-prompt-actions{display:flex;justify-content:space-between;gap:8px;margin-top:10px}.journal-prompt-action{border:0;background:transparent;color:#39735e;font-size:9px;font-weight:800}.journal-prompt-action:hover{color:var(--j-forest)}.journal-privacy{display:flex;align-items:start;gap:10px;padding:14px 16px}.journal-privacy svg{flex:0 0 auto;width:15px;height:15px;color:#3b896b;margin-top:1px}.journal-privacy strong{display:block;color:var(--j-forest);font-size:10px}.journal-privacy p{margin:3px 0 0;color:var(--j-muted);font-size:9px;line-height:1.45}
    .journal-recent{margin-top:16px}.journal-section-heading{display:flex;justify-content:flex-end;margin-bottom:12px}.journal-tools{display:flex;align-items:center;gap:7px}.journal-tools input,.journal-tools select{min-height:34px;border:1px solid var(--j-line);border-radius:8px;background:#fff;color:#5e776c;outline:none;padding:0 10px;font-size:10px}.journal-tools input{width:150px}.journal-tools input:focus,.journal-tools select:focus{border-color:#72a78b;box-shadow:0 0 0 3px rgba(114,167,139,.12)}.journal-entry-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.journal-entry-card{display:flex;min-height:176px;flex-direction:column;padding:17px 16px 14px;border:1px solid var(--j-line);border-radius:14px;background:#fff;box-shadow:0 9px 24px rgba(16,63,50,.04);transition:transform .18s var(--j-ease),box-shadow .18s ease,border-color .18s ease}.journal-entry-card:hover{transform:translateY(-3px);border-color:rgba(16,63,50,.2);box-shadow:0 15px 28px rgba(16,63,50,.08)}.journal-entry-meta{display:flex;align-items:center;justify-content:space-between;gap:8px;color:#7c9187;font-size:9px}.journal-entry-title{margin:12px 0 5px;color:var(--j-forest);font-size:12px;font-weight:800}.journal-entry-preview,.journal-entry-full{margin:0;color:#71847b;font-size:10px;line-height:1.55;white-space:pre-line}.journal-entry-preview{display:-webkit-box;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:3}.journal-entry-full{display:none;margin-top:9px;padding-top:9px;border-top:1px solid rgba(16,63,50,.08)}.journal-entry-card.is-open .journal-entry-preview{display:none}.journal-entry-card.is-open .journal-entry-full{display:block}.journal-entry-bottom{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:auto;padding-top:13px}.journal-entry-actions{display:flex;align-items:center;gap:9px}.journal-emotion{display:inline-flex;padding:4px 7px;border-radius:99px;background:var(--j-mint);color:#39745c;font-size:9px;font-weight:800}.journal-personal-mood{display:inline-flex;padding:4px 7px;border-radius:99px;background:#fff4d8;color:#8b681f;font-size:9px;font-weight:800}.journal-entry-open,.journal-entry-edit{border:0;background:transparent;color:#28745c!important;text-decoration:none;font-size:9px;font-weight:800}.journal-entry-open:hover,.journal-entry-edit:hover{color:var(--j-forest)!important}.journal-empty{padding:28px;border:1px dashed rgba(16,63,50,.2);border-radius:14px;background:rgba(255,255,255,.65);color:var(--j-muted);text-align:center;font-size:12px}.journal-empty strong{display:block;margin-bottom:4px;color:var(--j-forest);font-size:14px}
    @media(max-width:900px){.journal-page{padding:8px 0 44px}.journal-writing-grid{grid-template-columns:1fr}.journal-side{grid-template-columns:minmax(0,1fr) minmax(250px,.7fr);grid-template-rows:auto}.journal-entry-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:640px){.journal-heading,.journal-section-heading{align-items:start;flex-direction:column}.journal-heading-link{align-self:stretch;justify-content:center}.journal-form-panel,.journal-prompts{padding:19px 17px 16px}.journal-side{grid-template-columns:1fr}.journal-form-footer{align-items:stretch;flex-direction:column}.journal-form-actions{justify-content:space-between}.journal-tools{width:100%}.journal-tools input{flex:1;width:auto}.journal-entry-grid{grid-template-columns:1fr}}
    @media(prefers-reduced-motion:reduce){.journal-page *,.journal-page *:before,.journal-page *:after{transition-duration:.01ms!important;animation-duration:.01ms!important;scroll-behavior:auto!important}}

    /* Open Notebook: writing-first composition and restrained paper details. */
    .journal-page{max-width:1220px;padding:25px 24px 56px;background:#f6f3e8;border-radius:24px;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
    .journal-heading{align-items:center;margin-bottom:23px}
    .journal-heading h1{font-family:Georgia,"Times New Roman",serif;font-size:clamp(36px,4vw,56px);font-weight:500;letter-spacing:-.055em;line-height:1.05}
    .journal-heading p{font-size:14px}
    .journal-heading-side{display:flex;align-items:center;gap:14px}
    .journal-today{color:#567269;font-size:12px;font-weight:700;white-space:nowrap}
    .journal-heading-link{min-height:44px;padding:0 16px;font-size:12px}
    .journal-writing-grid{grid-template-columns:minmax(260px,.82fr) minmax(0,1.65fr);grid-template-areas:"scene editor" "prompts editor" "privacy editor";grid-template-rows:auto auto 1fr;align-items:start;gap:12px 20px}
    .journal-scene{grid-area:scene;overflow:hidden;margin:0;border:1px solid rgba(16,63,50,.12);border-radius:18px;background:#e6eddf;box-shadow:0 12px 30px rgba(16,63,50,.08)}
    .journal-scene img{display:block;width:100%;height:245px;object-fit:cover;object-position:50% 58%}
    .journal-scene figcaption{display:flex;align-items:center;gap:10px;padding:13px 16px;background:#fffdf8;color:#496459;font-family:Georgia,"Times New Roman",serif;font-size:15px;line-height:1.35}
    .journal-scene figcaption:before{content:"";width:22px;height:2px;flex:0 0 22px;background:#dcb65d}
    .journal-form-panel{grid-area:editor;padding:26px 28px 24px;border-color:#deded0;border-radius:18px;background:#fffdf8;box-shadow:0 19px 45px rgba(16,63,50,.09)}
    .journal-panel-title{margin-bottom:18px}
    .journal-panel-title h2{margin-top:8px;font-family:Georgia,"Times New Roman",serif;font-size:26px;font-weight:500;letter-spacing:-.035em}
    .journal-panel-title p{font-size:13px;line-height:1.5}
    .journal-form-panel.is-editing .journal-panel-title .journal-kicker{display:none}
    .journal-private-pill{padding:8px 10px;font-size:11px}
    .journal-form label{margin-bottom:7px;color:#456357;font-size:12px}
    .journal-title-input{margin-bottom:17px;padding:10px 0 12px;font-family:Georgia,"Times New Roman",serif;font-size:19px}
    .journal-form textarea{min-height:235px;padding:12px 0 16px;font-size:17px;line-height:1.75;background:repeating-linear-gradient(to bottom,transparent 0,transparent calc(1.75em - 1px),rgba(16,63,50,.09) calc(1.75em - 1px),rgba(16,63,50,.09) 1.75em)}
    .journal-title-input::placeholder,.journal-form textarea::placeholder{color:#82978d}
    .journal-writing-feedback{font-size:11px}
    .journal-form-footer{padding-top:19px;align-items:end}
    .journal-mood-group>span{font-size:11px}
    .journal-mood{min-height:36px;padding:7px 11px;font-size:12px}
    .journal-clear,.journal-cancel-edit{min-height:38px;padding:0 8px;font-size:12px}
    .journal-submit{min-height:44px;padding:0 18px;font-size:13px}
    .journal-prompt-disclosure{grid-area:prompts;overflow:hidden;border:1px solid rgba(16,63,50,.13);border-radius:14px;background:#eaf1e8;box-shadow:0 8px 22px rgba(16,63,50,.035)}
    .journal-prompt-disclosure summary{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:54px;padding:12px 15px;color:#174f3f;cursor:pointer;font-size:13px;font-weight:700;list-style:none}
    .journal-prompt-disclosure summary::-webkit-details-marker{display:none}
    .journal-prompt-disclosure summary:after{content:"+";font-size:22px;font-weight:400;line-height:1}
    .journal-prompt-disclosure[open] summary:after{content:"−"}
    .journal-prompt-content{padding:0 15px 15px}
    .journal-prompts{padding:0;border:0;border-radius:0;background:transparent;box-shadow:none}
    .journal-prompts:after{display:none}
    .journal-prompts h2{font-family:Georgia,"Times New Roman",serif;font-size:20px;font-weight:500}
    .journal-prompts p{font-size:12px;margin-bottom:10px}
    .journal-prompt-card{min-height:0;padding:12px;background:#fffdf8}
    .journal-prompt-index,.journal-prompt-text{font-size:12px}
    .journal-prompt-text{min-height:0}
    .journal-prompt-action{min-height:36px;font-size:12px}
    .journal-privacy{grid-area:privacy;align-self:start;border:0;background:transparent;box-shadow:none;padding:4px 8px}
    .journal-privacy strong{font-size:12px}
    .journal-privacy p{font-size:11px;line-height:1.5}
    .journal-tools input,.journal-tools select{min-height:42px;font-size:12px}
    .journal-entry-card{min-height:176px;padding:19px;border-color:#deded0;background:#fffdf8}
    .journal-entry-meta{font-size:11px}
    .journal-entry-title{font-family:Georgia,"Times New Roman",serif;font-size:18px;font-weight:500}
    .journal-entry-preview,.journal-entry-full{font-size:12px;line-height:1.55}
    .journal-entry-open,.journal-entry-edit,.journal-emotion,.journal-personal-mood{font-size:11px}
    .journal-page :is(button,a,input,textarea,select,summary):focus-visible{outline:3px solid #dcb65d;outline-offset:3px}
    @media(max-width:900px){.journal-page{padding:19px 18px 120px!important}.journal-writing-grid{grid-template-columns:1fr;grid-template-areas:"scene" "editor" "prompts" "privacy";grid-template-rows:auto;gap:12px}.journal-scene img{height:210px}.journal-privacy{padding:4px 8px}.journal-entry-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:640px){.journal-page{padding:12px 10px 120px!important;border-radius:14px}.journal-heading{flex-direction:row;align-items:flex-start;gap:10px;margin-bottom:13px}.journal-heading h1{font-size:29px;line-height:1.04}.journal-heading p{font-size:12px;line-height:1.45}.journal-heading-side{align-items:flex-end;flex-direction:column;gap:7px}.journal-today{font-size:10px}.journal-heading-link{min-height:36px;padding:0 8px;font-size:10px}.journal-scene img{height:135px;object-position:50% 64%}.journal-scene figcaption{padding:9px 12px;font-size:11px}.journal-form-panel{padding:15px 13px 14px}.journal-panel-title{gap:8px}.journal-panel-title h2{font-size:19px;line-height:1.2}.journal-panel-title p{font-size:11px;line-height:1.45}.journal-private-pill{padding:5px 7px;font-size:9px}.journal-title-input{min-width:0;font-size:16px}.journal-form textarea{min-height:170px;font-size:16px;line-height:1.6}.journal-form-footer{align-items:stretch;flex-direction:column}.journal-mood{min-height:38px;padding:5px 8px}.journal-form-actions{justify-content:flex-end}.journal-submit{min-height:42px}.journal-tools{width:100%}.journal-entry-grid{grid-template-columns:1fr}}
    @media(max-width:390px){.journal-heading{flex-wrap:wrap}.journal-heading-side{width:100%;flex-direction:row;align-items:center;justify-content:space-between}.journal-panel-title h2{font-size:18px}}
    .journal-form-panel{position:relative;isolation:isolate;overflow:hidden;border-color:#d8d1bd;background:linear-gradient(90deg,#e7dcc1 0,#e7dcc1 28px,#fffdf6 28px);box-shadow:0 18px 42px rgba(79,67,43,.12),inset 4px 0 0 rgba(150,124,77,.12)}
    .journal-form-panel:before{content:"";position:absolute;z-index:0;inset:0 auto 0 8px;width:13px;background:radial-gradient(circle at 50% 13px,#fffdf6 0 4px,transparent 4.5px) 0 0/13px 30px repeat-y;opacity:.95}
    .journal-form-panel>*{position:relative;z-index:1}
    .journal-form-panel .journal-panel-title,.journal-form-panel .journal-form{margin-left:26px}
    .journal-form-panel .journal-panel-title h2{font-family:Georgia,"Times New Roman",serif}
    .journal-form-panel.is-turning{animation:journalPageTurn .48s cubic-bezier(.22,1,.36,1)}
    .journal-entry-card{position:relative;transform-origin:left center;background-color:#fffdf7;background-image:repeating-linear-gradient(to bottom,transparent 0,transparent 27px,rgba(16,63,50,.045) 28px)}
    .journal-entry-card.is-turning{animation:journalSavedPageTurn .48s cubic-bezier(.22,1,.36,1)}
    .journal-writing-grid{grid-template-columns:minmax(0,1fr);grid-template-areas:"editor" "prompts" "privacy";grid-template-rows:auto;gap:12px}
    .journal-scene{display:none}
    .journal-book-page .journal-panel-title{margin-left:0}
    .journal-book-form{margin:0!important}
    .journal-book-spread{display:flex;width:150%;gap:1px;overflow:visible;border:1px solid #d8d1bd;border-radius:12px;background:#d8d1bd;box-shadow:0 8px 20px rgba(79,67,43,.08);transition:transform .42s cubic-bezier(.22,1,.36,1)}
    .journal-book-page{flex:0 0 calc((100% - 2px)/3);min-width:0;padding:22px;background-color:#fffdf6;background-image:repeating-linear-gradient(to bottom,transparent 0,transparent 29px,rgba(16,63,50,.045) 30px)}
    .journal-book-page--intro{display:flex;flex-direction:column;justify-content:space-between;background-image:linear-gradient(90deg,transparent 0,transparent 23px,rgba(185,94,87,.13) 24px,transparent 25px),repeating-linear-gradient(to bottom,transparent 0,transparent 29px,rgba(16,63,50,.045) 30px)}
    .journal-book-page--write{border-left:1px solid rgba(133,113,76,.18)}
    .journal-book-page-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:18px;padding-bottom:10px;border-bottom:1px solid rgba(16,63,50,.12);color:#527264;font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
    .journal-book-page-number{color:#8e9b86;font-family:Georgia,"Times New Roman",serif;font-size:13px;font-weight:500;letter-spacing:0}
    .journal-book-intro-note{margin-top:22px;padding:13px;border-left:2px solid #dcb65d;color:#6b7c70;font-family:Georgia,"Times New Roman",serif;font-size:14px;line-height:1.55}
    .journal-book-controls{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:9px 0 0}
    .journal-book-control{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:34px;padding:0 10px;border:1px solid rgba(16,63,50,.16);border-radius:9px;background:#fffdf6;color:#174f3f;font-size:10px;font-weight:800}
    .journal-book-control:disabled{opacity:.42;cursor:not-allowed}
    .journal-book-status{color:var(--j-muted);font-size:9px;font-weight:700}
    .journal-book-page--write .journal-form-footer{margin-top:16px}
    .journal-book-page--saved{display:flex;flex-direction:column;gap:12px}
    .journal-book-page--saved .journal-book-page-heading{margin-bottom:0}
    .journal-book-page--saved .journal-entry-grid{display:grid;grid-template-columns:1fr;gap:8px;max-height:390px;overflow:auto;padding:2px 6px 4px 2px;overscroll-behavior:contain}
    .journal-book-page--saved .journal-entry-card{min-height:130px;padding:13px}
    .journal-book-page--saved .journal-entry-title{margin:8px 0 4px;font-size:13px}
    .journal-book-page--saved .journal-entry-preview,.journal-book-page--saved .journal-entry-full{font-size:10px}
    .journal-book-page--saved .journal-entry-bottom{padding-top:8px}
    .journal-book-page--saved .journal-empty{padding:18px 12px;font-size:11px}
    .journal-book-toolbar{display:flex;align-items:center;gap:12px;margin:0 0 8px;padding:0 12px 9px 22px;border-bottom:1px solid rgba(16,63,50,.09)}
    .journal-book-search{display:flex;align-items:center;flex:0 0 auto;min-width:0;gap:8px;color:#7a8a7f}
    .journal-search-toggle{display:inline-grid!important;width:34px;height:32px;flex:0 0 34px;place-items:center;padding:0;border:1px solid rgba(16,63,50,.12);border-radius:8px;background:rgba(255,253,246,.62);color:#547264}
    .journal-search-toggle svg{display:block;width:17px;height:17px}
    .journal-search-toggle:hover,.journal-search-toggle[aria-expanded=true]{border-color:rgba(16,63,50,.28);background:rgba(16,63,50,.05);color:var(--j-forest)}
    .journal-book-search input{display:block;width:clamp(120px,24vw,240px);min-width:0;border:0;border-bottom:1px solid rgba(16,63,50,.18);outline:0;background:transparent;color:var(--j-text);font-size:12px}
    .journal-book-search input[hidden]{display:none!important}
    .journal-book-search input::placeholder{color:#8e9b90}
    .journal-book-toolbar select{min-height:32px;max-width:112px;border:0;background:transparent;color:#60756a;font-size:11px}
    .journal-book-toolbar :is(input,select):focus-visible{outline:2px solid #dcb65d;outline-offset:3px}
    .journal-form-panel .journal-panel-title h2{font-size:16px}
    .journal-book-page .journal-panel-title h2{font-size:16px}
    .journal-book-page .journal-panel-title p{font-size:10px}
    .journal-book-page--write .journal-form label{font-size:10px}
    .journal-title-input{font-size:16px}
    .journal-form textarea{font-size:15px}
    .journal-writing-feedback{font-size:9px}
    .journal-form-footer{justify-content:flex-end}
    .journal-form-actions{justify-content:flex-end;gap:8px}
    .journal-clear{display:inline-grid;width:34px;height:34px;place-items:center;padding:0;border:1px solid rgba(16,63,50,.12);border-radius:8px;background:rgba(255,253,246,.55);color:#65786d}
    .journal-clear svg{width:17px;height:17px}
    .journal-clear:hover{border-color:rgba(16,63,50,.28);color:var(--j-forest)}
    .journal-submit{min-height:36px;padding:0 13px;border:1px solid rgba(16,63,50,.12);font-size:11px;box-shadow:none}
    .journal-submit svg{width:13px;height:13px}
    .journal-book-control{display:inline-grid;width:38px;height:36px;min-height:36px;place-items:center;padding:0;border:0;border-radius:8px;background:transparent;color:#547264}
    .journal-book-control svg{width:18px;height:18px}
    .journal-book-control:hover:not(:disabled){background:rgba(16,63,50,.06)}
    .journal-book-controls{margin-top:7px}
    @media(max-width:640px){
        .journal-book-toolbar{gap:8px;margin-bottom:6px;padding:0 7px 7px 18px}
        .journal-book-search input{width:clamp(105px,34vw,190px);font-size:13px}
        .journal-search-toggle{width:32px;height:30px;flex-basis:32px}
        .journal-book-toolbar select{max-width:96px;font-size:10px}
        .journal-form-panel .journal-panel-title h2,.journal-book-page .journal-panel-title h2{font-size:15px}
        .journal-book-page .journal-panel-title p{font-size:9px}
        .journal-book-page--saved .journal-entry-title{font-size:13px}
        .journal-book-page--saved .journal-entry-preview,.journal-book-page--saved .journal-entry-full{font-size:10px}
        .journal-book-intro-note{font-size:11px}
        .journal-book-page--write .journal-form label{font-size:9px}
        .journal-title-input{font-size:16px}
        .journal-form textarea{font-size:15px}
        .journal-writing-feedback{font-size:8px}
        .journal-form-footer{padding-top:7px}
        .journal-form-actions{width:auto;display:flex;gap:7px}
        .journal-clear{width:32px;height:32px}
        .journal-submit{width:auto;min-width:0;min-height:34px;gap:5px;padding:0 10px;font-size:10px}
        .journal-submit [data-journal-submit-label]{white-space:nowrap}
        .journal-book-controls{display:flex;justify-content:space-between}
        .journal-book-control{width:34px;height:32px;min-height:32px}
        .journal-book-status{font-size:8px}
    }
    @keyframes journalPageTurn{0%{transform:perspective(900px) rotateY(-5deg);filter:brightness(.97)}55%{transform:perspective(900px) rotateY(2deg);filter:brightness(1.02)}100%{transform:perspective(900px) rotateY(0);filter:brightness(1)}}
    @keyframes journalSavedPageTurn{0%{transform:perspective(900px) rotateY(-9deg);box-shadow:12px 10px 26px rgba(16,63,50,.13)}100%{transform:perspective(900px) rotateY(0);box-shadow:0 9px 24px rgba(16,63,50,.04)}}
    @media(max-width:640px){
        .journal-page{padding:9px 8px 118px!important}
        .journal-heading{align-items:center;gap:6px;margin-bottom:9px}
        .journal-heading>div:first-child{min-width:0}
        .journal-heading .journal-kicker{font-size:8px;letter-spacing:.12em}
        .journal-heading .journal-kicker:before{width:13px}
        .journal-heading h1{margin:4px 0 0;font-size:23px;line-height:1}
        .journal-heading p{display:none}
        .journal-heading-side{width:auto;flex-direction:row;align-items:center;gap:6px}
        .journal-today{font-size:9px}
        .journal-heading-link{min-height:31px;padding:0 8px;font-size:9px}
        .journal-writing-grid{gap:8px}
        .journal-scene{display:none}
        .journal-form-panel{padding:13px 10px 12px 9px;border-radius:14px;background:linear-gradient(90deg,#e7dcc1 0,#e7dcc1 20px,#fffdf6 20px)}
        .journal-form-panel:before{left:4px;width:11px;background-size:11px 26px;background-image:radial-gradient(circle at 50% 12px,#fffdf6 0 3px,transparent 3.5px)}
        .journal-form-panel .journal-panel-title,.journal-form-panel .journal-form{margin-left:0}
        .journal-book-spread{width:300%;gap:0;overflow:visible;border:0;border-radius:0;background:transparent;box-shadow:none;touch-action:pan-y}
        .journal-book-page{flex:0 0 calc(100%/3);min-height:100%;padding:16px 13px 15px 20px;border:0!important;border-radius:7px;background-color:#fffdf6;background-image:repeating-linear-gradient(to bottom,transparent 0,transparent 27px,rgba(16,63,50,.055) 28px)}
        .journal-book-page--intro{justify-content:flex-start;background-image:linear-gradient(90deg,transparent 0,transparent 14px,rgba(185,94,87,.15) 15px,transparent 16px),repeating-linear-gradient(to bottom,transparent 0,transparent 27px,rgba(16,63,50,.055) 28px)}
        .journal-book-page--write{box-shadow:inset 8px 0 14px -14px rgba(54,48,35,.6)}
        .journal-book-page-heading{margin-bottom:11px;padding-bottom:7px;font-size:8px}
        .journal-book-page--saved .journal-book-page-heading{margin-bottom:0}
        .journal-book-page-number{font-size:11px}
        .journal-book-page .journal-panel-title{margin-bottom:12px}
        .journal-book-page .journal-panel-title h2{font-size:18px;line-height:1.15}
        .journal-book-page .journal-panel-title p{display:block;margin-top:5px;font-size:10px;line-height:1.4}
        .journal-book-intro-note{margin-top:22px;padding:8px 9px;font-size:12px}
        .journal-book-page--write .journal-form-footer{margin-top:11px}
        .journal-book-page--saved{gap:9px}
        .journal-book-page--saved .journal-entry-grid{max-height:48vh;min-height:0}
        .journal-panel-title{margin-bottom:9px}
        .journal-panel-title .journal-kicker{font-size:8px}
        .journal-panel-title h2{margin-top:4px;font-size:17px;line-height:1.15}
        .journal-panel-title p{display:none}
        .journal-private-pill{padding:4px 6px;font-size:8px}
        .journal-form label{margin-bottom:4px;font-size:10px}
        .journal-title-input{margin-bottom:11px;padding:5px 0 7px;font-size:15px}
        .journal-form textarea{min-height:145px;padding:9px 5px 12px 20px;font-size:14px;line-height:1.65;background-image:linear-gradient(90deg,transparent 14px,rgba(185,94,87,.16) 14px,rgba(185,94,87,.16) 15px,transparent 15px),repeating-linear-gradient(to bottom,transparent 0,transparent calc(1.65em - 1px),rgba(16,63,50,.10) calc(1.65em - 1px),rgba(16,63,50,.10) 1.65em)}
        .journal-writing-feedback{gap:6px;margin-top:4px;font-size:9px}
        .journal-form-footer{padding-top:10px;gap:9px}
        .journal-form-actions{gap:5px}
        .journal-clear,.journal-cancel-edit{min-height:34px;padding:0 5px;font-size:10px}
        .journal-submit{min-height:36px;padding:0 10px;font-size:11px}
        .journal-prompt-disclosure summary{min-height:42px;padding:9px 12px;font-size:11px}
        .journal-privacy{padding:3px 4px}
        .journal-privacy strong{font-size:10px}
        .journal-privacy p{font-size:9px}
        .journal-recent{margin-top:12px}
        .journal-section-heading{margin-bottom:8px}
        .journal-tools input,.journal-tools select{min-height:36px;font-size:10px}
        .journal-entry-grid{gap:8px}
        .journal-entry-card{min-height:145px;padding:13px}
        .journal-entry-title{margin-top:8px;font-size:15px}
        .journal-entry-preview,.journal-entry-full{font-size:11px}
        .journal-entry-bottom{padding-top:9px}
    }
    @media(max-width:390px){
        .journal-heading h1{font-size:21px}
        .journal-heading-side{gap:4px}
        .journal-heading-link{min-height:29px;padding:0 6px}
        .journal-private-pill{max-width:90px;white-space:normal;text-align:center}
        .journal-form textarea{min-height:130px}
    }
    @media(max-width:640px){
        .journal-page{width:100%;min-width:0;padding:9px clamp(8px,2.5vw,14px) calc(140px + env(safe-area-inset-bottom))!important}
        .journal-writing-grid,.journal-form-panel,.journal-book-form,.journal-book-page{min-width:0;max-width:100%}
        .journal-book-spread{min-width:0}
        .journal-form-panel{padding-right:clamp(10px,3vw,16px)}
        .journal-book-form{width:100%;overflow:hidden}
        .journal-book-page{padding-right:clamp(10px,3.5vw,18px);padding-left:clamp(17px,5vw,24px)}
        .journal-book-page--write{overflow-wrap:anywhere}
        .journal-title-input,.journal-form textarea{width:100%;font-size:16px}
        .journal-form textarea{min-height:clamp(140px,34vh,220px);max-width:100%;resize:vertical}
        .journal-writing-feedback{align-items:flex-start;line-height:1.4}
        .journal-feedback-message{min-width:0}
        .journal-writing-feedback>[data-journal-count]{flex:0 0 auto;white-space:nowrap}
        .journal-form-footer{width:100%;align-items:stretch}
        .journal-form-actions{display:grid;width:100%;grid-template-columns:auto auto minmax(0,1fr);gap:6px}
        .journal-clear,.journal-cancel-edit{min-width:0;padding:0 5px;white-space:nowrap}
        .journal-submit{width:100%;min-width:0;justify-content:center;gap:5px;padding:0 8px;white-space:nowrap}
        .journal-submit [data-journal-submit-label]{min-width:0;white-space:nowrap}
        .journal-book-controls{display:grid;width:100%;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);gap:6px}
        .journal-book-control{min-width:0;min-height:42px;padding:0 clamp(5px,2vw,12px);white-space:nowrap;font-size:clamp(10px,2.8vw,12px)}
        .journal-book-status{white-space:nowrap;text-align:center;font-size:clamp(8px,2.4vw,10px)}
        .journal-book-page--saved .journal-entry-grid{max-height:min(48vh,360px)}
        .journal-entry-meta,.journal-entry-bottom{flex-wrap:wrap}
    }
    @media(max-width:380px){
        .journal-heading h1{font-size:20px}
        .journal-heading-side{flex-wrap:wrap}
        .journal-form-actions{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}
        .journal-submit{grid-column:1/-1;min-height:42px}
        .journal-book-control{gap:3px;padding-inline:4px}
        .journal-book-page .journal-panel-title{gap:8px}
        .journal-private-pill{max-width:76px}
    }
    @media(max-width:640px){
        .journal-form-panel .journal-panel-title h2,.journal-book-page .journal-panel-title h2{font-size:15px}
        .journal-book-page .journal-panel-title p{font-size:9px}
        .journal-book-page--write .journal-form label{font-size:9px}
        .journal-title-input,.journal-form textarea{font-size:16px}
        .journal-writing-feedback{font-size:8px}
        .journal-book-toolbar{gap:8px;margin-bottom:6px;padding:0 7px 7px 18px}
        .journal-book-search input{font-size:14px}
        .journal-book-toolbar select{max-width:96px;font-size:10px}
        .journal-form-footer{width:100%;padding-top:7px}
        .journal-form-actions{display:flex;width:100%;justify-content:flex-end;gap:7px}
        .journal-clear{width:32px;height:32px;min-height:32px;padding:0}
        .journal-submit{width:auto;min-width:0;min-height:34px;grid-column:auto;gap:5px;padding:0 10px;font-size:10px}
        .journal-submit [data-journal-submit-label]{white-space:nowrap}
        .journal-book-controls{display:flex;justify-content:space-between;margin-top:7px}
        .journal-book-control{width:34px;height:32px;min-height:32px;padding:0;border:0;background:transparent}
        .journal-book-control svg{width:18px;height:18px}
        .journal-book-status{font-size:8px}
    }
    @media(max-width:990px){
        body.student-header-layout:has(.journal-page) .app-main{padding-bottom:0!important}
        body.student-header-layout:has(.journal-page) .content-wrapper{padding-bottom:calc(76px + env(safe-area-inset-bottom))!important}
        .journal-page{padding-bottom:0!important}
    }
    @media(prefers-reduced-motion:reduce){.journal-form-panel.is-turning,.journal-entry-card.is-turning{animation:none}}
</style>

<div class="journal-page">
    <header class="journal-heading"><div><span class="journal-kicker">Your space to reflect</span><h1>My Journal</h1><p>Take a moment. Write what happened, what you felt, or what you need.</p></div><div class="journal-heading-side"><span class="journal-today">{{ now()->format('D, M j') }}</span><a href="{{ route('student.entries') }}" class="journal-heading-link">All entries <span aria-hidden="true">&rarr;</span></a></div></header>
    @if(session('success'))<div class="journal-notice success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="journal-notice error" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="journal-notice error" role="alert">Please review your reflection before saving.<ul class="journal-error-list">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="journal-writing-grid" aria-label="Write a new reflection">
        <figure class="journal-scene"><img src="{{ asset('images/wellness/home-path-journal-v1.webp') }}" alt="An open journal beside a window overlooking green hills" width="1200" height="675" decoding="async"><figcaption>Begin with one moment. The rest can follow.</figcaption></figure>
        <article class="journal-panel journal-form-panel" data-journal-form-panel data-journal-page-turn>
            <form class="journal-form journal-book-form" method="POST" action="{{ route('student.store-entry') }}" data-journal-form>
                @csrf
                <input type="hidden" name="journal_origin" value="1">
                <input type="hidden" name="_method" value="PUT" data-journal-method disabled>
                <div class="journal-book-toolbar" aria-label="Search saved entries">
                    <label class="sr-only" for="journal-search">Search saved entries</label>
                    <span class="journal-book-search"><button type="button" class="journal-search-toggle" data-journal-search-toggle aria-label="Search entries" aria-expanded="false" aria-controls="journal-search" title="Search entries"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg></button><input id="journal-search" type="search" placeholder="Search entries..." data-journal-search hidden></span>
                    <label class="sr-only" for="journal-sort">Sort saved entries</label>
                    <select id="journal-sort" data-journal-sort aria-label="Sort saved entries"><option value="newest">Newest</option><option value="oldest">Oldest</option></select>
                </div>
                <div class="journal-book-spread" data-journal-book>
                    <section class="journal-book-page journal-book-page--intro" data-journal-book-page="0" aria-label="Journal introduction">
                        <div>
                            <div class="journal-panel-title"><div><span class="journal-kicker">New page</span><h2 data-journal-form-title>What's on your mind today?</h2><p data-journal-form-description>No perfect words needed. Start wherever you are.</p><span class="journal-edit-badge">Editing a saved reflection</span></div><span class="journal-private-pill"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 17v.01M7 10V8a5 5 0 0110 0v2m-9 0h8a2 2 0 01-2 2v6a2 2 0 01-2-2H8a2 2 0 01-2-2v-6a2 2 0 012-2z"/></svg>For your account</span></div>
                        </div>
                        <p class="journal-book-intro-note">A quiet moment for you. Turn the page when you're ready to write.</p>
                    </section>
                    <section class="journal-book-page journal-book-page--write" data-journal-book-page="1" aria-label="Journal writing page" aria-hidden="true" inert>
                        <div class="journal-book-page-heading"><span data-journal-writing-heading>Today's entry</span><span class="journal-book-page-number">02</span></div>
                        <label for="journal-entry-title">Give this moment a title <em>(optional)</em></label><input id="journal-entry-title" class="journal-title-input" name="entry_title" maxlength="120" value="{{ old('entry_title') }}" placeholder="A small title for this reflection" data-journal-title>
                        <label for="journal-entry-text">Today, I've been thinking about...</label><textarea id="journal-entry-text" name="entry_text" maxlength="5000" required data-journal-editor placeholder="Let the first sentence be simple. You can always add more.">{{ old('entry_text') }}</textarea><div class="journal-writing-feedback"><span class="journal-feedback-message" data-journal-feedback>Writing can begin with one honest sentence.</span><span data-journal-count>0 / 5000</span></div>
                        <div class="journal-form-footer"><div class="journal-form-actions"><button type="button" class="journal-cancel-edit" data-journal-cancel>Cancel edit</button><button type="reset" class="journal-clear" aria-label="Clear entry" title="Clear entry"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3.8 14.6 8.9-10a2 2 0 0 1 1.5-.7h3.5a2 2 0 0 1 1.5 3.3l-8.5 9.5H7a2 2 0 0 1-1.5-.7l-1.7-1.4Z"/><path d="m9.2 8.6 7.2 6.4M8 20h12"/></svg></button><button type="submit" class="journal-submit" data-journal-submit aria-label="Save journal entry"><span data-journal-submit-label>Save</span><span class="journal-loading" aria-hidden="true">...</span><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M5 12h13m-5-5 5 5-5 5"/></svg></button></div></div>
                    </section>
                    <section class="journal-book-page journal-book-page--saved" data-journal-book-page="2" aria-label="Saved journal entries" aria-hidden="true" inert>
                        <div class="journal-book-page-heading"><span>Saved entries</span><span class="journal-book-page-number">03</span></div>
                        @if($recentEntries->count() > 0)
                            <div class="journal-entry-grid" data-journal-entries>
                                @foreach($recentEntries as $entry)
                                    @php
                                        $entryText=trim((string)$entry->entry_text);
                                        $entryContext=is_array($entry->conversation_context)?$entry->conversation_context:[];
                                        $entryTitle=trim((string)($entryContext['title']??''));
                                        $entryTitle=$entryTitle?:trim(explode("\n",$entryText)[0]??'');
                                        $entryTitle=$entryTitle?(strlen($entryTitle)>62?substr($entryTitle,0,59).'...':$entryTitle):'A quiet check-in';
                                        $emotion=$entry->detected_emotion?ucfirst($entry->detected_emotion):'Not labeled';
                                    @endphp
                                    <article class="journal-entry-card" data-journal-entry data-entry-text="{{ strtolower($entryText) }}" data-entry-time="{{ optional($entry->created_at)->timestamp ?? 0 }}" data-entry-title="{{ $entryTitle }}" data-entry-body="{{ $entryText }}" data-update-url="{{ route('student.journal.update',$entry->id) }}"><div class="journal-entry-meta"><span>{{ optional($entry->created_at)->format('M d, Y') }}</span><span>Private entry</span></div><h3 class="journal-entry-title">{{ $entryTitle }}</h3><p class="journal-entry-preview">{{ $entryText }}</p><p class="journal-entry-full">{{ $entryText }}</p><div class="journal-entry-bottom"><span class="journal-emotion" title="AI-estimated emotion label; not a clinical measurement.">{{ $emotion }}</span><div class="journal-entry-actions"><button type="button" class="journal-entry-open" data-journal-open aria-expanded="false">Open</button><button type="button" class="journal-entry-edit" data-journal-edit>Continue writing</button></div></div></article>
                                @endforeach
                            </div>
                            <div class="journal-empty" data-journal-no-results hidden><strong>No matching entries</strong><span>Try a different word or clear your search.</span></div>
                        @else
                            <div class="journal-empty"><strong>Your journal is ready when you are.</strong><span>Start with a sentence, a feeling, or something that happened today.</span></div>
                        @endif
                    </section>
                </div>
                <div class="journal-book-controls" aria-label="Journal page controls">
                    <button type="button" class="journal-book-control" data-journal-book-prev aria-label="Previous journal page" title="Previous page" disabled><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>
                    <span class="journal-book-status" data-journal-book-status aria-live="polite">Pages 1–2 of 3</span>
                    <button type="button" class="journal-book-control" data-journal-book-next aria-label="Next journal page" title="Next page"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
                </div>
            </form>
        </article>
        <details class="journal-prompt-disclosure"><summary>Need a starting point? <span class="sr-only">Show optional writing prompts</span></summary><div class="journal-prompt-content"><div class="journal-prompts"><span class="journal-kicker">A gentle nudge</span><h2>One sentence is enough.</h2><p>Choose a prompt, or keep writing in your own way.</p><div class="journal-prompt-card"><span class="journal-prompt-index" data-journal-prompt-index>01 / 03</span><span class="journal-prompt-text" data-journal-prompt-text>One thing that's been on my mind lately is...</span><div class="journal-prompt-actions"><button type="button" class="journal-prompt-action" data-journal-next-prompt>New prompt</button><button type="button" class="journal-prompt-action" data-journal-use-prompt data-reflection-prompt>Use this prompt</button></div></div></div></div></details>
        <div class="journal-privacy"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 3v18m0-18 4 4m-4-4-4 4M5 15h3a4 4 0 004-4V8m7 1h-3a4 4 0 00-4 4v3"/></svg><div><strong>How saving works</strong><p>Your entry is saved to your account and analyzed by MAGI. It is not posted to Community. Existing safety protections still apply.</p></div></div>
    </section>
</div>

<script>
(() => {
    const prompts=["One thing that's been on my mind lately is...",'A feeling I want to make room for is...','If I could be honest with myself, I would say...'];
    const form=document.querySelector('[data-journal-form]'),panel=document.querySelector('[data-journal-form-panel]'),book=document.querySelector('[data-journal-book]'),bookPages=[...document.querySelectorAll('[data-journal-book-page]')],bookPrev=document.querySelector('[data-journal-book-prev]'),bookNext=document.querySelector('[data-journal-book-next]'),bookStatus=document.querySelector('[data-journal-book-status]'),writingHeading=document.querySelector('[data-journal-writing-heading]'),editor=document.querySelector('[data-journal-editor]'),titleInput=document.querySelector('[data-journal-title]'),methodInput=document.querySelector('[data-journal-method]'),submit=document.querySelector('[data-journal-submit]'),submitLabel=document.querySelector('[data-journal-submit-label]'),feedback=document.querySelector('[data-journal-feedback]'),count=document.querySelector('[data-journal-count]'),formTitle=document.querySelector('[data-journal-form-title]'),formDescription=document.querySelector('[data-journal-form-description]'),promptText=document.querySelector('[data-journal-prompt-text]'),promptIndex=document.querySelector('[data-journal-prompt-index]');
    let promptPosition=0;
    let activeBookPage=0;
    const isMobileBook=()=>window.matchMedia('(max-width: 640px)').matches;
    const setBookPage=(page,animate=true)=>{if(!book||bookPages.length<2)return;const mobile=isMobileBook(),lastPage=Math.max(0,bookPages.length-(mobile?1:2));activeBookPage=Math.max(0,Math.min(lastPage,page));book.style.transform=`translateX(-${activeBookPage*(100/bookPages.length)}%)`;bookPages.forEach((bookPage,index)=>{const visible=mobile?index===activeBookPage:index>=activeBookPage&&index<activeBookPage+2;const hidden=!visible;bookPage.setAttribute('aria-hidden',hidden?'true':'false');bookPage.inert=hidden;});if(bookPrev)bookPrev.disabled=activeBookPage===0;if(bookNext)bookNext.disabled=activeBookPage===lastPage;if(bookStatus)bookStatus.textContent=mobile?`Page ${activeBookPage+1} of ${bookPages.length}`:`Pages ${activeBookPage+1}–${Math.min(activeBookPage+2,bookPages.length)} of ${bookPages.length}`;if(animate)turnPage(panel);};
    bookPrev?.addEventListener('click',()=>setBookPage(activeBookPage-1));
    bookNext?.addEventListener('click',()=>setBookPage(activeBookPage+1));
    const bookBreakpoint=window.matchMedia('(max-width: 640px)');
    bookBreakpoint.addEventListener('change',()=>setBookPage(activeBookPage,false));
    let touchStart=null;
    book?.addEventListener('touchstart',(event)=>{const touch=event.changedTouches[0];touchStart={x:touch.clientX,y:touch.clientY,target:event.target};},{passive:true});
    book?.addEventListener('touchend',(event)=>{if(!touchStart)return;const touch=event.changedTouches[0],deltaX=touch.clientX-touchStart.x,deltaY=touch.clientY-touchStart.y;const startedOnControl=touchStart.target.closest('input,textarea,button,select');if(isMobileBook()&&!startedOnControl&&Math.abs(deltaX)>55&&Math.abs(deltaX)>Math.abs(deltaY)*1.25)setBookPage(activeBookPage+(deltaX<0?1:-1));touchStart=null;},{passive:true});
    setBookPage(0,false);
    const promptDisclosure=document.querySelector('.journal-prompt-disclosure');promptDisclosure?.addEventListener('toggle',()=>{const assistiveText=promptDisclosure.querySelector('.sr-only');if(assistiveText)assistiveText.textContent=promptDisclosure.open?'Hide optional writing prompts':'Show optional writing prompts';});
    const insertText=(text)=>{if(!editor||!text)return;editor.value=editor.value.trim()?`${editor.value.trim()}\n\n${text} `:`${text} `;editor.focus();editor.setSelectionRange(editor.value.length,editor.value.length);updateFeedback();};
    const updateFeedback=()=>{if(!editor)return;const length=editor.value.length;if(count)count.textContent=`${length} / 5000`;if(feedback){feedback.classList.toggle('is-ready',length>=20);feedback.textContent=length===0?'Writing can begin with one honest sentence.':(length<20?'A little more detail can help you remember this moment.':'That is a thoughtful start. Keep going if it feels useful.');}};
    const renderPrompt=()=>{promptPosition=promptPosition%prompts.length;if(promptText)promptText.textContent=prompts[promptPosition];if(promptIndex)promptIndex.textContent=`${String(promptPosition+1).padStart(2,'0')} / ${String(prompts.length).padStart(2,'0')}`;};
    const turnPage=(page)=>{if(!page)return;page.classList.remove('is-turning');void page.offsetWidth;page.classList.add('is-turning');window.setTimeout(()=>page.classList.remove('is-turning'),520);};
    const resetEditor=()=>{if(!form||!panel)return;panel.classList.remove('is-editing');form.action="{{ route('student.store-entry') }}";if(methodInput)methodInput.disabled=true;if(submitLabel)submitLabel.textContent='Save';if(submit)submit.setAttribute('aria-label','Save journal entry');if(writingHeading)writingHeading.textContent="Today's entry";if(formTitle)formTitle.textContent="What's on your mind today?";if(formDescription)formDescription.textContent='No perfect words needed. Start wherever you are.';form.reset();setBookPage(0,false);updateFeedback();};
    const editEntry=(card)=>{if(!form||!panel||!card)return;panel.classList.add('is-editing');form.action=card.dataset.updateUrl;if(methodInput)methodInput.disabled=false;if(titleInput)titleInput.value=card.dataset.entryTitle||'';if(editor)editor.value=card.dataset.entryBody||'';if(formTitle)formTitle.textContent='Continue your reflection.';if(formDescription)formDescription.textContent='Edit your saved words. This will not trigger a new AI analysis.';if(writingHeading)writingHeading.textContent='Editing saved entry';if(submitLabel)submitLabel.textContent='Save changes';if(submit)submit.setAttribute('aria-label','Save changes to journal entry');setBookPage(1,false);updateFeedback();panel.scrollIntoView({behavior:'smooth',block:'start'});setTimeout(()=>editor?.focus(),250);};
    document.querySelector('[data-journal-next-prompt]')?.addEventListener('click',()=>{promptPosition+=1;renderPrompt();});document.querySelector('[data-journal-use-prompt]')?.addEventListener('click',()=>insertText(promptText?.textContent||''));document.querySelector('[data-journal-cancel]')?.addEventListener('click',resetEditor);editor?.addEventListener('input',updateFeedback);form?.addEventListener('reset',()=>setTimeout(updateFeedback,0));form?.addEventListener('submit',()=>{submit?.setAttribute('disabled','disabled');submit?.classList.add('is-loading');});document.querySelectorAll('[data-journal-open]').forEach((button)=>button.addEventListener('click',()=>{const card=button.closest('[data-journal-entry]');const open=card?.classList.toggle('is-open');button.textContent=open?'Close':'Open';button.setAttribute('aria-expanded',open?'true':'false');turnPage(card);}));document.querySelectorAll('[data-journal-edit]').forEach((button)=>button.addEventListener('click',()=>editEntry(button.closest('[data-journal-entry]'))));
    const search=document.querySelector('[data-journal-search]'),searchToggle=document.querySelector('[data-journal-search-toggle]'),searchToolbar=document.querySelector('.journal-book-toolbar'),sort=document.querySelector('[data-journal-sort]'),grid=document.querySelector('[data-journal-entries]'),noResults=document.querySelector('[data-journal-no-results]');
    const refreshEntries=()=>{if(!grid)return;const query=(search?.value||'').trim().toLowerCase();const cards=[...grid.querySelectorAll('[data-journal-entry]')];cards.sort((a,b)=>{const delta=Number(a.dataset.entryTime||0)-Number(b.dataset.entryTime||0);return sort?.value==='oldest'?delta:-delta;});cards.forEach((card)=>{const searchable=`${card.dataset.entryTitle||''} ${card.dataset.entryText||''}`.toLowerCase();card.hidden=!!query&&!searchable.includes(query);grid.appendChild(card);});if(noResults)noResults.hidden=cards.some((card)=>!card.hidden)||!query;};
    const setSearchOpen=(open)=>{if(!search||!searchToggle)return;search.hidden=!open;searchToggle.setAttribute('aria-expanded',open?'true':'false');searchToggle.setAttribute('aria-label',open?'Close entry search':'Search entries');searchToggle.title=open?'Close entry search':'Search entries';searchToolbar?.classList.toggle('is-search-open',open);if(open)search.focus();else{search.value='';refreshEntries();searchToggle.focus();}};
    searchToggle?.addEventListener('click',()=>setSearchOpen(search?.hidden??true));search?.addEventListener('input',refreshEntries);search?.addEventListener('keydown',(event)=>{if(event.key==='Escape'){event.preventDefault();setSearchOpen(false);}else if(event.key==='Enter')event.preventDefault();});sort?.addEventListener('change',refreshEntries);renderPrompt();updateFeedback();
})();
</script>
@endsection
