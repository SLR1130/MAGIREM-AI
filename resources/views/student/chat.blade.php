@extends('layouts.app')

@section('title', 'MAGI · MAGIREM AI')

@section('content')
<style>
    :root {
        --mc-forest:#103f32;
        --mc-forest-2:#174f3f;
        --mc-emerald:#236b55;
        --mc-emerald-soft:#4d9d7b;
        --mc-mint:#e6f1eb;
        --mc-mint-2:#d8ebe2;
        --mc-ivory:#f8faf7;
        --mc-paper:#fffef9;
        --mc-white:#fff;
        --mc-gold:#f4c84e;
        --mc-text:#263a33;
        --mc-muted:#6d8279;
        --mc-line:rgba(16,63,50,.11);
        --mc-line-strong:rgba(16,63,50,.18);
        --mc-shadow-sm:0 12px 32px rgba(16,63,50,.07);
        --mc-shadow-md:0 26px 68px rgba(16,63,50,.12);
        --mc-ease:cubic-bezier(.22,1,.36,1);
        --text-muted:#82948c;
    }


    /* ======================================================================
       IMMERSIVE CHAT SHELL V3
       AI Chat owns its own header. On this route the global application
       header is removed to avoid duplicated profile/notification controls
       and the clipped page-title artifact beside the sidebar.
       ====================================================================== */
    body.student-header-layout:has(.msc-chat) {
        min-height: 100dvh !important;
        height: 100dvh !important;
        overflow: hidden !important;
    }

    body.student-header-layout:has(.msc-chat) .app-main {
        min-height: 100dvh !important;
        height: 100dvh !important;
        padding: 0 !important;
        overflow: hidden !important;
    }

    body:has(.msc-chat) .content-wrapper {
        max-width: none !important;
        width: 100% !important;
        height: 100dvh !important;
        min-height: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        overflow: hidden !important;
    }

    /* Keep the global left sidebar as the only account/profile surface. */
    body:has(.msc-chat) .app-sidebar {
        min-height: 100dvh !important;
        height: 100dvh !important;
        overflow: hidden !important;
    }

    /* Prevent labels inside the persistent app sidebar from spilling into
       the chat canvas on narrower desktop widths. */
    body:has(.msc-chat) .app-sidebar a,
    body:has(.msc-chat) .app-sidebar button {
        min-width: 0;
        max-width: 100%;
    }

    body:has(.msc-chat) .app-sidebar a > span:last-child,
    body:has(.msc-chat) .app-sidebar button > span:last-child {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    body:has(.msc-chat) .content-wrapper {
        max-width:none !important;
        width:100% !important;
        padding:0 !important;
        margin:0 !important;
    }
    body:has(.msc-chat) .app-main { overflow:hidden; }

    .msc-chat,
    .msc-chat *,
    .msc-chat *::before,
    .msc-chat *::after { box-sizing:border-box; }

    .chat-wrapper.msc-chat {
        display:grid;
        grid-template-columns:286px minmax(0,1fr);
        width:100%;
        height:100dvh;
        min-height:620px;
        overflow:hidden;
        background:
            radial-gradient(circle at 86% 0%,rgba(216,235,226,.75),transparent 30rem),
            var(--mc-ivory);
        color:var(--mc-text);
        font-family:Inter,"Plus Jakarta Sans",ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
    }

    /* ========== CONVERSATION RAIL ========== */
    .conversation-sidebar {
        min-width:0;
        display:flex;
        flex-direction:column;
        overflow:hidden;
        border-right:1px solid var(--mc-line);
        background:rgba(255,255,255,.82);
        backdrop-filter:blur(18px);
        -webkit-backdrop-filter:blur(18px);
    }

    .sb-profile {
        display:flex;
        align-items:center;
        gap:11px;
        min-height:72px;
        padding:14px 16px;
        border-bottom:1px solid var(--mc-line);
    }
    .sb-avatar {
        width:38px;height:38px;flex:0 0 auto;
        display:grid;place-items:center;
        border-radius:13px;
        background:var(--mc-forest);
        color:#fff;
        font-size:13px;font-weight:800;
        box-shadow:0 8px 20px rgba(16,63,50,.14);
    }
    .sb-user-info { min-width:0; }
    .sb-user-name { margin:0;color:var(--mc-forest);font-size:12px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; }
    .sb-user-meta { margin:3px 0 0;color:var(--mc-muted);font-size:10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; }

    .sb-accordion { flex:1;overflow:auto;padding:8px;scrollbar-width:thin;scrollbar-color:rgba(35,107,85,.22) transparent; }
    .sb-acc-item { margin-bottom:4px;border:1px solid transparent;border-radius:14px;overflow:hidden;transition:all .2s var(--mc-ease); }
    .sb-acc-item.open { border-color:var(--mc-line);background:rgba(248,250,247,.86); }
    .sb-acc-trigger {
        width:100%;min-height:44px;display:flex;align-items:center;gap:9px;padding:0 10px;
        border:0;background:transparent;color:#61766d;text-align:left;font:inherit;font-size:11px;font-weight:750;cursor:pointer;
        border-radius:12px;transition:all .2s var(--mc-ease);
    }
    .sb-acc-trigger:hover { background:var(--mc-mint);color:var(--mc-forest); }
    .sb-acc-item.open .sb-acc-trigger { color:var(--mc-forest); }
    .sb-acc-icon { width:30px;height:30px;display:grid;place-items:center;flex:0 0 auto;border-radius:10px;background:#fff;color:var(--mc-emerald);box-shadow:0 6px 14px rgba(16,63,50,.05); }
    .sb-acc-icon svg { width:15px;height:15px; }
    .sb-acc-label { flex:1; }
    .sb-acc-preview { padding:2px 7px;border-radius:999px;background:var(--mc-mint);color:var(--mc-emerald);font-size:9px;font-weight:800; }
    .sb-acc-chevron { width:13px;height:13px;color:#94a49d;transition:transform .22s var(--mc-ease); }
    .sb-acc-item.open .sb-acc-chevron { transform:rotate(180deg); }
    .sb-acc-body { max-height:0;overflow:hidden;transition:max-height .32s var(--mc-ease); }
    .sb-acc-item.open .sb-acc-body { max-height:620px; }

    .sb-wellness-inner { padding:2px 10px 14px; }
    .sb-score-row { display:flex;align-items:baseline;gap:3px;margin:9px 0 10px; }
    .sb-score-num { color:var(--mc-forest);font-size:26px;font-weight:800;letter-spacing:-.04em; }
    .sb-score-denom { color:var(--mc-muted);font-size:10px; }
    .sb-score-badge { margin-left:auto;padding:3px 7px;border-radius:999px;background:var(--mc-mint);color:var(--mc-emerald);font-size:8px;font-weight:850;text-transform:uppercase;letter-spacing:.06em; }
    .sb-bar-track { position:relative;height:6px;margin-bottom:5px;border-radius:999px;background:#e8f0ec; }
    .sb-bar-fill { height:100%;border-radius:inherit;background:linear-gradient(90deg,var(--mc-emerald),var(--mc-gold));transition:width .7s var(--mc-ease),background .25s ease; }
    .sb-bar-marker { position:absolute;top:-2px;width:1px;height:10px;background:rgba(16,63,50,.16); }
    .sb-bar-marker-red { background:rgba(181,68,59,.34); }
    .sb-bar-scale { display:flex;justify-content:space-between;margin-bottom:8px;color:#95a69e;font-size:8px; }
    .sb-wellness-desc,.sb-wellness-note { margin:0 0 7px;color:var(--mc-muted);font-size:9.5px;line-height:1.55; }
    .sb-wellness-link { color:var(--mc-emerald)!important;text-decoration:none;font-size:9.5px;font-weight:800; }

    .sb-conv-inner { padding:3px 4px 10px; }
    .new-chat-btn {
        width:100%;min-height:39px;display:flex;align-items:center;justify-content:center;gap:7px;margin-bottom:8px;
        border:0;border-radius:11px;background:var(--mc-forest);color:#fff;font:inherit;font-size:10px;font-weight:800;cursor:pointer;
        box-shadow:0 8px 20px rgba(16,63,50,.13);transition:all .2s var(--mc-ease);
    }
    .new-chat-btn:hover { transform:translateY(-1px);box-shadow:0 12px 26px rgba(16,63,50,.18); }
    .new-chat-btn svg { width:14px;height:14px; }

    .conversations-list { display:flex;flex-direction:column;gap:3px; }
    .conversation-item { display:flex;align-items:center;gap:5px;padding:8px;border-radius:11px;cursor:pointer;border:1px solid transparent;transition:all .2s var(--mc-ease); }
    .conversation-item:hover { background:var(--mc-mint); }
    .conversation-item.active { background:#edf6f1;border-color:rgba(35,107,85,.14); }
    .conversation-content { min-width:0;flex:1; }
    .conversation-title { overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--mc-forest);font-size:9.5px;font-weight:750; }
    .conversation-time { margin-top:2px;color:#95a59e;font-size:8px; }
    .conversation-delete-btn { width:26px;height:26px;flex:0 0 auto;display:grid;place-items:center;border:0;border-radius:8px;background:transparent;color:#9aaba4;cursor:pointer;opacity:.6;transition:all .2s ease; }
    .conversation-delete-btn:hover { opacity:1;background:#fff1ef;color:#a64a43; }
    .conversation-delete-btn svg { width:13px;height:13px; }

    .sb-links-inner { display:flex;flex-direction:column;gap:2px;padding:2px 4px 10px; }
    .sb-link { display:flex;align-items:center;gap:8px;min-height:36px;padding:0 9px;border-radius:10px;color:#647970!important;text-decoration:none;font-size:9.5px;font-weight:700;transition:all .2s ease; }
    .sb-link:hover { background:var(--mc-mint);color:var(--mc-forest)!important; }
    .sb-link svg { width:14px;height:14px;color:var(--mc-emerald); }

    /* ========== MAIN CHAT ========== */
    .chat-main { min-width:0;display:flex;flex-direction:column;overflow:hidden;background:rgba(248,250,247,.68); }

    .chat-header {
        min-height:72px;display:flex;align-items:center;justify-content:space-between;gap:20px;padding:12px 22px;
        border-bottom:1px solid var(--mc-line);background:rgba(255,255,255,.86);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);
    }
    .header-left,.header-right { display:flex;align-items:center;gap:11px; }
    .chat-header > .header-left > .magi-avatar { margin-inline:1px; }
    .ai-back-link { display:inline-flex;align-items:center;gap:5px;color:#597067;text-decoration:none;font-size:10px;font-weight:780;white-space:nowrap; }
    .ai-back-link:hover,.ai-back-link:focus-visible { color:var(--mc-forest);outline:none; }
    .ai-back-link svg { width:14px;height:14px; }
    .header-title h1 { margin:0;color:var(--mc-forest);font-size:14px;line-height:1.2;font-weight:820;letter-spacing:-.02em; }
    .header-title p { margin:4px 0 0;color:var(--mc-muted);font-size:9.5px; }
    .status-indicator { display:flex;align-items:center;gap:6px;color:#6e8178;font-size:9px;font-weight:750; }
    .status-dot { width:7px;height:7px;border-radius:50%;background:#38a169;box-shadow:0 0 0 4px rgba(56,161,105,.1); }
    .end-conversation-btn { display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:0 11px;border:1px solid var(--mc-line);border-radius:10px;background:#fff;color:#65786f;font:inherit;font-size:9.5px;font-weight:750;cursor:pointer;transition:all .2s ease; }
    .end-conversation-btn:hover { background:#fff6f4;border-color:rgba(169,74,67,.18);color:#9d4943; }
    .end-conversation-btn svg { width:14px;height:14px; }

    .messages-outer { flex:1;min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:rgba(35,107,85,.18) transparent; }
    .messages-container { width:min(860px,calc(100% - 44px));margin:0 auto;padding:26px 0 34px; }

    .welcome-card {
        position:relative;overflow:hidden;margin:14px auto 22px;padding:27px 28px;border:1px solid var(--mc-line);border-radius:20px;
        background:linear-gradient(145deg,#fff,#f0f7f3);box-shadow:var(--mc-shadow-sm);text-align:center;
    }
    .welcome-card::after { content:"";position:absolute;width:190px;height:190px;border:34px solid rgba(35,107,85,.06);border-radius:50%;right:-88px;top:-100px; }
    .welcome-card > .welcome-icon { display:grid;width:60px;height:60px;margin:0 auto 14px;place-items:center;background:transparent; }
    .welcome-card h2 { position:relative;z-index:1;margin:0;color:var(--mc-forest);font-size:20px;letter-spacing:-.03em; }
    .welcome-card p { position:relative;z-index:1;max-width:580px;margin:9px auto 0;color:var(--mc-muted);font-size:11px;line-height:1.7; }

    .quick-actions { display:flex;flex-wrap:wrap;justify-content:center;gap:7px;margin:0 auto 22px; }
    .quick-btn { min-height:36px;padding:0 11px;display:inline-flex;align-items:center;gap:6px;border:1px solid var(--mc-line);border-radius:999px;background:#fff;color:#60756b;font:inherit;font-size:9.5px;font-weight:700;cursor:pointer;transition:all .2s var(--mc-ease); }
    .quick-btn:hover { transform:translateY(-2px);background:var(--mc-mint);color:var(--mc-forest);border-color:rgba(35,107,85,.18); }
    .quick-btn svg { width:13px;height:13px;color:var(--mc-emerald); }

    .message { display:flex;gap:10px;margin:0 0 18px;align-items:flex-start; }
    .message.user { flex-direction:row-reverse; }
    .message.is-new { animation:mc-message-in .32s var(--mc-ease) both; }
    .message-avatar {
        width:31px;height:31px;flex:0 0 auto;display:grid;place-items:center;border-radius:11px;background:var(--mc-mint);color:var(--mc-emerald);font-size:10px;font-weight:850;
        box-shadow:0 6px 16px rgba(16,63,50,.06);
    }
    .message.ai .message-avatar { border-radius:50%;background:var(--mc-forest);color:#fff; }
    .message.user .message-avatar { background:#e8efe9;color:var(--mc-forest); }
    .message-content { min-width:0;max-width:min(78%,700px); }
    .message.user .message-content { display:flex;flex-direction:column;align-items:flex-end; }
    .message-bubble { padding:12px 14px;border:1px solid var(--mc-line);border-radius:15px 15px 15px 5px;background:#fff;color:#33483f;font-size:11.25px;line-height:1.72;box-shadow:0 8px 22px rgba(16,63,50,.045);word-wrap:break-word; }    .message.ai .message-bubble { overflow-wrap:anywhere; word-break:normal; }
    .message.ai .message-bubble p { margin:0 0 10px; }
    .message.ai .message-bubble p:last-child { margin-bottom:0; }
    .message.ai .message-bubble .ai-heading { margin:2px 0 8px;color:var(--mc-forest);font-size:1em;line-height:1.45;font-weight:800; }
    .message.ai .message-bubble ol,.message.ai .message-bubble ul { margin:8px 0 11px;padding-left:1.35rem; }
    .message.ai .message-bubble li { margin:5px 0;padding-left:2px; }
    .message.ai .message-bubble strong { color:inherit;font-weight:800; }
    .message.ai .message-bubble em { color:#5a7066; }
    /* Hide persisted AI bubbles until JS decodes them — prevents blank flash */
    .assistant-message[data-ai-message] { visibility:hidden; min-height:48px; }
    .message.user .message-bubble { border-color:transparent;border-radius:15px 15px 5px 15px;background:var(--mc-forest);color:#fff;box-shadow:0 10px 26px rgba(16,63,50,.14); }
    .message-meta { display:flex;align-items:center;gap:6px;margin-top:6px;color:#91a29a;font-size:8.5px; }
    .message.user .message-meta { justify-content:flex-end; }

    .emotion-badge { display:inline-flex;align-items:center;gap:4px;padding:3px 7px;border-radius:999px;background:#edf3f0;color:#61766d;font-size:8px;font-weight:800;line-height:1;animation:mc-chip .25s var(--mc-ease) both; }
    .emotion-badge.happy,.emotion-badge.happiness,.emotion-badge.joy { background:#edf8ef;color:#3c7a4e; }
    .emotion-badge.sad,.emotion-badge.sadness { background:#eef4f8;color:#547389; }
    .emotion-badge.anxious,.emotion-badge.anxiety { background:#fff6dd;color:#936f14; }
    .emotion-badge.angry,.emotion-badge.anger { background:#fff0ed;color:#a14b44; }
    .emotion-badge.grief { background:#f0f0f7;color:#66658a; }
    .emotion-badge.neutral { background:#edf3f0;color:#63766e; }
    .emotion-feedback { display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:6px;padding:0 2px;color:#6d8279;font-size:10px; }
    .emotion-feedback button,.emotion-feedback select { min-height:26px;padding:4px 8px;border:1px solid var(--mc-line-strong);border-radius:999px;background:#fff;color:var(--mc-forest);font:inherit;font-size:10px;cursor:pointer; }
    .emotion-feedback button:hover,.emotion-feedback select:focus { border-color:var(--mc-emerald-soft);outline:2px solid rgba(77,157,123,.18);outline-offset:1px; }
    .emotion-feedback .feedback-note { color:#82948c;font-size:9px; }
    .emotion-contextual-note { margin-top:4px;padding:0 2px;color:#82948c;font-size:9px; }

    .typing-indicator { display:flex;align-items:center;gap:9px;margin:4px 0 18px;animation:mc-message-in .24s var(--mc-ease) both; }
    .typing-content { min-width:74px;padding:10px 13px;border:1px solid var(--mc-line);border-radius:14px 14px 14px 5px;background:#fff;box-shadow:0 8px 22px rgba(16,63,50,.045); }
    .typing-dots { display:flex;gap:4px;align-items:center;height:10px; }
    .typing-dots span,.typing-dot { width:5px;height:5px;border-radius:50%;background:var(--mc-emerald);animation:mc-dot 1.2s ease-in-out infinite; }
    .typing-dots span:nth-child(2),.typing-dot:nth-child(2){animation-delay:.15s}.typing-dots span:nth-child(3),.typing-dot:nth-child(3){animation-delay:.3s}

    /* Legacy static typing block kept for JS compatibility */
    #typingIndicator .message-bubble { background:#fff!important;border:1px solid var(--mc-line)!important; }
    #typingIndicator .typing-indicator { margin:0; }

    .input-area { flex:0 0 auto;padding:10px 18px 14px;border-top:1px solid var(--mc-line);background:rgba(248,250,247,.88);backdrop-filter:blur(16px); }
    .input-wrapper { width:min(920px,100%);margin:0 auto; }
    .input-container { display:flex;align-items:flex-end;gap:9px;padding:8px 8px 8px 14px;border:1px solid rgba(16,63,50,.15);border-radius:17px;background:#fff;box-shadow:0 12px 34px rgba(16,63,50,.07);transition:border-color .18s ease,box-shadow .18s ease,transform .18s var(--mc-ease); }
    .input-container:focus-within { border-color:rgba(35,107,85,.4);box-shadow:0 14px 38px rgba(16,63,50,.1),0 0 0 4px rgba(35,107,85,.05);transform:translateY(-1px); }
    .chat-input { flex:1;min-height:37px;max-height:150px;padding:8px 0;border:0;outline:0;resize:none;background:transparent;color:var(--mc-text);font:inherit;font-size:11px;line-height:1.6; }
    .chat-input::placeholder { color:#9aaba4; }
    .send-button { width:40px;height:40px;flex:0 0 auto;display:grid;place-items:center;border:0;border-radius:13px;background:var(--mc-forest);color:#fff;cursor:pointer;box-shadow:0 8px 20px rgba(16,63,50,.16);transition:all .2s var(--mc-ease); }
    .send-button:hover:not(:disabled) { transform:translateY(-2px) scale(1.02);box-shadow:0 12px 26px rgba(16,63,50,.2); }
    .send-button:disabled { opacity:.72;cursor:wait; }
    .send-button svg { width:17px;height:17px; }
    .input-hint { margin:6px 2px 0;text-align:center;color:#95a59e;font-size:8px; }
    .error-banner { display:flex;align-items:center;gap:8px;margin-bottom:8px;padding:9px 11px;border:1px solid rgba(169,74,67,.14);border-radius:11px;background:#fff3f1;color:#984740;font-size:9.5px; }
    .error-banner svg { width:14px;height:14px; }
    .chat-error-link { color:inherit;font-weight:700;text-decoration:underline;margin-left:auto;white-space:nowrap; }
    .error-banner.is-service-unavailable { border-color:#eadbb8;background:#fff9e9;color:#715b23; }

    .chat-consent-guide { display:grid;grid-template-columns:46px minmax(0,1fr);gap:14px;max-width:660px;margin:8vh auto 24px;padding:22px;border:1px solid rgba(16,63,50,.12);border-radius:20px;background:#fff;box-shadow:0 18px 48px rgba(16,63,50,.08); }
    .chat-consent-guide[hidden] { display:none; }
    .chat-consent-guide-icon { display:grid;width:46px;height:46px;place-items:center;border:1px solid #cfe5d9;border-radius:15px;background:#edf7f1;color:#1c755c; }
    .chat-consent-guide-icon svg { width:23px;height:23px; }
    .chat-consent-guide-eyebrow { margin:1px 0 5px;color:#8d6b21;font-size:9px;font-weight:850;letter-spacing:.14em;text-transform:uppercase; }
    .chat-consent-guide h2 { margin:0;color:var(--mc-forest);font-size:clamp(18px,2vw,22px);letter-spacing:-.035em;line-height:1.2; }
    .chat-consent-guide-copy { margin:8px 0 0;color:#657a70;font-size:12px;line-height:1.65; }
    .chat-consent-steps { display:grid;gap:8px;margin:15px 0 0;padding:0;list-style:none;counter-reset:setup-step; }
    .chat-consent-steps li { display:flex;align-items:flex-start;gap:9px;color:#344e43;font-size:11px;line-height:1.5;counter-increment:setup-step; }
    .chat-consent-steps li::before { content:counter(setup-step);display:grid;width:20px;height:20px;flex:0 0 auto;place-items:center;border-radius:50%;background:#eaf4ee;color:#17614c;font-size:9px;font-weight:850; }
    .chat-consent-actions { display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-top:17px; }
    .chat-consent-primary { display:inline-flex;min-height:40px;align-items:center;gap:8px;padding:0 14px;border-radius:11px;background:var(--mc-forest);color:white;text-decoration:none;font-size:11px;font-weight:800; }
    .chat-consent-primary:hover,.chat-consent-primary:focus-visible { background:#185944;outline:3px solid rgba(35,107,85,.18); }
    .chat-consent-secondary { color:#557266;font-size:10px;font-weight:750;text-decoration:underline;text-underline-offset:3px; }
    .chat-consent-footnote { grid-column:2;margin:0;color:#82948c;font-size:9px;line-height:1.55; }

    @keyframes mc-breathe { 0%,100%{transform:scale(1)} 50%{transform:scale(1.045)} }
    @keyframes mc-spin { to{transform:rotate(360deg)} }
    @keyframes mc-dot { 0%,60%,100%{transform:translateY(0);opacity:.35} 30%{transform:translateY(-3px);opacity:1} }
    @keyframes mc-message-in { from{opacity:0;transform:translateY(9px)} to{opacity:1;transform:none} }
    @keyframes mc-chip { from{opacity:0;transform:scale(.96)} to{opacity:1;transform:scale(1)} }
    @keyframes spin { to{transform:rotate(360deg)} }

    body.dusk-mode .chat-wrapper.msc-chat {
        --mc-ivory:#0f1e19;--mc-paper:#152a23;--mc-white:#152a23;--mc-text:#edf5f1;--mc-muted:#9fb6ab;--mc-line:rgba(237,245,241,.09);--mc-line-strong:rgba(237,245,241,.15);
        background:radial-gradient(circle at 88% 0%,rgba(77,157,123,.14),transparent 26rem),#0f1e19;
    }
    body.dusk-mode .conversation-sidebar,body.dusk-mode .chat-header{background:rgba(21,42,35,.95);}
    body.dusk-mode .chat-main,body.dusk-mode .input-area{background:rgba(15,30,25,.92)}
    body.dusk-mode .message-bubble,body.dusk-mode .input-container,body.dusk-mode .welcome-card,body.dusk-mode .typing-content{background:#152a23;color:#e8f3ee}
    body.dusk-mode .sb-user-name,body.dusk-mode .header-title h1,body.dusk-mode .welcome-card h2{color:#edf5f1}
    body.dusk-mode .sb-acc-item.open{background:rgba(27,51,43,.76)}
    body.dusk-mode .conversation-item.active,body.dusk-mode .conversation-item:hover,body.dusk-mode .sb-acc-trigger:hover,body.dusk-mode .sb-link:hover{background:#1b332b}

    @media(prefers-reduced-motion:reduce){
        .msc-chat *{animation:none!important;transition-duration:.01ms!important;scroll-behavior:auto!important}
    }
    @media(max-width:560px){
        .chat-consent-guide{grid-template-columns:1fr;gap:11px;margin:1rem auto 1.4rem;padding:17px;border-radius:16px}
        .chat-consent-guide-icon{width:40px;height:40px;border-radius:13px}
        .chat-consent-footnote{grid-column:auto}
        .chat-consent-actions{align-items:flex-start;flex-direction:column;gap:10px}
    }

    /* ======================================================================
       RESPONSIVE CHAT LAYOUT: VISIBLE ON DESKTOP, DRAWER OVERLAY ON MOBILE
       ====================================================================== */
    body:has(.msc-chat) .content-wrapper {
        max-width:none !important;
        width:100% !important;
        padding:0 !important;
        margin:0 !important;
    }

    /* DESKTOP (>= 992px): 2-Column Side-by-Side */
    @media (min-width: 992px) {
        .chat-wrapper.msc-chat {
            display: grid !important;
            grid-template-columns: 295px minmax(0, 1fr) !important;
            width: 100% !important;
            height: 100dvh !important;
            min-height: 580px !important;
            overflow: hidden !important;
            position: relative;
            background:
                radial-gradient(circle at 92% 4%, rgba(216,235,226,.6), transparent 28rem),
                linear-gradient(180deg,#fbfcfa 0%,#f6f9f7 100%);
            transition: grid-template-columns .3s cubic-bezier(.22,1,.36,1);
        }

        .chat-wrapper.rail-collapsed {
            grid-template-columns: 0px minmax(0, 1fr) !important;
        }

        .conversation-sidebar {
            position: relative !important;
            inset: auto !important;
            width: 295px !important;
            height: 100% !important;
            min-width: 0 !important;
            transform: none !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
            border-right: 1px solid var(--mc-line) !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background: #d3e4d8;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
            z-index: 20 !important;
            transition: transform .3s cubic-bezier(.22,1,.36,1), opacity .2s ease;
        }

        .chat-wrapper.rail-collapsed .conversation-sidebar {
            transform: translateX(-100%) !important;
            visibility: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }

        .chat-rail-overlay {
            display: none !important;
        }

        .rail-close {
            display: none !important;
        }
    }

    /* MOBILE / TABLET (< 992px): Smooth Drawer Overlay */
    @media (max-width: 991.98px) {
        .chat-wrapper.msc-chat {
            display: flex !important;
            flex-direction: column !important;
            width: 100% !important;
            height: 100dvh !important;
            min-height: 500px !important;
            overflow: hidden !important;
            position: relative;
            background:
                radial-gradient(circle at 92% 4%, rgba(216,235,226,.6), transparent 28rem),
                linear-gradient(180deg,#fbfcfa 0%,#f6f9f7 100%);
        }

        .conversation-sidebar {
            position: fixed !important;
            inset: 0 auto 0 0 !important;
            z-index: 1050 !important;
            width: min(320px, 86vw) !important;
            height: 100dvh !important;
            min-width: 0 !important;
            transform: translateX(-100%) !important;
            transition: transform .32s cubic-bezier(.22,1,.36,1) !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
            border-right: 1px solid var(--mc-line) !important;
            border-radius: 0 24px 24px 0 !important;
            box-shadow: 20px 0 60px rgba(16,63,50,.24) !important;
            background: #d3e4d8;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
        }

        .chat-wrapper.rail-open .conversation-sidebar {
            transform: translateX(0) !important;
        }

        .chat-rail-overlay {
            position: fixed !important;
            inset: 0 !important;
            z-index: 1040 !important;
            background: rgba(8,29,22,.36) !important;
            backdrop-filter: blur(3px) !important;
            -webkit-backdrop-filter: blur(3px) !important;
            opacity: 0;
            pointer-events: none;
            transition: opacity .25s ease !important;
            display: block !important;
        }

        .chat-wrapper.rail-open .chat-rail-overlay {
            opacity: 1 !important;
            pointer-events: auto !important;
        }

        .rail-close {
            display: grid !important;
        }
    }

    .rail-head {
        height:72px;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:16px;
        padding:0 18px 0 20px;
        border-bottom:1px solid var(--mc-line);
    }
    .rail-head-copy { min-width:0; }
    .rail-eyebrow {
        display:block;
        margin-bottom:3px;
        color:var(--mc-emerald);
        font-size:9px;
        font-weight:850;
        letter-spacing:.13em;
        text-transform:uppercase;
    }
    .rail-title {
        margin:0;
        color:var(--mc-forest);
        font-size:15px;
        font-weight:820;
        letter-spacing:-.02em;
    }
    .rail-close {
        width:36px;height:36px;flex:0 0 auto;
        display:grid;place-items:center;
        border:1px solid var(--mc-line);
        border-radius:11px;
        background:#fff;
        color:#687d74;
        cursor:pointer;
        transition:all .18s ease;
    }
    .rail-close:hover { background:var(--mc-mint);color:var(--mc-forest); }
    .rail-close svg { width:17px;height:17px; }

    .chat-rail-overlay {
        position:absolute;
        inset:0;
        z-index:60;
        border:0;
        padding:0;
        background:rgba(8,29,22,.18);
        backdrop-filter:blur(2px);
        -webkit-backdrop-filter:blur(2px);
        opacity:0;
        pointer-events:none;
        transition:opacity .24s ease;
    }
    .chat-wrapper.rail-open .chat-rail-overlay { opacity:1;pointer-events:auto; }

    .chat-main {
        width:100%;
        height:100%;
        min-width:0;
        display:flex;
        flex-direction:column;
        overflow:hidden;
        background:transparent;
    }

    .chat-header {
        min-height:76px;
        padding:12px clamp(18px,2.3vw,34px);
        border-bottom:1px solid rgba(16,63,50,.09);
        background:rgba(251,252,250,.9);
        box-shadow:0 1px 0 rgba(255,255,255,.75) inset;
    }
    .header-left { gap:12px;min-width:0; }
    .header-right { gap:10px; }
    .history-btn {
        height:40px;
        display:inline-flex;
        align-items:center;
        gap:8px;
        padding:0 12px;
        border:1px solid var(--mc-line);
        border-radius:12px;
        background:#fff;
        color:#536b61;
        font:inherit;
        font-size:11px;
        font-weight:780;
        cursor:pointer;
        box-shadow:0 6px 18px rgba(16,63,50,.04);
        transition:all .18s ease;
    }
    .history-btn:hover { background:var(--mc-mint);color:var(--mc-forest);transform:translateY(-1px); }
    .history-btn svg { width:16px;height:16px; }

    .header-title h1 { font-size:15px; }
    .header-title p { margin-top:3px;font-size:10.5px; }

    .chat-wellness-chip {
        min-height:34px;
        display:inline-flex;
        align-items:center;
        gap:7px;
        padding:0 10px;
        border:1px solid rgba(35,107,85,.13);
        border-radius:999px;
        background:#eef7f2;
        color:var(--mc-emerald);
        font-size:10px;
        font-weight:800;
        white-space:nowrap;
    }
    .chat-wellness-chip::before {
        content:"";
        width:6px;height:6px;border-radius:50%;
        background:var(--mc-emerald-soft);
        box-shadow:0 0 0 4px rgba(77,157,123,.10);
    }

    .messages-outer {
        position:relative;
        flex:1;
        min-height:0;
        overflow-y:auto;
        scroll-padding-bottom:140px;
    }
    .messages-container {
        width:min(900px,calc(100% - 64px));
        margin:0 auto;
        padding:38px 0 48px;
    }

    .message { gap:12px;margin-bottom:24px; }
    .message-avatar {
        width:34px;height:34px;
        border-radius:11px;
        box-shadow:none;
    }
    .message.ai .message-avatar { border-radius:12px; }
    .message-content { max-width:min(78%,680px); }
    .message.user .message-content { max-width:min(72%,620px); }
    .message-bubble {
        padding:15px 17px;
        border-color:rgba(16,63,50,.105);
        border-radius:18px 18px 18px 7px;
        background:rgba(255,255,255,.96);
        color:#30463c;
        font-size:14px;
        line-height:1.68;
        box-shadow:0 10px 30px rgba(16,63,50,.055);
    }
    .message.user .message-bubble {
        border-radius:18px 18px 7px 18px;
        background:linear-gradient(145deg,#103f32,#174f3f);
        box-shadow:0 12px 30px rgba(16,63,50,.16);
    }
    .message-meta {
        gap:7px;
        margin-top:7px;
        padding:0 2px;
        color:#8ca096;
        font-size:10px;
    }
    .emotion-badge {
        min-height:22px;
        padding:3px 8px;
        font-size:9.5px;
    }

    .welcome-card {
        max-width:660px;
        margin:6vh auto 24px;
        padding:34px 34px 30px;
        border:1px solid rgba(16,63,50,.10);
        border-radius:24px;
        background:rgba(255,255,255,.9);
        box-shadow:0 24px 70px rgba(16,63,50,.08);
    }
    .welcome-card h2 { font-size:25px;letter-spacing:-.035em; }
    .welcome-card p { font-size:13px;line-height:1.7; }

    #typingIndicator .message-bubble { padding:13px 16px !important; }

    .input-area {
        padding:12px clamp(18px,2.3vw,34px) 20px;
        border-top:0;
        background:linear-gradient(180deg,rgba(246,249,247,0),rgba(246,249,247,.94) 28%,#f6f9f7 72%);
        backdrop-filter:none;
    }
    .input-wrapper { width:min(860px,100%);margin:0 auto; }
    .input-container {
        min-height:58px;
        padding:8px 8px 8px 18px;
        border:1px solid rgba(16,63,50,.15);
        border-radius:19px;
        background:#fff;
        box-shadow:0 16px 46px rgba(16,63,50,.10);
        transition:border-color .18s ease,box-shadow .18s ease,transform .18s ease;
    }
    .input-container:focus-within {
        border-color:rgba(35,107,85,.40);
        box-shadow:0 18px 54px rgba(16,63,50,.13),0 0 0 4px rgba(35,107,85,.055);
        transform:translateY(-1px);
    }
    .chat-input {
        min-height:38px;
        max-height:150px;
        padding:9px 0;
        font-size:13.5px;
        line-height:1.5;
    }
    .send-button { width:44px;height:44px;border-radius:14px; }
    .send-button svg { width:18px;height:18px; }
    .input-hint { margin-top:7px;font-size:9.5px;color:#91a39a; }
    .input-safety-note { display:inline-flex;align-items:center;gap:5px;margin-left:8px;color:#6e8178;font-weight:700; }
    .input-safety-note::before { content:"";width:4px;height:4px;border-radius:50%;background:var(--mc-gold); }

    .sb-accordion { padding:10px 12px 16px; }
    .sb-acc-item { border-radius:15px; }
    .sb-acc-trigger { min-height:48px;font-size:11.5px; }
    .conversation-title { font-size:10.5px; }
    .conversation-time { font-size:9px; }

    @media(max-width:900px){
        .chat-wrapper.msc-chat { height:100dvh; }
        .chat-header { min-height:70px;padding-inline:16px; }
        .messages-container { width:min(760px,calc(100% - 32px));padding-top:28px; }
        .message-content { max-width:82%; }
        .message.user .message-content { max-width:78%; }
        .ai-back-link span,.history-btn span { display:none; }
        .history-btn { width:40px;padding:0;justify-content:center; }
        .chat-wellness-chip { display:none; }
        .input-area { padding:10px 14px 14px; }
    }
    @media(max-width:560px){
        .chat-wrapper.msc-chat { height:100dvh;min-height:520px; }
        .chat-header { min-height:62px;padding:8px 10px; }
        .ai-back-link { display:none; }
        .history-btn { width:36px;height:36px;border-radius:11px; }
        .header-title h1 { font-size:12.5px; }
        .header-title p { display:none; }
        .end-conversation-btn { width:36px;height:36px;padding:0;justify-content:center;font-size:0; }
        .status-indicator { display:none; }
        .messages-container { width:calc(100% - 22px);padding:20px 0 28px; }
        .message { gap:8px;margin-bottom:18px; }
        .message-avatar { width:29px;height:29px;border-radius:10px; }
        .message-content,.message.user .message-content { max-width:86%; }
        .message-bubble { padding:12px 13px;font-size:12.5px;line-height:1.62; }
        .message-meta { font-size:8.5px; }
        .input-area { padding:8px 8px 10px; }
        .input-container { min-height:52px;padding-left:13px;border-radius:16px; }
        .chat-input { font-size:12.5px; }
        .send-button { width:40px;height:40px;border-radius:12px; }
        .input-hint { display:none; }
    }

    body.dusk-mode .conversation-sidebar { background:rgba(21,42,35,.98); }
    body.dusk-mode .rail-head { border-color:rgba(237,245,241,.09); }
    body.dusk-mode .rail-title { color:#edf5f1; }
    body.dusk-mode .rail-close,
    body.dusk-mode .history-btn { background:#152a23;color:#dbe9e2;border-color:rgba(237,245,241,.11); }
    body.dusk-mode .chat-header { background:rgba(15,30,25,.94); }
    body.dusk-mode .chat-wellness-chip { background:#1b332b;color:#a9d7c3;border-color:rgba(237,245,241,.09); }

    :root { background: #f8faf7; }
    ::view-transition-group(root) { perspective: 1200px; transform-style: preserve-3d; }
    ::view-transition-old(root) {
        animation: mindcare-card-out 150ms cubic-bezier(.4,0,1,1) both;
        transform-origin: left center;
        backface-visibility: hidden;
    }
    ::view-transition-new(root) {
        animation: mindcare-card-in 260ms cubic-bezier(.22,1,.36,1) both;
        transform-origin: right center;
        backface-visibility: hidden;
    }
    @keyframes mindcare-card-out { from { opacity:1; transform:translateX(0) rotateY(0) scale(1); } to { opacity:0; transform:translateX(-28px) rotateY(-4deg) scale(.985); } }
    @keyframes mindcare-card-in { from { opacity:0; transform:translateX(28px) rotateY(4deg) scale(.985); } to { opacity:1; transform:translateX(0) rotateY(0) scale(1); } }
    .message.ai .message-avatar.magi-message-avatar { border-radius:50%; }
    @media (prefers-reduced-motion: reduce) {
        ::view-transition-old(root), ::view-transition-new(root) { animation:none !important; transform:none !important; }
    }

    /* Keep the chat canvas aligned on compact phones, tablets, and short
       landscape viewports. These final rules normalize the older breakpoint
       overrides above without changing the desktop conversation layout. */
    @media (max-width: 991.98px) {
        body.student-header-layout:has(.msc-chat),
        body.student-header-layout:has(.msc-chat) .app-main,
        body:has(.msc-chat) .content-wrapper,
        .chat-wrapper.msc-chat {
            height: 100vh !important;
            height: 100dvh !important;
            min-height: 0 !important;
            max-height: none !important;
        }

        .chat-wrapper.msc-chat {
            height: var(--magi-chat-viewport-height, 100dvh) !important;
            padding-top: env(safe-area-inset-top, 0px);
        }

        body.student-header-layout:has(.msc-chat) {
            overflow: hidden !important;
        }

        .conversation-sidebar {
            padding-top: env(safe-area-inset-top, 0px);
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }

        .chat-main {
            width: 100%;
            height: auto !important;
            min-width: 0;
            min-height: 0;
            flex: 1 1 0%;
        }

        .chat-header {
            min-width: 0;
            flex: 0 0 auto;
            gap: clamp(5px, 1.5vw, 12px);
            padding-inline: clamp(9px, 2.5vw, 18px);
        }

        .header-left {
            min-width: 0;
            flex: 1 1 auto;
            gap: clamp(5px, 1.5vw, 10px);
        }

        .header-right {
            min-width: 0;
            flex: 0 0 auto;
            gap: clamp(5px, 1.4vw, 10px);
        }

        .header-title {
            min-width: 0;
            flex: 1 1 auto;
        }

        .header-title h1 {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .messages-outer {
            width: 100%;
            min-width: 0;
            min-height: 0;
            flex: 1 1 auto;
            overflow-x: hidden;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior-y: contain;
        }

        .messages-container {
            width: min(760px, calc(100% - 24px));
            max-width: 100%;
            padding: clamp(16px, 3vw, 28px) 0 calc(24px + env(safe-area-inset-bottom, 0px));
        }

        .message {
            width: 100%;
            min-width: 0;
            gap: clamp(7px, 1.8vw, 10px);
        }

        .message-content,
        .message.user .message-content {
            min-width: 0;
            max-width: calc(100% - 44px);
            flex: 0 1 auto;
        }

        .message-bubble {
            max-width: 100%;
            overflow-wrap: anywhere;
        }

        .message-meta {
            min-width: 0;
            max-width: 100%;
            flex-wrap: wrap;
        }

        .input-area {
            min-width: 0;
            flex: 0 0 auto;
            padding: 8px 12px calc(10px + env(safe-area-inset-bottom, 0px));
        }

        .input-wrapper,
        .input-container {
            width: 100%;
            min-width: 0;
        }

        .input-container {
            gap: 8px;
            padding-inline: 12px 8px;
        }

        .chat-input {
            width: 100%;
            min-width: 0;
            flex: 1 1 0;
            font-size: 16px;
        }

        .send-button {
            flex: 0 0 44px;
        }
    }

    @media (max-width: 560px) {
        .chat-header {
            min-height: 58px;
            gap: 6px;
            padding-inline: 10px;
        }

        .header-left,
        .header-right {
            gap: 6px;
        }

        .header-title h1 {
            font-size: 13px;
        }

        .history-btn,
        .end-conversation-btn {
            width: 38px;
            min-width: 38px;
            height: 38px;
            flex: 0 0 38px;
        }

        .messages-container {
            width: calc(100% - 20px);
            padding-top: 16px;
            padding-bottom: calc(18px + env(safe-area-inset-bottom, 0px));
        }

        .message {
            gap: 7px;
            margin-bottom: 16px;
        }

        .message-avatar {
            width: 28px;
            height: 28px;
            flex-basis: 28px;
        }

        .message-content,
        .message.user .message-content {
            max-width: calc(100% - 35px);
        }

        .message-bubble {
            padding: 11px 12px;
            font-size: 13px;
            line-height: 1.58;
        }

        .message-meta {
            gap: 5px;
            font-size: 9px;
        }

        .input-area {
            padding-inline: 10px;
        }

        .input-container {
            min-height: 54px;
            border-radius: 16px;
        }

        .chat-input {
            min-height: 40px;
            padding-block: 8px;
        }

        .send-button {
            width: 40px;
            height: 40px;
            flex-basis: 40px;
            border-radius: 12px;
        }
    }
    .msc-chat { --chat-paper:#f8f7f0; --chat-ink:#164b36; --chat-muted:#405d50; --chat-control:#6b877a; --chat-focus:#16845b; --chat-caution:#92382e; }
    body.dusk-mode .msc-chat { --chat-paper:#152a23; --chat-ink:#edf5f1; --chat-muted:#bdd4c8; --chat-control:#82a298; --chat-focus:#b8e6d0; --chat-caution:#ffb4a9; }
    .msc-chat [hidden] { display:none !important; }
    .msc-chat :is(a[href],button,summary,select,label[for],input[type=checkbox]) { cursor:pointer; }
    .msc-chat :disabled { cursor:not-allowed; }
    .msc-chat :is(a,button,summary,select,textarea,input):focus-visible { outline:2px solid var(--chat-focus); outline-offset:3px; }
    .msc-chat .chat-header { z-index:4; overflow:visible; }
    .msc-chat .history-btn,.msc-chat .rail-close,.msc-chat .conversation-delete-btn { min-height:44px; min-width:44px; opacity:1; }
    .msc-chat .conversation-content { min-height:44px; display:grid; align-content:center; min-width:0; text-decoration:none; }
    .msc-chat .conversation-content[aria-current=page] .conversation-title { font-weight:800; }
    .msc-chat .chat-options { position:relative; }
    .msc-chat summary { list-style:none; }
    .msc-chat summary::-webkit-details-marker { display:none; }
    .msc-chat .chat-options summary { display:grid; place-items:center; width:44px; height:44px; color:var(--chat-ink); border:1px solid var(--chat-control); border-radius:10px; background:var(--chat-paper); }
    .msc-chat .chat-options svg { width:20px; height:20px; flex:none; }
    .msc-chat .chat-options-panel { position:absolute; top:calc(100% + 8px); right:0; width:min(14rem,calc(100vw - 2rem)); max-height:calc(var(--magi-chat-viewport-height, 100dvh) - 5rem); overflow:auto; z-index:10; padding:6px; background:var(--chat-paper); border:1px solid var(--chat-control); border-radius:12px; box-shadow:0 9px 28px #0c302a24; }
    .msc-chat .chat-options-panel :is(a,button) { display:flex; align-items:center; gap:10px; width:100%; min-height:44px; padding:8px 10px; text-decoration:none; color:var(--chat-ink); border-radius:7px; background:transparent; border:0; font:inherit; }
    .msc-chat #magiEndConversation { color:var(--chat-caution); }
    .msc-chat :is(.chat-options-panel a,.chat-options-panel button,.chat-options summary,.quick-btn,.emotion-feedback-toggle):hover { background:color-mix(in srgb,var(--chat-ink) 10%,var(--chat-paper)); }
    .msc-chat :is(button,summary):active:not(:disabled) { filter:brightness(.9); }
    .msc-chat .messages-outer { overflow-x:hidden; }
    .msc-chat .messages-container:has(.welcome-card:not([hidden])) { min-height:100%; display:flex; flex-direction:column; justify-content:safe center; }
    .msc-chat .welcome-card { width:100%; max-width:37rem; align-self:center; padding:12px 0 0; margin:0; background:transparent; color:var(--chat-ink); box-shadow:none; border:0; overflow:visible; text-align:center; }
    .msc-chat .welcome-card::after { display:none; }
    .msc-chat .welcome-card .welcome-icon { --magi-avatar-size:clamp(112px,12vw,144px); width:var(--magi-avatar-size); height:var(--magi-avatar-size); display:block; margin:0 auto 14px; background:#053e36; border-radius:50%; overflow:hidden; }
    .msc-chat .welcome-icon .magi-avatar__static { border-radius:50%; }
    .msc-chat .welcome-card h2 { color:var(--chat-ink); font-size:clamp(1.35rem,3vw,2rem); font-weight:650; text-wrap:balance; line-height:1.22; overflow-wrap:anywhere; }
    .msc-chat .welcome-card p { color:var(--chat-muted); max-width:38ch; margin-inline:auto; font-size:1rem; }
    .msc-chat .welcome-card #welcomeStatus { font-size:.82rem; min-height:1.3em; margin-top:.35rem; }
    .msc-chat .quick-actions { display:flex; flex-wrap:wrap; justify-content:center; gap:8px; width:100%; margin:1rem auto 0; }
    .msc-chat .quick-btn { display:flex; align-items:center; gap:8px; text-align:left; min-height:44px; padding:10px 12px; border:1px solid var(--chat-control); border-radius:9px; background:var(--chat-paper); color:var(--chat-ink); font-size:.875rem; font-weight:600; overflow-wrap:anywhere; transform:none; }
    .msc-chat .quick-btn svg { flex:none; width:18px; height:18px; color:var(--chat-ink); }
    .msc-chat .conversation-item { padding:2px 4px 2px 9px; }
    .msc-chat .conversation-title { overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
    .msc-chat .input-container { border-radius:22px; background:var(--chat-paper); box-shadow:0 12px 32px #164b3614; transition:border-color .16s ease, box-shadow .16s ease; }
    .msc-chat .input-container:focus-within { border-color:var(--chat-focus); box-shadow:0 0 0 2px var(--chat-focus); }
    .msc-chat .message-content { min-width:0; }
    .msc-chat .message-bubble { overflow-wrap:anywhere; box-shadow:none; font-size:1rem; line-height:1.6; }
    .msc-chat .message.user .message-bubble { white-space:pre-wrap; box-shadow:none; }
    .msc-chat .message-meta { color:var(--chat-muted); }
    .msc-chat .emotion-feedback { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin:2px 0 0; padding:0; color:var(--chat-muted); font-size:.85rem; }
    .msc-chat .emotion-estimate { display:inline-flex; align-items:center; min-height:28px; margin:0 4px 2px 0; padding:3px 9px; border:1px solid #164b3630; border-radius:8px; background:#b8e6d04d; color:var(--chat-ink); font-size:.8rem; font-weight:600; }
    .msc-chat .emotion-feedback-fields { flex:1 0 100%; width:min(100%,24rem); margin:6px 0 6px; border:1px solid var(--chat-control); border-radius:10px; background:var(--chat-paper); padding:12px; }
    .msc-chat .emotion-feedback-fields label,.msc-chat .emotion-feedback-fields select { display:block; width:100%; }
    .msc-chat .emotion-feedback .feedback-note { color:var(--chat-muted); font-size:inherit; margin:0 0 8px; }
    .msc-chat .emotion-reported { display:block; margin:0 0 2px; color:var(--chat-muted); font-size:.78rem; }
    .msc-chat .emotion-feedback-actions { display:flex; flex-wrap:wrap; gap:7px; margin-top:8px; }
    .msc-chat .emotion-feedback :is(button,select) { min-height:44px; max-width:100%; padding:7px 10px; color:var(--chat-ink); background:var(--chat-paper); border:1px solid var(--chat-control); border-radius:7px; font-size:inherit; }
    .msc-chat .input-area { position:relative; }
    .msc-chat .chat-main:not(.chat-started):has(.welcome-card:not([hidden])) .messages-outer { flex:0 1 auto; }
    .msc-chat .chat-main:not(.chat-started):has(.welcome-card:not([hidden])) .messages-container { min-height:0; padding-bottom:8px; }
    .msc-chat .chat-main:not(.chat-started):has(.welcome-card:not([hidden])) .input-area { margin-bottom:auto; border-top:0; background:transparent; backdrop-filter:none; }
    .msc-chat .chat-main:not(.chat-started):has(.welcome-card:not([hidden])) .chat-header { margin-bottom:auto; }
    .msc-chat .chat-main:not(.chat-started):has(.welcome-card:not([hidden])) .input-wrapper { max-width:37rem; }
    .msc-chat .typing-content { box-shadow:none; color:var(--chat-muted); }
    .msc-chat #chatErrorBanner > .magi-avatar { display:inline-block; }
    .msc-chat .chat-options[open] .chat-options-panel,
    .msc-chat .emotion-feedback-toggle[aria-expanded="true"] + .emotion-feedback-fields,
    .msc-chat .welcome-card[data-ready] :is(h2,#welcomeText,.quick-actions) { animation:magi-reveal .18s ease-out both; }
    @keyframes magi-reveal { from { opacity:0; transform:translateY(4px); } to { opacity:1; transform:none; } }
    .msc-chat .magi-composer-label { display:block; width:fit-content; margin:0 0 5px 4px; color:var(--chat-muted); font-size:.82rem; }
    .msc-chat .chat-input { resize:none; font-size:1rem; }
    .msc-chat .chat-input::placeholder { color:var(--chat-muted); opacity:1; }
    .msc-chat .input-container { border-color:var(--chat-control); }
    .msc-chat .send-button { min-height:44px; min-width:44px; }
    .msc-chat .magi-scroll-latest { position:absolute; z-index:2; bottom:calc(100% + 8px); right:clamp(12px,7vw,85px); min-height:44px; padding:0 12px; border:1px solid var(--chat-control); border-radius:10px; background:var(--chat-paper); color:var(--chat-ink); }
    @media (max-width: 991.98px) {
        body:has(.msc-chat.rail-open) { overflow:hidden; }
        .msc-chat:not(.rail-open) .conversation-sidebar { box-shadow:none !important; }
        .msc-chat .history-btn { color:var(--chat-ink); border-color:var(--chat-control); }
        body.dusk-mode .msc-chat .conversation-sidebar { background:#152a23 !important; }
    }
    @media (max-width: 560px) {
        .msc-chat .ai-back-link { display:none; }
        .msc-chat .header-title p { display:none; }
        .msc-chat .welcome-card { padding-top:10px; }
        .msc-chat .quick-actions { grid-template-columns:1fr; }
    }
    @media (pointer:coarse) { .msc-chat .input-hint .keyboard-hint { display:none; } }
    @media (prefers-reduced-motion:reduce) { .msc-chat * { transition:none !important; animation:none !important; scroll-behavior:auto !important; } }
    </style>
    <link rel="stylesheet" href="{{ asset('css/magi-companion.css') }}?v=forest4">

<div class="chat-wrapper msc-chat">
    <!-- Sidebar -->
    <aside class="conversation-sidebar" id="magiSidebar" aria-label="Conversation sidebar" inert>
        <div class="rail-head">
            <div class="rail-head-copy">
                <span class="rail-eyebrow">AI Companion</span>
                <p class="rail-title">Your conversations</p>
            </div>
            <button type="button" class="rail-close" onclick="toggleChatRail(false)" aria-label="Close history panel">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Fixed top: user profile --}}
        <div class="sb-profile">
            <div class="sb-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="sb-user-info">
                <p class="sb-user-name">{{ auth()->user()->name }}</p>
                <p class="sb-user-meta">{{ auth()->user()->program ?? 'Student' }}</p>
            </div>
        </div>

        {{-- Scrollable accordion body --}}
        <div class="sb-accordion">

            {{-- ── Accordion: Conversations ── --}}
            <div class="sb-acc-item" id="acc-conversations">
                <button type="button" class="sb-acc-trigger" onclick="sbToggle('conversations')" aria-expanded="false" aria-controls="body-conversations">
                    <span class="sb-acc-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                    </span>
                    <span class="sb-acc-label">Conversations</span>
                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>
                <div class="sb-acc-body" id="body-conversations" inert>
                    <div class="sb-conv-inner">
                        <button class="new-chat-btn" onclick="startNewConversation()">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                            New Conversation
                        </button>
                        <div class="conversations-list">
                            @if(isset($recentSessions) && $recentSessions->count() > 0)
                                @foreach($recentSessions as $session)
                                    <div class="conversation-item {{ isset($currentSession) && $currentSession->id === $session->id ? 'active' : '' }}"
                                         data-session-id="{{ $session->id }}">
                                        <a class="conversation-content" href="{{ route('student.ai-chat', ['session' => $session->id]) }}" @if($currentSession->id === $session->id) aria-current="page" @endif>
                                            <div class="conversation-title">{{ $session->title }}</div>
                                            <div class="conversation-time">{{ $session->last_message_at->diffForHumans() }}</div>
                                        </a>
                                        <button type="button" class="conversation-delete-btn" onclick="hideConversation(event, {{ $session->id }})" aria-label="Remove conversation from sidebar">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                @endforeach
                            @else
                                <div style="padding:0.75rem;text-align:center;color:var(--text-muted);font-size:0.78rem;">No conversations yet</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── Accordion: Quick Links ── --}}
            <div class="sb-acc-item" id="acc-links">
                <button type="button" class="sb-acc-trigger" onclick="sbToggle('links')" aria-expanded="false" aria-controls="body-links">
                    <span class="sb-acc-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                    </span>
                    <span class="sb-acc-label">Quick Links</span>
                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>
                <div class="sb-acc-body" id="body-links" inert>
                    <div class="sb-links-inner">
                        <a href="{{ route('student.counselor-directory') }}" class="sb-link">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            Find a Counselor
                        </a>
                        <a href="{{ route('student.appointments') }}" class="sb-link">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            My Appointments
                        </a>
                        <a href="{{ route('student.insights') }}" class="sb-link">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                            View Insights
                        </a>
                        <a href="{{ route('student.counselor-chat') }}" class="sb-link">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
                            Talk to Counselor
                        </a>
                    </div>
                </div>
            </div>

        </div>{{-- /sb-accordion --}}
    </aside>

    <div class="chat-rail-overlay" onclick="toggleChatRail(false)" aria-hidden="true"></div>

    <!-- Main chat area -->
    <div class="chat-main">

        <!-- Chat header -->
        <div class="chat-header">
            <div class="header-left">
                <a href="{{ route('home') }}" class="ai-back-link" aria-label="Back to {{ config('branding.name') }} home">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m15 18-6-6 6-6"/></svg><span>{{ config('branding.name') }}</span>
                </a>
                <button type="button" id="magiSidebarToggle" class="history-btn" onclick="toggleChatRail()" aria-label="Open sidebar" aria-controls="magiSidebar" aria-expanded="false">
                    <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <span>Conversations</span>
                </button>
                <x-magi-avatar size="md" label="MAGI AI companion" animated />
                <div class="header-title">
                    <h1>{{ config('branding.assistant_name') }}</h1>
                    <p>Your {{ config('branding.assistant_name') }} wellness companion</p>
                </div>
            </div>
            <div class="header-right">
                <details class="chat-options" id="chatOptions">
                    <summary aria-label="Conversation options" title="Conversation options">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg>
                    </summary>
                    <div class="chat-options-panel">
                        <a href="{{ route('student.dashboard') }}" data-chat-home>
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m3 10 9-7 9 7v10h-6v-6H9v6H3z"/></svg> Back to home
                        </a>
                        <button type="button" id="magiMotionToggle" aria-label="Pause MAGI motion">Pause MAGI motion</button>
                        <button type="button" id="magiEndConversation">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 5H5v14h3m2-7h10m-4-4 4 4-4 4"/></svg> End conversation
                        </button>
                        <button type="button" id="magiCancelOptions">Cancel</button>
                    </div>
                </details>
            </div>
        </div>

        <!-- Scrollable messages area -->
        <div class="messages-outer" id="messagesOuter">
            <div class="messages-container" id="messagesContainer">

                <aside class="chat-consent-guide" id="chatConsentGuide" role="status" aria-labelledby="chatConsentGuideTitle" @if($aiConsentEnabled) hidden @endif>
                    <div class="chat-consent-guide-icon" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2Zm10-10V7a4 4 0 0 0-8 0v4h8Z"/></svg>
                    </div>
                    <div>
                        <p class="chat-consent-guide-eyebrow">One quick setup</p>
                        <h2 id="chatConsentGuideTitle">Turn on MAGI AI to start chatting</h2>
                        <p class="chat-consent-guide-copy">AI chat is off until you choose to enable it. You can turn it off again anytime.</p>
                        <ol class="chat-consent-steps">
                            <li>Open Settings and choose Privacy &amp; AI.</li>
                            <li>Turn on AI Recommendations, then save your settings.</li>
                        </ol>
                        <div class="chat-consent-actions">
                            <a class="chat-consent-primary" href="{{ route('student.settings') }}#privacy">Open Privacy Settings <span aria-hidden="true">→</span></a>
                            <a class="chat-consent-secondary" href="{{ route('student.journal') }}">Write in my Journal instead</a>
                        </div>
                    </div>
                    <p class="chat-consent-footnote">MAGI offers supportive, non-diagnostic responses. Your choice is optional and can be changed in Settings.</p>
                </aside>

                <section class="welcome-card" id="welcomeCard" aria-labelledby="welcomeTitle" @if(!$aiConsentEnabled || $recentEntries->isNotEmpty()) hidden @endif>
                    <x-magi-avatar size="lg" state="welcome" animated priority class="welcome-icon" aria-hidden="true" />
                    <div class="welcome-message">
                        <h2 id="welcomeTitle">Welcome to MAGI</h2>
                        <p id="welcomeText">Start wherever you feel comfortable.</p>
                        <p id="welcomeStatus" role="status"></p>
                    </div>
                </section>

                <!-- Previous messages from DB -->
                @if(isset($recentEntries) && $recentEntries->count() > 0)
                    @foreach($recentEntries as $entry)
                        <div class="message user">
                            <div class="message-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                            <div class="message-content">
                                <div class="message-bubble">{{ $entry->entry_text }}</div>
                                <div class="message-meta">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:11px;height:11px"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    {{ $entry->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>
                        <div class="message ai">
                            <div class="message-avatar magi-message-avatar">
                    <x-magi-avatar size="sm" state="completed" />
                            </div>
                            <div class="message-content">
                                <div class="message-bubble assistant-message" data-ai-message="{{ base64_encode($entry->ai_response ?? '') }}"></div>
                                <div class="message-meta" data-feedback-anchor="{{ $entry->id }}" data-emotion="{{ $entry->detected_emotion }}" data-evidence="{{ $entry->emotion_evidence_source }}" data-reported-emotion="{{ $entry->student_reported_emotion }}">
                                    {{ $entry->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif

                <template id="magiAvatarSmTemplate"><x-magi-avatar size="sm" state="idle" animated /></template>
            </div><!-- /messages-container -->
        </div><!-- /messages-outer -->

        <!-- Input area -->
        <div class="input-area">
            <button type="button" id="magiScrollLatest" class="magi-scroll-latest" hidden>Jump to latest</button>
            <div class="input-wrapper">
                @if ($errors->any())
                    <div class="error-banner">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif
                <div class="error-banner" id="chatErrorBanner" role="alert" aria-live="polite" style="display:none;">
                    <x-magi-avatar size="sm" state="error" aria-hidden="true" />
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                    <span id="chatErrorText"></span>
                    <a id="chatPrivacySettingsLink" class="chat-error-link" href="{{ route('student.privacy') }}#privacy" style="display:none;">Privacy Settings</a>
                    <a id="chatSessionRecoveryLink" class="chat-error-link" href="{{ route('login') }}" style="display:none;">Sign in again</a>
                </div>
                <form action="{{ route('student.store-entry') }}" method="POST" id="chatForm">
                    @csrf
                    <label for="chatInput" class="magi-composer-label">Message MAGI</label>
                    <div class="input-container">
                        <textarea
                            name="entry_text"
                            class="chat-input"
                            placeholder="{{ $aiConsentEnabled ? "Share what's on your mind..." : 'Enable AI Recommendations in Privacy Settings to start.' }}"
                            rows="1"
                            required
                            maxlength="5000"
                            id="chatInput"
                            aria-label="Message MAGI"
                            @unless($aiConsentEnabled) disabled @endunless
                        >{{ old('entry_text') }}</textarea>
                        <input type="hidden" name="is_anonymous" value="1">
                        <input type="hidden" name="session_id" id="sessionIdInput" value="{{ isset($currentSession) ? $currentSession->id : '' }}">
                        <button type="submit" class="send-button" id="sendButton" aria-label="Send message" @unless($aiConsentEnabled) disabled @endunless>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                            </svg>
                        </button>
                    </div>
                </form>
                <div class="quick-actions" id="quickActions" hidden aria-label="Suggested messages"></div>
                <p class="input-hint"><span class="keyboard-hint">Enter to send · Shift+Enter for a new line</span> <span class="input-safety-note">For reflection, not emergency support.</span></p>
            </div>
        </div>

    </div><!-- /chat-main -->
</div><!-- /chat-wrapper -->


@php($magiEmotionOptions = collect(config('emotion_taxonomy.emotions', []))->map(fn ($emotion) => ['key' => $emotion['key'] ?? '', 'label' => $emotion['display_name'] ?? $emotion['label'] ?? str($emotion['key'] ?? '')->headline()->value()])->filter(fn ($emotion) => $emotion['key'] !== '')->values()->concat(collect(config('emotion_taxonomy.goemotions.labels', []))->map(fn ($label) => ['key' => 'goemotions:'.$label, 'label' => str($label)->headline()->value()]))->unique(fn ($option) => strtolower($option['label']))->values())
<script>
    // Match the chat canvas to the visible phone viewport, including browser
    // chrome and the software keyboard on devices where 100dvh is overstated.
    (() => {
        const chatCanvas = document.querySelector('.chat-wrapper.msc-chat');
        if (!chatCanvas) return;

        const syncChatViewport = () => {
            const visibleHeight = window.visualViewport?.height || window.innerHeight;
            if (visibleHeight > 0) {
                document.documentElement.style.setProperty('--magi-chat-viewport-height', `${Math.round(visibleHeight)}px`);
            }
        };

        syncChatViewport();
        window.addEventListener('resize', syncChatViewport, { passive: true });
        window.visualViewport?.addEventListener('resize', syncChatViewport, { passive: true });
    })();

    let currentSessionId = {{ isset($currentSession) ? $currentSession->id : 'null' }};
    let aiConsentRequired = @json(!$aiConsentEnabled);
    let sessionRecoveryRequired = false;
    let retryPending = null;
    const magiEmotionOptions = @json($magiEmotionOptions);
    const studentInitial = {{ \Illuminate\Support\Js::from(mb_strtoupper(mb_substr((string) auth()->user()->name, 0, 1))) }};
    
    // ===== CACHE DOM ELEMENTS IMMEDIATELY =====
    const chatInput = document.getElementById('chatInput');
    const chatForm = document.getElementById('chatForm');
    const sendButton = document.getElementById('sendButton');
    const messagesContainer = document.getElementById('messagesContainer');
    const messagesOuter = document.getElementById('messagesOuter');
    const magiAvatarSmTemplate = document.getElementById('magiAvatarSmTemplate');

    function magiAvatarMarkup(state = 'completed') {
        const avatar = magiAvatarSmTemplate.content.firstElementChild.cloneNode(true);
        avatar.dataset.state = state;
        if (state === 'completed' || state === 'error') {
            avatar.dataset.animated = 'false';
            avatar.querySelector('.magi-avatar__motion')?.remove();
        }
        return avatar.outerHTML;
    }

    function settleWelcome() {
        const card = document.getElementById('welcomeCard');
        if (card.hidden) return;
        const composer = document.querySelector('.input-area');
        const from = composer.getBoundingClientRect().top;
        document.querySelector('.chat-main').classList.add('chat-started');
        document.getElementById('quickActions').hidden = true;
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && composer.animate) {
            const offset = from - composer.getBoundingClientRect().top;
            if (Math.abs(offset) > 1) {
                composer.animate([{ transform: 'translateY(' + offset + 'px)' }, { transform: 'none' }],
                    { duration: 200, easing: 'cubic-bezier(.22,1,.36,1)' });
            }
        }
    }

    // ===== DEFINE UTILITY FUNCTIONS IMMEDIATELY =====
    const scrollLatest = document.getElementById('magiScrollLatest');
    let followLatest = true;
    function scrollToBottom(smooth = true) {
        if (messagesOuter) {
            if (!followLatest) {
                scrollLatest.hidden = false;
                return;
            }
            const animate = smooth && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            messagesOuter.scrollTo({ top: messagesOuter.scrollHeight, behavior: animate ? 'smooth' : 'instant' });
        }
    }

    messagesOuter.addEventListener('scroll', () => {
        followLatest = messagesOuter.scrollHeight - messagesOuter.clientHeight - messagesOuter.scrollTop < 72;
        scrollLatest.hidden = followLatest;
    }, { passive: true });
    scrollLatest.addEventListener('click', () => {
        followLatest = true;
        scrollToBottom(false);
        chatInput.focus({ preventScroll: true });
    });

    const sidebar = document.getElementById('magiSidebar');
    const sidebarToggle = document.getElementById('magiSidebarToggle');
    const compactViewport = window.matchMedia('(max-width: 991.98px)');
    const mainChat = document.querySelector('.chat-main');

    function toggleChatRail(forceState = null) {
        const wrapper = document.querySelector('.chat-wrapper.msc-chat');
        const mobile = compactViewport.matches;
        const openBefore = mobile ? wrapper.classList.contains('rail-open') : !wrapper.classList.contains('rail-collapsed');
        const shouldOpen = forceState ?? !openBefore;
        wrapper.classList.toggle('rail-open', mobile && shouldOpen);
        if (!mobile) wrapper.classList.toggle('rail-collapsed', !shouldOpen);
        sidebar.inert = !shouldOpen;
        mainChat.inert = mobile && shouldOpen;
        sidebarToggle.setAttribute('aria-expanded', String(shouldOpen));
        sidebarToggle.setAttribute('aria-label', shouldOpen ? 'Close sidebar' : 'Open sidebar');
        if (mobile && shouldOpen) {
            sidebar.querySelector('.rail-close').focus();
        } else if (!shouldOpen && openBefore) {
            sidebarToggle.focus();
        }
    }

    compactViewport.addEventListener('change', () => toggleChatRail(!compactViewport.matches));
    const options = document.getElementById('chatOptions');
    function closeChatOptions(returnFocus = false) {
        if (!options.open) return;
        options.open = false;
        if (returnFocus) options.querySelector('summary').focus();
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && options.open) closeChatOptions(true);
        else if (e.key === 'Escape' && compactViewport.matches && !sidebar.inert) toggleChatRail(false);
        if (e.key !== 'Tab' || !compactViewport.matches || sidebar.inert) return;
        const controls = [...sidebar.querySelectorAll('button:not(:disabled),a[href]')].filter(el => el.getClientRects().length && !el.closest('[inert]'));
        const first = controls[0], last = controls.at(-1);
        if (e.shiftKey && document.activeElement === first && last) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last && first) { e.preventDefault(); first.focus(); }
    });
    document.addEventListener('pointerdown', event => {
        if (!options.contains(event.target)) closeChatOptions();
    });
    document.getElementById('magiCancelOptions').addEventListener('click', () => closeChatOptions(true));
    let magiMotionPaused = false;
    document.getElementById('magiMotionToggle').addEventListener('click', event => {
        magiMotionPaused = !magiMotionPaused;
        window.MagiSpriteAvatar?.setPaused(magiMotionPaused);
        const label = magiMotionPaused ? 'Resume MAGI motion' : 'Pause MAGI motion';
        event.currentTarget.textContent = label;
        event.currentTarget.setAttribute('aria-label', label);
    });
    document.getElementById('magiEndConversation').addEventListener('click', () => {
        closeChatOptions(true);
        endConversation();
    });
    const pendingLeaveLinks = new WeakSet();
    const acceptedLeaveLinks = new WeakSet();
    document.querySelectorAll('[data-chat-home], .ai-back-link, .conversation-content, .sb-link').forEach(link => link.addEventListener('click', event => {
        const destination = event.currentTarget.closest('a[href]');
        if (destination && acceptedLeaveLinks.has(destination)) {
            acceptedLeaveLinks.delete(destination);
            return;
        }
        if (isSubmitting) {
            event.preventDefault();
            closeChatOptions(true);
            if (compactViewport.matches && !sidebar.inert) toggleChatRail(false);
            showChatError('Wait for this reply before leaving the conversation.');
        } else if (chatInput.value.trim() && !retryPending && destination) {
            event.preventDefault();
            if (pendingLeaveLinks.has(destination)) return;
            pendingLeaveLinks.add(destination);
            void window.magiConfirm({
                title: 'Leave this conversation?',
                text: 'Your messages are saved, but the unsent draft will not be kept.',
                confirmButtonText: 'Leave conversation',
                cancelButtonText: 'Keep editing',
                icon: 'warning'
            }).then(confirmed => {
                if (confirmed) {
                    acceptedLeaveLinks.add(destination);
                    destination.click();
                }
            }).finally(() => pendingLeaveLinks.delete(destination));
        }
    }));

    document.addEventListener('DOMContentLoaded', function() {
        renderPersistedAssistantMessages();
        messagesContainer.querySelectorAll('[data-feedback-anchor]').forEach(anchor => {
            const time = document.createElement('span');
            time.className = 'message-time';
            while (anchor.firstChild) time.append(anchor.firstChild);
            anchor.classList.add('message-meta--emotion');
            anchor.append(time);
            anchor.insertAdjacentHTML('afterbegin', emotionFeedbackMarkup(anchor.dataset.feedbackAnchor, anchor.dataset.emotion, anchor.dataset.evidence, anchor.dataset.reportedEmotion));
        });
        toggleChatRail(!compactViewport.matches);
        scrollToBottom(false);
        sbToggle('conversations');
        initializeNewChat();
    });

    // ── Accordion toggle ─────────────────────────────────────────
    function sbToggle(name) {
        const item = document.getElementById('acc-' + name);
        if (!item) return;
        const isOpen = item.classList.contains('open');
        // Close all
        document.querySelectorAll('.sb-acc-item.open').forEach(el => {
            el.classList.remove('open');
            el.querySelector('.sb-acc-trigger').setAttribute('aria-expanded', 'false');
            el.querySelector('.sb-acc-body').inert = true;
        });
        // Open clicked if it was closed
        if (!isOpen) {
            item.classList.add('open');
            item.querySelector('.sb-acc-trigger').setAttribute('aria-expanded', 'true');
            item.querySelector('.sb-acc-body').inert = false;
        }
    }
    // ─────────────────────────────────────────────────────────────

    let welcomeRequest = 0;
    async function initializeNewChat() {
        const card = document.getElementById('welcomeCard');
        if (card.hidden || aiConsentRequired || !currentSessionId) return;

        const call = ++welcomeRequest;
        const status = document.getElementById('welcomeStatus');
        const locale = (navigator.language || '').toLowerCase();
        const language = locale.includes('taglish') ? 'taglish' : /^(fil|tl)(-|$)/.test(locale) ? 'filipino' : 'english';
        const hour = new Date().getHours();
        const payload = { session_id: currentSessionId, language,
            period: hour < 12 ? 'morning' : hour < 18 ? 'afternoon' : 'evening' };
        if (call === 1) status.textContent = 'Preparing your welcome…';
        let finished = false;

        async function requestWelcome() {
            return fetch('/api/ai/initialize-session', {
                method: 'POST', credentials: 'same-origin', cache: 'no-store',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                    'X-CSRF-TOKEN': currentCsrfToken() },
                body: JSON.stringify(payload),
            });
        }

        try {
            let response = await requestWelcome();
            if (response.status === 419) {
                await refreshChatSession();
                response = await requestWelcome();
            }
            const data = await response.json();
            if (call !== welcomeRequest || card.hidden) return;
            if (response.status === 403 && data.code === 'AI_CONSENT_REQUIRED') {
                setAIConsentRequired();
                return;
            }
            if (!response.ok) return;
            if (data.source === 'pending') {
                if (call < 3) setTimeout(() => initializeNewChat(), 1800);
                return;
            }
            if (data.source === 'started') {
                status.textContent = '';
                return;
            }
            if (!data.greeting || !data.intro) return;
            const title = document.getElementById('welcomeTitle');
            const intro = document.getElementById('welcomeText');
            title.textContent = data.greeting;
            intro.textContent = data.intro;
            title.lang = intro.lang = data.language === 'filipino' || data.language === 'taglish' ? 'fil' : 'en';
            const starters = document.getElementById('quickActions');
            starters.replaceChildren();
            for (const value of data.starters || []) {
                if (typeof value !== 'string') continue;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'quick-btn';
                button.lang = title.lang;
                const label = document.createElement('span');
                label.textContent = value;
                button.append(label);
                button.addEventListener('click', () => {
                    if (chatInput.disabled || isSubmitting || retryPending || chatInput.value.trim()) {
                        chatInput.focus();
                        status.textContent = 'Clear your draft before choosing a starter.';
                        return;
                    }
                    quickMessage(value);
                    status.textContent = 'Starter added to your draft.';
                });
                starters.append(button);
            }
            starters.hidden = starters.childElementCount === 0;
            card.dataset.source = data.source;
            card.dataset.ready = '';
            status.textContent = '';
            finished = true;
        } catch {
            // The composer still works when the welcome request fails.
        } finally {
            if (call === welcomeRequest) {
                if (!finished && !card.hidden) status.textContent = '';
            }
        }
    }

    function friendlyEmotion(label) {
        return (label || '').replace(/^(contextual:)?(goemotions:)?/, '')
            .replace(/[_-]+/g, ' ').replace(/\b\w/g, letter => letter.toUpperCase());
    }

    function emotionFeedbackMarkup(entryId, label, source, reported) {
        const safeId = Number(entryId);
        if (!Number.isInteger(safeId) || safeId < 1) return '';
        const options = magiEmotionOptions.map(option =>
            `<option value="${escapeHtml(option.key)}">${escapeHtml(option.label)}</option>`
        ).join('');
        const estimate = label && label !== 'uncertain' && source !== 'uncertain' ? friendlyEmotion(label) : '';
        const saved = source === 'student_uncertain' ? 'You marked this as unclear.'
            : reported ? `Your feedback: ${friendlyEmotion(reported)}.` : '';
        const badge = estimate
            ? `${escapeHtml(estimate)} · AI estimate`
            : source === 'student_uncertain' ? 'Unclear · your feedback' : 'Unclear · AI estimate';
        const feedbackPanelId = `magi-emotion-feedback-${safeId}`;
        return `<div class="emotion-feedback" data-emotion-feedback data-entry-id="${safeId}">
            <span class="emotion-estimate">${badge}</span>
            <button type="button" class="emotion-feedback-toggle" data-emotion-feedback-toggle aria-expanded="false" aria-controls="${feedbackPanelId}" aria-label="Optional emotion feedback">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M7 18.5 3.8 20l.8-3.4A8.5 8.5 0 1 1 7 18.5Z"/></svg>
                <span>Feedback</span>
                <svg class="feedback-chevron" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m7 10 5 5 5-5"/></svg>
            </button>
            <div class="emotion-feedback-fields" id="${feedbackPanelId}" hidden>
                <p class="feedback-note" role="status">${escapeHtml(saved || 'This is optional. You can confirm, correct, or leave the estimate as it is.')}</p>
                <label>How did you feel?
                    <select data-emotion-correction><option value="">Choose an emotion</option>${options}</select>
                </label>
                <div class="emotion-feedback-actions">
                    ${estimate ? '<button type="button" data-emotion-action="confirm">Yes, it fits</button>' : ''}
                    <button type="button" data-emotion-action="correct">Save correction</button>
                    <button type="button" data-emotion-action="unclear">Not sure</button>
                </div>
            </div>
        </div>`;
    }

    async function postEmotionFeedback(container, action, emotion = null) {
        if (!container || container.dataset.saving === '1') return;
        container.dataset.saving = '1';
        const entryId = Number(container.dataset.entryId);
        const payload = { entry_id: entryId, action };
        if (action === 'correct') payload.emotion = emotion;
        try {
            let response = await fetch('/api/ai/emotion-feedback', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': currentCsrfToken(),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });
            if (response.status === 419) {
                await refreshChatSession();
                response = await fetch('/api/ai/emotion-feedback', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': currentCsrfToken(),
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(payload),
                });
            }
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success) throw new Error(data.error || 'Feedback could not be saved.');
            const note = container.querySelector('.feedback-note');
            if (note) note.textContent = action === 'confirm'
                ? 'Saved as confirmed by you.'
                : action === 'correct' ? 'Saved: ' + friendlyEmotion(data.reported_emotion) + '.' : 'Saved as unclear.';
        } catch (error) {
            const note = container.querySelector('.feedback-note');
            if (note) note.textContent = error.message || 'Feedback could not be saved.';
        } finally {
            delete container.dataset.saving;
        }
    }

    if (messagesContainer) {
        messagesContainer.addEventListener('click', event => {
            const toggle = event.target.closest('[data-emotion-feedback-toggle]');
            if (toggle) {
                const panel = document.getElementById(toggle.getAttribute('aria-controls'));
                if (!panel) return;
                const expanded = toggle.getAttribute('aria-expanded') === 'true';
                toggle.setAttribute('aria-expanded', String(!expanded));
                panel.hidden = expanded;
                return;
            }
            const button = event.target.closest('[data-emotion-action]');
            if (!button) return;
            const container = button.closest('[data-emotion-feedback]');
            if (!container) return;
            const action = button.dataset.emotionAction;
            const selected = container.querySelector('[data-emotion-correction]')?.value || null;
            if (action === 'correct' && !selected) {
                const note = container.querySelector('.feedback-note');
                if (note) note.textContent = 'Choose a label first, or use “Not sure”.';
                return;
            }
            postEmotionFeedback(container, action, selected);
        });
        messagesContainer.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            const panel = event.target.closest('.emotion-feedback-fields:not([hidden])');
            if (!panel) return;
            const toggle = panel.closest('[data-emotion-feedback]')?.querySelector('[data-emotion-feedback-toggle]');
            if (!toggle) return;
            event.preventDefault();
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();
        });
    }
    let isSubmitting = false;

    chatInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 144, Math.max(52, window.innerHeight * 0.28)) + 'px';
    });

    window.quickMessage = function(message) {
        chatInput.value = message;
        chatInput.focus();
        chatInput.dispatchEvent(new Event('input'));
    }

    function showTyping() { 
        const typingHtml = `
            <div class="typing-indicator" role="status" aria-live="polite">
                ${magiAvatarMarkup('thinking')}
                <div class="typing-content">
                    <span class="magi-typing-label">MAGI is thinking…</span>
                </div>
            </div>
        `;
        
        // Clear previous typing indicator if any
        const existingTyping = messagesContainer.querySelector('.typing-indicator');
        if (existingTyping) existingTyping.remove();
        
        messagesContainer.insertAdjacentHTML('beforeend', typingHtml);
        scrollToBottom();
    }
    
    function hideTyping() { 
        const typingIndicator = messagesContainer.querySelector('.typing-indicator');
        if (typingIndicator) typingIndicator.remove();
    }

    function addUserMessage(text) {
        const html = `
            <div class="message user is-new">
                <div class="message-avatar">${escapeHtml(studentInitial)}</div>
                <div class="message-content">
                    <div class="message-bubble">${escapeHtml(text)}</div>
                    <div class="message-meta">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:11px;height:11px"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        Just now
                    </div>
                </div>
            </div>`;
        messagesContainer.insertAdjacentHTML('beforeend', html);
        scrollToBottom();
    }

    function addAIMessage(response, emotion, confidence, evidence = {}) {
        const feedbackMarkup = typeof emotionFeedbackMarkup === 'function'
            ? emotionFeedbackMarkup(evidence.entryId, emotion, evidence.source)
            : '';
        
        const html = `
            <div class="message ai is-new">
                <div class="message-avatar magi-message-avatar">${magiAvatarMarkup('responding')}</div>
                <div class="message-content">
                    <div class="message-bubble">${renderAssistantMessage(response)}</div>
                    <div class="message-meta message-meta--emotion">
                        ${feedbackMarkup}
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:11px;height:11px"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span class="message-time">Just now</span>
                    </div>
                </div>
            </div>`;
        messagesContainer.insertAdjacentHTML('beforeend', html);
        hideTyping();
        scrollToBottom();
    }

    // Referral URLs are generated by Laravel. This renderer never consumes
    // model-provided HTML or destinations.
    function addCounselorReferral(referral) {
        if (!referral?.offered || !Array.isArray(referral.actions) || !referral.actions.length) return;
        const card = document.createElement('div');
        card.className = 'message ai counselor-referral';
        const content = document.createElement('div');
        content.className = 'message-content';
        const label = document.createElement('div');
        label.className = 'message-bubble';
        label.textContent = referral.lookup_outcome === 'no_eligible_counselors'
            ? 'Counseling support is not currently listed as available. You can still use the request page to ask for follow-up.'
            : 'If you would like professional support, you can choose one of these options.';
        content.appendChild(label);
        referral.actions.forEach(action => {
            try {
                const url = new URL(action.url, window.location.origin);
                if (url.origin !== window.location.origin) return;
                const link = document.createElement('a');
                link.href = url.pathname + url.search;
                link.className = 'sb-link';
                link.textContent = action.label;
                link.style.margin = '8px 8px 0 0';
                content.appendChild(link);
            } catch (_) { /* Ignore malformed metadata. */ }
        });
        const avatar = document.createElement('div');
        avatar.className = 'message-avatar magi-message-avatar';
        avatar.innerHTML = magiAvatarMarkup('completed');
        card.appendChild(avatar);
        card.appendChild(content);
        messagesContainer.appendChild(card);
        scrollToBottom();
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML.replace(/\n/g, '<br>');
    }

    // Escape model text first, then add only a deliberately small formatting subset.
    // Model output can never create raw HTML, links, buttons, or event handlers.
    // Normalize only an unambiguous sequential inline list returned by the model.
    function normalizeInlineNumberedList(text) {
        const source = String(text || '').replace(/\r\n?/g, '\n');
        if (source.includes('\n')) return source;
        const marker = /(^|\s)(\d{1,2})[.)]\s+/g;
        const matches = [];
        let found;
        while ((found = marker.exec(source)) !== null) {
            const number = Number(found[2]);
            if (number < 1 || number > 20) continue;
            matches.push({ number, start: found.index + found[1].length, contentStart: marker.lastIndex });
        }
        if (matches.length < 3 || matches[0].number !== 1) return source;
        for (let i = 1; i < matches.length; i += 1) {
            if (matches[i].number !== matches[i - 1].number + 1) return source;
        }
        const prefix = source.slice(0, matches[0].start).trim();
        const items = matches.map((item, index) => source.slice(item.contentStart, index + 1 < matches.length ? matches[index + 1].start : source.length).trim());
        if (items.some(item => !item || /^https?:\/\//i.test(item))) return source;
        const headingLike = prefix.length > 0 && prefix.length <= 140 && /:\s*\S/.test(prefix);
        const intro = headingLike ? `## ${prefix}` : prefix;
        return `${intro}${intro ? '\n\n' : ''}${items.map((item, index) => `${index + 1}. ${item}`).join('\n')}`;
    }

    function renderAssistantMessage(text) {
        text = normalizeInlineNumberedList(text);
        const escape = value => { const node = document.createElement('div'); node.textContent = value; return node.innerHTML; };
        const inline = value => escape(value).replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>').replace(/(?<!\*)\*([^*\n]+)\*(?!\*)/g, '<em>$1</em>');
        const lines = String(text || '').replace(/\r\n?/g, '\n').split('\n');
        const output = []; let paragraph = []; let listType = null; let listItems = [];
        const flushParagraph = () => { if (paragraph.length) output.push(`<p>${paragraph.map(inline).join('<br>')}</p>`); paragraph = []; };
        const flushList = () => { if (!listType) return; output.push(`<${listType}>${listItems.map(item => `<li>${inline(item)}</li>`).join('')}</${listType}>`); listType = null; listItems = []; };
        lines.forEach(line => {
            const heading = line.match(/^\s{0,3}(#{1,3})\s+(.+)\s*$/), ordered = line.match(/^\s*\d+[.)]\s+(.+)\s*$/), bullet = line.match(/^\s*[-*\u2022]\s+(.+)\s*$/);
            if (heading) { flushParagraph(); flushList(); output.push(`<h4 class="ai-heading">${inline(heading[2])}</h4>`); }
            else if (ordered || bullet) { flushParagraph(); const type = ordered ? 'ol' : 'ul'; if (listType && listType !== type) flushList(); listType = type; listItems.push((ordered || bullet)[1]); }
            else if (!line.trim()) { flushParagraph(); flushList(); }
            else { flushList(); paragraph.push(line); }
        });
        flushParagraph(); flushList(); return output.join('') || '<p></p>';
    }

    function decodeStoredAssistantMessage(encoded) {
        try { return new TextDecoder().decode(Uint8Array.from(atob(encoded), char => char.charCodeAt(0))); } catch (_) { return ''; }
    }

    function renderPersistedAssistantMessages() {
        document.querySelectorAll('.assistant-message[data-ai-message]').forEach(bubble => {
            const decoded = decodeStoredAssistantMessage(bubble.dataset.aiMessage);
            bubble.innerHTML = decoded ? renderAssistantMessage(decoded) : '<p style="color:#91a29a;font-style:italic;">(Response unavailable)</p>';
            bubble.removeAttribute('data-ai-message');
            bubble.style.visibility = 'visible'; // un-hide after decode
        });
    }
    // Keep the browser deadline aligned with the bounded Laravel-to-Flask timeout.
    const CHAT_REQUEST_TIMEOUT_MS = {{ (int) config('services.mindcare_ml.chat.browser_timeout_ms', 210000) }};

    function newChatRequestId() {
        if (window.crypto?.randomUUID) return window.crypto.randomUUID();
        return 'chat-' + Date.now() + '-' + Math.random().toString(16).slice(2);
    }

    function hideChatError() {
        const banner = document.getElementById('chatErrorBanner');
        const textNode = document.getElementById('chatErrorText');
        const privacyLink = document.getElementById('chatPrivacySettingsLink');
        const sessionRecoveryLink = document.getElementById('chatSessionRecoveryLink');
        if (banner) {
            banner.style.display = 'none';
            banner.classList.remove('is-service-unavailable');
        }
        if (textNode) textNode.textContent = '';
        if (privacyLink) privacyLink.style.display = 'none';
        if (sessionRecoveryLink) sessionRecoveryLink.style.display = 'none';
    }

    function showChatError(message, options = {}) {
        const banner = document.getElementById('chatErrorBanner');
        const textNode = document.getElementById('chatErrorText');
        const privacyLink = document.getElementById('chatPrivacySettingsLink');
        const sessionRecoveryLink = document.getElementById('chatSessionRecoveryLink');

        if (banner && textNode) {
            textNode.textContent = message;
            banner.style.display = 'flex';
            banner.classList.toggle('is-service-unavailable', options.variant === 'service');
            if (privacyLink) privacyLink.style.display = options.showPrivacyLink ? 'inline' : 'none';
            if (sessionRecoveryLink) sessionRecoveryLink.style.display = options.showSessionRecovery ? 'inline' : 'none';
            banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            return;
        }

        console.error(message);
    }

    function setAIConsentRequired() {
        aiConsentRequired = true;
        document.getElementById('welcomeCard').hidden = true;
        hideTyping();
        hideChatError();
        const setupGuide = document.getElementById('chatConsentGuide');
        if (setupGuide && setupGuide.hidden) {
            setupGuide.hidden = false;
            setupGuide.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        if (chatInput) {
            chatInput.disabled = true;
            chatInput.placeholder = 'Enable AI recommendations in Privacy Settings to continue.';
        }
        if (sendButton) sendButton.disabled = true;
        if (!setupGuide) showChatError('AI chat needs your permission first. Open Privacy Settings, turn on AI Recommendations, and save.', { showPrivacyLink: true });
    }

    function resetSendButton() {
        sendButton.disabled = aiConsentRequired || sessionRecoveryRequired;
        isSubmitting = false;
    }

    // Keep an unsent message in this tab only. It is cleared after a successful
    // response and never sent to logs, analytics, or third-party storage.
    const pendingChatStorageKey = `magi.pending-chat.v1.${@json(auth()->id())}`;

    function currentCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    }

    function updateCsrfToken(token) {
        if (!token || typeof token !== 'string') return false;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (!meta) return false;
        meta.content = token;
        return true;
    }

    function persistPendingChat(pending) {
        try {
            sessionStorage.setItem(pendingChatStorageKey, JSON.stringify({
                message: pending.message,
                requestId: pending.requestId,
                sessionId: pending.sessionId ?? currentSessionId,
                savedAt: Date.now(),
            }));
        } catch (storageError) {
            // Some private browsing modes disable sessionStorage; the in-memory
            // retry remains available in that case.
            console.warn('Pending chat could not be persisted in this tab.');
        }
    }

    function clearPendingChat() {
        try { sessionStorage.removeItem(pendingChatStorageKey); } catch (storageError) { /* no-op */ }
    }

    function restorePendingChat() {
        try {
            const raw = sessionStorage.getItem(pendingChatStorageKey);
            if (!raw) return;
            const pending = JSON.parse(raw);
            if (!pending || typeof pending.message !== 'string' || !pending.requestId) return clearPendingChat();
            if (Date.now() - Number(pending.savedAt || 0) > 30 * 60 * 1000) return clearPendingChat();
            if (pending.sessionId !== null && pending.sessionId !== undefined && String(pending.sessionId) !== String(currentSessionId)) return;
            retryPending = { message: pending.message, requestId: pending.requestId, sessionId: pending.sessionId ?? currentSessionId };
            if (chatInput && !chatInput.value) {
                chatInput.value = pending.message;
                chatInput.dispatchEvent(new Event('input'));
            }
        } catch (storageError) {
            clearPendingChat();
        }
    }

    async function refreshChatSession() {
        const response = await fetch('/api/ai/csrf-token', {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });

        // Auth middleware can redirect an expired session to /login; fetch
        // follows redirects, so inspect the final URL as well as the status.
        if (response.redirected && /\/login(?:[/?#]|$)/.test(response.url)) {
            const error = new Error('Your secure session expired.');
            error.code = 'SESSION_EXPIRED';
            throw error;
        }
        if (response.status === 401 || response.status === 403) {
            const error = new Error('Your secure session expired.');
            error.code = 'SESSION_EXPIRED';
            throw error;
        }
        if (!response.ok) {
            const error = new Error('The secure session could not be refreshed.');
            error.code = 'SESSION_REFRESH_FAILED';
            throw error;
        }
        const data = await response.json();
        if (!updateCsrfToken(data?.csrf_token)) {
            const error = new Error('The secure session could not be refreshed.');
            error.code = 'SESSION_REFRESH_FAILED';
            throw error;
        }
        return data.csrf_token;
    }

    async function sendChatRequest(payload, signal) {
        const request = () => fetch('/api/ai/chat', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': currentCsrfToken(),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
            signal,
        });

        let response = await request();
        if (response.status !== 419) return response;

        // Refresh once and replay with the same request_id. Laravel's existing
        // idempotency cache and per-session lock prevent duplicate persistence
        // or duplicate Gemini generation if the first POST actually completed.
        await refreshChatSession();
        response = await request();
        if (response.status === 419) {
            const error = new Error('Your secure session expired.');
            error.code = 'SESSION_EXPIRED';
            throw error;
        }
        return response;
    }

    restorePendingChat();

    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (aiConsentRequired || sessionRecoveryRequired) return false;
        const message = chatInput.value.trim();
        if (!message || isSubmitting) return false;
        settleWelcome();
        followLatest = true;
        const isRetry = retryPending && retryPending.message === message;
        const requestId = isRetry ? retryPending.requestId : newChatRequestId();
        const requestSessionId = isRetry ? retryPending.sessionId : currentSessionId;
        hideChatError();
        isSubmitting = true;
        sendButton.disabled = true;
        if (!isRetry) addUserMessage(message);
        retryPending = { message, requestId, sessionId: requestSessionId };
        persistPendingChat(retryPending);
        chatInput.value = '';
        chatInput.style.height = 'auto';
        showTyping();
        const userId = {{ auth()->user()->id }};
        
        // Local LLM generation can exceed one minute on cold/CPU-bound runs.
        // Keep a finite client timeout, but allow the backend enough time to finish.
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), CHAT_REQUEST_TIMEOUT_MS);
        
        sendChatRequest({
                message: message,
                user_id: userId,
                session_id: requestSessionId,
                request_id: requestId
            }, controller.signal)
        .then(r => {
            clearTimeout(timeoutId);
            
            // Check for HTTP error status
            if (!r.ok) {
                if (r.status === 403) {
                    return r.json().then(data => {
                        if (data.code === 'AI_CONSENT_REQUIRED') {
                            const consentError = new Error(data.error || 'AI recommendations are disabled in your privacy settings.');
                            consentError.code = 'AI_CONSENT_REQUIRED';
                            throw consentError;
                        }
                        throw new Error(data.error || ('HTTP 403: ' + r.statusText));
                    }).catch(parseError => {
                        if (parseError && parseError.code === 'AI_CONSENT_REQUIRED') throw parseError;
                        throw new Error('HTTP 403: ' + r.statusText);
                    });
                }
                // Server returned an error but check if it has JSON body
                if (r.status === 503) {
                    return r.json().then(data => {
                        throw new Error(`Server error (503): ${data.error || 'AI system unavailable'}`);
                    }).catch(parseError => {
                        throw new Error(`Server error (503): AI system unavailable - ${r.statusText}`);
                    });
                } else if (r.status === 500) {
                    return r.json().then(data => {
                        throw new Error(`Server error (500): ${data.error || 'Internal error'}`);
                    }).catch(parseError => {
                        throw new Error(`Server error (500): ${r.statusText}`);
                    });
                } else if (r.status === 422) {
                    return r.json().then(data => {
                        throw new Error(`Validation error: ${data.message || 'Invalid request'}`);
                    }).catch(parseError => {
                        throw new Error(`Validation error (422): ${r.statusText}`);
                    });
                } else if (r.status === 419) {
                    const sessionError = new Error('Your secure session expired.');
                    sessionError.code = 'SESSION_EXPIRED';
                    throw sessionError;
                } else {
                    throw new Error(`HTTP ${r.status}: ${r.statusText}`);
                }
            }
            
            return r.json().then(data => {
                // Verify response structure
                if (!data || typeof data !== 'object') {
                    throw new Error('Invalid response format: expected JSON object');
                }
                return data;
            });
        })
        .then(data => {
            // Validate success response
            if (!data.success || data.available === false) {
                const errorMsg = data.error || data.message || 'Unknown error occurred';
                throw new Error(errorMsg);
            }
            
            // Validate required fields
            if (!data.response || typeof data.response !== 'string' || !data.response.trim()) {
                throw new Error('No valid response from AI system');
            }

            
            const emotionStr = data.emotion || 'neutral';
            
            // DIAGNOSTIC: Log emotion data from response
            addAIMessage(data.response, emotionStr, null, {
                source: data.emotion_data?.evidence_source ?? (data.uncertain ? 'uncertain' : ''),
                entryId: data.entry_id,
            });
            addCounselorReferral(data.counselor_referral);
            
            retryPending = null;
            clearPendingChat();
            sessionRecoveryRequired = false;

            // Update session ID if new
            if (data.session_id) {
                currentSessionId = data.session_id;
            }
            
        })
        .catch(error => { 
            clearTimeout(timeoutId);
            console.error('Chat error:', error);
            hideTyping();
            
            // Distinguish between error types without using a blocking browser alert.
            let errorMsg = 'Failed to send message. Please try again.';
            let errorVariant = null;
            if (error.code === 'AI_CONSENT_REQUIRED') {
                setAIConsentRequired();
            } else if (error.code === 'SESSION_EXPIRED' || error.code === 'SESSION_REFRESH_FAILED') {
                sessionRecoveryRequired = true;
                errorMsg = 'Your secure session expired. Your message is still saved in this tab. Sign in again to continue.';
            } else if (error.name === 'AbortError') {
                errorMsg = 'The AI is taking longer than expected. Your message may still be processing on the server. Please wait a moment before retrying.';
            } else if (error instanceof Error) {
                // Check if this is an AI unavailable error
                if (error.message.includes('503') || error.message.includes('AI Companion is currently unavailable')) {
                    errorMsg = 'MAGI’s AI service is temporarily unavailable. Your settings are okay—please try again later. Your message is still ready to retry.';
                    errorVariant = 'service';
                } else {
                    errorMsg = error.message;
                }
            }

            retryPending = { message, requestId, sessionId: currentSessionId };
            persistPendingChat(retryPending);
            chatInput.value = message;
            chatInput.dispatchEvent(new Event('input'));
            showChatError(errorMsg + (errorVariant ? '' : (error.code === 'SESSION_EXPIRED' || error.code === 'SESSION_REFRESH_FAILED' ? '' : ' Your message is still ready to retry safely.')), {
                variant: errorVariant,
                showSessionRecovery: error.code === 'SESSION_EXPIRED' || error.code === 'SESSION_REFRESH_FAILED',
            });
        })
        .finally(() => {
            // ✅ FIX 1: Always reset button state, whether request succeeded or failed/timed out
            // This ensures the loading spinner is cleared in ALL cases
            clearTimeout(timeoutId);
            resetSendButton();
        });
        return false;
    });

    chatInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && window.matchMedia('(pointer: fine)').matches) {
            e.preventDefault();
            chatForm.requestSubmit();
        }
    });

    window.startNewConversation = async function() {
        if (isSubmitting || retryPending || chatInput.value.trim()) {
            if (compactViewport.matches && !sidebar.inert) toggleChatRail(false);
            showChatError('Finish or clear your draft before starting a new conversation.');
            chatInput.focus();
            return;
        }
        const confirmed = await window.magiConfirm({
            title: 'Start a new conversation?',
            text: 'Your current conversation will be saved in the sidebar.',
            confirmButtonText: 'Start new conversation',
            cancelButtonText: 'Keep conversation',
            icon: 'question'
        });

        if (confirmed) {
            // Do a full page navigation to create new conversation
            // This ensures the page reloads with the updated sidebar (filtering out hidden conversations)
            window.location.href = '{{ route("student.new-conversation") }}';
        }
    }

    window.loadConversation = function(sessionId) { window.location.href = '{{ route("student.ai-chat") }}/' + sessionId; }

    window.endConversation = async function() {
        if (isSubmitting || retryPending || chatInput.value.trim()) {
            showChatError('Finish or clear your draft before ending this conversation.');
            chatInput.focus();
            return;
        }
        const confirmed = await window.magiConfirm({
            title: 'End this conversation?',
            text: 'It will be saved in your history.',
            confirmButtonText: 'End conversation',
            cancelButtonText: 'Keep conversation',
            icon: 'warning'
        });

        if (!confirmed) return;

        const endButton = document.getElementById('magiEndConversation');
        endButton.disabled = true;
        const requestEnd = () => fetch('{{ route("student.end-conversation") }}', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': currentCsrfToken(),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ session_id: currentSessionId })
        });
        try {
            let response = await requestEnd();
            if (response.status === 419) {
                await refreshChatSession();
                response = await requestEnd();
            }
            const data = await response.json();
            if (!response.ok || !data.success || !Number.isInteger(data.session_id)) throw new Error();
            window.location.assign('{{ route("student.ai-chat") }}/' + data.session_id);
        } catch {
            showChatError('Could not start a fresh conversation. Please try again.');
        } finally {
            endButton.disabled = false;
        }
    }

    window.hideConversation = async function(event, sessionId) {
        event.stopPropagation(); // Prevent triggering loadConversation
        
        const confirmed = await window.magiConfirm({
            title: 'Remove conversation from the sidebar?',
            text: 'It will remain in your history and journal.',
            confirmButtonText: 'Remove from sidebar',
            cancelButtonText: 'Keep conversation',
            icon: 'warning'
        });

        if (!confirmed) return;

        const token = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
            const conversationItem = document.querySelector(`[data-session-id="${sessionId}"]`);
            
            fetch(`/student/conversation/${sessionId}/hide`, {
                method: 'DELETE',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => {
                if (r.status === 419) {
                    window.magiAlert('Your session expired. Refresh the page and try again.', 'error');
                    setTimeout(() => window.location.reload(), 1500);
                    return null;
                }
                return r.json();
            })
            .then(data => {
                if (data && data.success) {
                    // Fade out and remove the conversation item
                    conversationItem.style.opacity = '0';
                    conversationItem.style.transform = 'translateX(-10px)';
                    setTimeout(() => {
                        conversationItem.remove();
                        // Show "No conversations" message if list is now empty
                        const listContainer = document.querySelector('.conversations-list');
                        if (listContainer && listContainer.children.length === 0) {
                            listContainer.innerHTML = '<div style="padding:0.75rem;text-align:center;color:var(--text-muted);font-size:0.78rem;">No conversations yet</div>';
                        }
                    }, 200);
                    if (typeof magiToast === 'function') {
                        magiToast('Conversation removed from sidebar');
                    }
                } else if (data) {
                    window.magiAlert('Unable to remove the conversation from your sidebar. Try again.', 'error');
                }
            })
            .catch(error => { 
                console.error('Fetch error:', error);
                window.magiAlert('Unable to remove the conversation from your sidebar. Try again.', 'error');
            });
    }
</script>

@endsection
