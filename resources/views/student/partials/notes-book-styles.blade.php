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
    /* Notes use the original notebook styling, with as many pages as needed. */
    .notes-book .journal-book-spread{width:calc(var(--note-page-count) * 50%);align-items:stretch;gap:0}
    .notes-book .journal-book-page{flex:0 0 calc(100% / var(--note-page-count))}
    .notes-book .journal-book-form{overflow:hidden}
    .notes-book .journal-form-panel .journal-form{margin-left:0}
    .notes-book .journal-book-page--saved .notes-page-text{white-space:pre-wrap;overflow-wrap:anywhere;overflow-y:auto;max-height:360px;margin:0;color:#314e42;font-size:14px;line-height:1.65;overscroll-behavior:contain}
    .notes-book .journal-book-page--saved h3{margin:0;font-family:Georgia,"Times New Roman",serif;font-size:19px;overflow-wrap:anywhere}
    .notes-book .notes-page-meta{font-size:11px;color:#71847b}
    .notes-book .notes-page-actions{display:flex;align-items:center;gap:16px;flex-wrap:wrap;margin-top:auto;padding-top:16px;font-size:12px}
    .notes-book .notes-page-actions a,.notes-book .notes-page-actions summary{color:#286c55;font-weight:700;cursor:pointer}
    .notes-book .notes-delete summary{color:#a43f39}
    .notes-book .notes-delete p{font-size:12px;line-height:1.5}
    .notes-book .notes-delete button{min-height:40px;padding:8px 12px;border:0;border-radius:8px;background:#9c3935;color:#fff;font-weight:700;cursor:pointer}
    .notes-book .notes-search-form{display:flex;align-items:center;gap:8px;margin-bottom:12px;padding-left:18px}
    .notes-book .notes-search-form input{min-width:0;flex:1;min-height:40px;padding:8px 10px;border:1px solid rgba(16,63,50,.18);border-radius:8px;background:#fffdf8;font:inherit;font-size:13px}
    .notes-book .notes-search-form button{min-height:40px;padding:0 12px;border:1px solid rgba(16,63,50,.18);border-radius:8px;background:#fffdf8;color:#174f3f;font-weight:700;cursor:pointer}
    .notes-book .notes-extra-pages{display:flex;gap:18px;flex-wrap:wrap;margin-top:12px;font-size:12px;font-weight:700}
    .notes-book .notes-draft-warning:not([hidden]){margin:0 0 12px;padding:10px 12px;border:1px solid #ead3a0;border-radius:9px;background:#fff9e9;color:#70541c;font-size:12px;line-height:1.45}
    .notes-book .notes-draft-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:9px}
    .notes-book .notes-draft-actions button{min-height:40px;padding:7px 10px;border:1px solid #d5bc80;border-radius:8px;background:#fffdf6;color:#70541c;font-size:12px;font-weight:700;cursor:pointer}
    .notes-book .notes-count{margin:7px 0 0;color:#71847b;font-size:11px;text-align:right}
    .notes-book .journal-book-control{min-width:42px;min-height:42px;cursor:pointer}
    @media(max-width:640px){
        .notes-book .journal-book-spread{width:calc(var(--note-page-count) * 100%)}
        .notes-book .notes-search-form{padding-left:14px}
        .notes-book .notes-page-text{max-height:45vh}
        .notes-book .journal-book-page-heading,.notes-book .journal-book-page--write .journal-form label{font-size:12px}
        .notes-book .journal-writing-feedback,.notes-book .journal-book-status{font-size:11px}
        .notes-book .journal-submit{min-height:42px;padding:0 14px;font-size:13px}
        .notes-book .journal-book-control{width:42px;height:42px;min-height:42px}
    }
</style>
