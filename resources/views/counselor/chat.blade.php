@extends('layouts.app')

@section('title', 'Messages - MAGIREM AI')

@section('content')
<style>
:root{
    --mc-forest:#103F32;
    --mc-emerald:#236B55;
    --mc-gold:#F4C84E;
    --mc-mint:#E6F1EB;
    --mc-mint-2:#F0F7F3;
    --mc-ivory:#F8FAF7;
    --mc-white:#FFFFFF;
    --mc-text:#263A33;
    --mc-muted:#6F8179;
    --mc-border:#DCE7E1;
    --mc-border-strong:#CBDDD4;
    --mc-soft:#F4F8F5;
    --mc-danger:#B94A48;
    --mc-shadow:0 18px 45px rgba(16,63,50,.08);
    --mc-shadow-soft:0 8px 24px rgba(16,63,50,.06);
}

/* Page */
.mc-messages-page{
    width:100%;
    padding:clamp(32px,4vw,48px) clamp(20px,2.2vw,34px) 30px;
    color:var(--mc-text);
}

.mc-page-head{
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    gap:24px;
    margin-bottom:18px;
}

.mc-eyebrow{
    display:flex;
    align-items:center;
    gap:10px;
    color:var(--mc-emerald);
    font-size:12px;
    font-weight:800;
    letter-spacing:.12em;
    text-transform:uppercase;
    margin-bottom:8px;
}

.mc-eyebrow::before{
    content:"";
    width:22px;
    height:2px;
    border-radius:999px;
    background:var(--mc-gold);
}

.mc-page-title{
    margin:0;
    color:var(--mc-forest);
    font-size:clamp(34px,3.2vw,52px);
    line-height:.98;
    letter-spacing:-.045em;
    font-weight:800;
}

.mc-page-subtitle{
    margin:10px 0 0;
    max-width:720px;
    color:var(--mc-muted);
    font-size:14px;
    line-height:1.65;
}

.mc-head-meta{
    flex:0 0 auto;
    display:flex;
    align-items:center;
    gap:10px;
    padding:10px 13px;
    border:1px solid var(--mc-border);
    border-radius:999px;
    background:rgba(255,255,255,.82);
    color:var(--mc-forest);
    font-size:12px;
    font-weight:700;
    box-shadow:0 4px 14px rgba(16,63,50,.04);
}

.mc-head-meta-dot{
    width:8px;
    height:8px;
    border-radius:50%;
    background:#2CB67D;
    box-shadow:0 0 0 4px rgba(44,182,125,.10);
}

/* Main workspace - intentionally TWO columns.
   The old page reserved a hidden 3rd column, causing the large blank space. */
.chat-container{
    width:100%;
    display:grid !important;
    grid-template-columns:260px minmax(0,1fr) !important;
    grid-template-rows:minmax(0,1fr);
    gap:0 !important;
    min-height:0;
    height:min(820px, calc(var(--mc-viewport-height, 100dvh) - 220px));
    background:var(--mc-white);
    border:1px solid var(--mc-border);
    border-radius:20px;
    overflow:hidden;
    box-shadow:var(--mc-shadow);
    position:relative;
}

/* Conversation rail */
.sidebar-left{
    min-width:0;
    min-height:0;
    display:flex;
    flex-direction:column;
    background:#FBFDFC;
    border-right:1px solid var(--mc-border);
    overflow:hidden;
}

.sidebar-header{
    padding:16px 16px 12px;
    background:#FBFDFC;
    color:var(--mc-text);
    border-bottom:1px solid var(--mc-border);
}

.mc-conversation-heading{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    margin-bottom:9px;
}

.mc-conversation-title-wrap{
    display:flex;
    align-items:center;
    gap:10px;
}

.mc-conversation-icon{
    width:34px;
    height:34px;
    border-radius:10px;
    display:flex;
    align-items:center;
    justify-content:center;
    color:var(--mc-forest);
    background:var(--mc-mint);
    flex:0 0 auto;
}

.mc-conversation-icon svg{
    width:18px;
    height:18px;
}

.mc-conversation-title{
    margin:0;
    color:var(--mc-forest);
    font-size:16px;
    font-weight:800;
    letter-spacing:-.015em;
}

.mc-count{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:26px;
    height:26px;
    padding:0 8px;
    border:1px solid var(--mc-border);
    border-radius:999px;
    background:white;
    color:var(--mc-muted);
    font-size:11px;
    font-weight:800;
}

.mc-search{
    position:relative;
}

.mc-search svg{
    position:absolute;
    left:12px;
    top:50%;
    transform:translateY(-50%);
    width:16px;
    height:16px;
    color:#8EA098;
    pointer-events:none;
}

.mc-search input{
    width:100%;
    height:36px;
    padding:0 13px 0 38px;
    border:1px solid var(--mc-border);
    border-radius:12px;
    background:white;
    color:var(--mc-text);
    font:inherit;
    font-size:13px;
    outline:none;
    transition:.2s ease;
}

.mc-search input::placeholder{ color:#9AA9A2; }
.mc-search input:focus{
    border-color:rgba(35,107,85,.55);
    box-shadow:0 0 0 4px rgba(35,107,85,.08);
}

.student-list{
    flex:1;
    min-height:0;
    overflow-y:auto;
    overscroll-behavior:contain;
    padding:9px;
    scrollbar-width:thin;
    scrollbar-color:#C9D9D1 transparent;
}

.student-item{
    width:100%;
    min-width:0;
    padding:13px 12px;
    margin:0 0 7px;
    border:1px solid transparent;
    border-radius:14px;
    background:transparent;
    color:var(--mc-text);
    font:inherit;
    text-align:start;
    cursor:pointer;
    display:flex;
    align-items:center;
    gap:11px;
    position:relative;
    transition:background .18s ease,border-color .18s ease,box-shadow .18s ease,transform .18s ease;
    user-select:none;
    -webkit-user-select:none;
    -moz-user-select:none;
    -ms-user-select:none;
}

@media (hover: hover){
    .student-item:hover{
        background:var(--mc-mint-2);
        border-color:#E0ECE6;
    }
}

.student-item.active{
    background:var(--mc-mint);
    border-color:#CFE2D8;
    box-shadow:inset 3px 0 0 var(--mc-forest);
}

.student-avatar{
    width:42px;
    height:42px;
    border-radius:13px;
    background:var(--mc-forest);
    color:white;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:14px;
    font-weight:800;
    flex:0 0 auto;
    box-shadow:0 5px 14px rgba(16,63,50,.12);
}

.student-item.active .student-avatar{
    background:white;
    color:var(--mc-forest);
    border:1px solid #CFE2D8;
    box-shadow:none;
}

.mobile-conversations-back{
    display:none;
}

.student-info{
    flex:1;
    min-width:0;
}

.student-name{
    display:block;
    margin:0;
    color:var(--mc-forest);
    font-size:13px;
    font-weight:800;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.student-id{
    display:block;
    margin:3px 0 0;
    color:var(--mc-muted);
    font-size:11px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.status-indicator{
    width:8px;
    height:8px;
    border-radius:50%;
    background:#A8B5AF;
    flex:0 0 auto;
}
.status-indicator.online{
    background:#24B47E;
    box-shadow:0 0 0 3px rgba(36,180,126,.10);
}
.status-indicator.unknown{
    background:#D3AA36;
}

/* Main chat */
.chat-panel{
    min-width:0;
    min-height:0;
    display:flex;
    flex-direction:column;
    background:white;
    overflow:hidden;
    position:relative;
}

.chat-header{
    min-height:82px;
    padding:16px 22px;
    display:none;
    align-items:center;
    justify-content:space-between;
    gap:16px;
    background:rgba(255,255,255,.96);
    border-bottom:1px solid var(--mc-border);
    z-index:2;
}

.chat-header-left{
    min-width:0;
    display:flex;
    align-items:center;
    gap:12px;
}

.chat-avatar{
    width:46px;
    height:46px;
    border-radius:14px;
    background:var(--mc-forest);
    color:white;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:15px;
    font-weight:800;
    flex:0 0 auto;
}

.chat-header-info{
    min-width:0;
}

.chat-header-info h3{
    margin:0;
    color:var(--mc-forest);
    font-size:15px;
    font-weight:800;
    letter-spacing:-.01em;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

.chat-header-info p{
    margin:4px 0 0;
    color:var(--mc-muted);
    font-size:11.5px;
    display:flex;
    align-items:center;
    gap:6px;
}

.chat-header-info p svg{
    width:14px;
    height:14px;
    color:var(--mc-emerald);
}

.mc-header-actions{
    display:flex;
    align-items:center;
    gap:8px;
}

.mc-header-action{
    height:38px;
    padding:0 12px;
    border:1px solid var(--mc-border);
    border-radius:10px;
    background:white;
    color:var(--mc-forest);
    font:inherit;
    font-size:11px;
    font-weight:800;
    cursor:pointer;
    display:flex;
    align-items:center;
    gap:7px;
    transition:.18s ease;
}

@media (hover: hover){
    .mc-header-action:hover{
        background:var(--mc-mint-2);
        border-color:#CFE2D8;
    }
}

.mc-header-action svg{
    width:15px;
    height:15px;
}

/* Empty state */
.empty-state{
    flex:1;
    min-height:0;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    text-align:center;
    padding:24px;
    background:
        radial-gradient(circle at 50% 38%, rgba(230,241,235,.72), rgba(248,250,247,0) 34%),
        linear-gradient(180deg,#FFFFFF 0%,#FBFDFC 100%);
}

.mc-empty-icon{
    width:56px;
    height:56px;
    border-radius:16px;
    display:flex;
    align-items:center;
    justify-content:center;
    margin-bottom:12px;
    background:var(--mc-mint);
    color:var(--mc-forest);
    box-shadow:0 12px 30px rgba(16,63,50,.07);
}

.mc-empty-icon svg{
    width:24px;
    height:24px;
}

.mc-empty-title{
    margin:0;
    color:var(--mc-forest);
    font-size:16px;
    line-height:1.2;
    font-weight:800;
    letter-spacing:-.025em;
}

.mc-empty-copy{
    max-width:390px;
    margin:8px 0 0;
    color:var(--mc-muted);
    font-size:12px;
    line-height:1.7;
}

/* Messages */
.messages-area{
    flex:1;
    min-height:0;
    overflow-y:auto;
    display:none;
    padding:24px clamp(18px,2.5vw,34px);
    background:
        linear-gradient(rgba(248,250,247,.92),rgba(248,250,247,.92)),
        radial-gradient(circle at 15% 10%, rgba(230,241,235,.85), transparent 34%);
    scrollbar-width:thin;
    scrollbar-color:#C9D9D1 transparent;
}

.message-bubble{
    display:flex;
    width:100%;
    min-width:0;
    margin:0 0 14px;
    animation:mcMessageIn .22s ease both;
}

.message-bubble.own{
    justify-content:flex-end;
}

.bubble-content{
    display:flex;
    gap:9px;
    width:fit-content;
    max-width:min(78%,680px);
    min-width:0;
    align-items:flex-end;
}

.message-bubble.own .bubble-content{
    flex-direction:row-reverse;
}

.bubble-avatar{
    width:31px;
    height:31px;
    border-radius:10px;
    display:flex;
    align-items:center;
    justify-content:center;
    flex:0 0 auto;
    font-size:10px;
    font-weight:800;
}

.bubble-avatar.own{
    background:var(--mc-forest);
    color:white;
}

.bubble-avatar.other{
    background:var(--mc-mint);
    color:var(--mc-forest);
    border:1px solid #D5E7DE;
}

.bubble-text{
    flex:0 1 auto;
    min-width:0;
    max-width:100%;
    padding:10px 13px 8px;
    border-radius:16px;
    font-size:13px;
    line-height:1.55;
    overflow-wrap:anywhere;
    word-break:break-word;
    box-shadow:0 4px 14px rgba(16,63,50,.04);
}

.bubble-text.own{
    background:var(--mc-forest);
    color:white;
    border-radius:16px 16px 5px 16px;
}

.bubble-text.other{
    background:white;
    color:var(--mc-text);
    border:1px solid var(--mc-border);
    border-radius:16px 16px 16px 5px;
}

.bubble-meta{
    margin-top:5px;
    display:flex;
    align-items:center;
    gap:5px;
    font-size:9.5px;
    white-space:nowrap;
}

.bubble-text.own .bubble-meta{ color:rgba(255,255,255,.68); }
.bubble-text.other .bubble-meta{ color:#8A9A93; }
.bubble-meta svg{ width:11px;height:11px;flex:0 0 11px; }
.bubble-text img{max-width:100%;height:auto}
.bubble-text a{min-width:0;overflow-wrap:anywhere}

.call-history-item{
    width:fit-content;
    max-width:min(100%,360px);
    margin:4px auto 16px;
    padding:9px 13px;
    border:1px solid var(--mc-border);
    border-radius:999px;
    background:rgba(255,255,255,.82);
    color:var(--mc-muted);
    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    font-size:11px;
    line-height:1.4;
}

.call-history-item > svg{
    width:15px;
    height:15px;
    flex:0 0 auto;
    color:var(--mc-emerald);
}

.call-history-details{
    min-width:0;
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    justify-content:center;
    gap:4px 8px;
}

.call-history-details strong{
    color:var(--mc-forest);
    font-weight:800;
}

.call-history-details span{
    color:var(--mc-muted);
}

@keyframes mcMessageIn{
    from{opacity:0;transform:translateY(5px)}
    to{opacity:1;transform:translateY(0)}
}

/* Composer */
.input-area{
    display:none;
    padding:13px 16px 15px;
    background:white;
    border-top:1px solid var(--mc-border);
    position:relative;
}

.input-area--readonly{
    display:none;
    align-items:center;
    gap:10px;
    min-height:74px;
    color:var(--mc-muted);
    font-size:12px;
    line-height:1.5;
}

.input-area--readonly svg{
    width:20px;
    height:20px;
    flex:0 0 auto;
    color:var(--mc-emerald);
}

.input-toolbar{
    display:flex;
    align-items:center;
    gap:7px;
    margin-bottom:9px;
}

.toolbar-btn{
    width:36px;
    height:36px;
    border:1px solid var(--mc-border);
    border-radius:10px;
    background:white;
    color:var(--mc-forest);
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    transition:.18s ease;
}

@media (hover: hover){
    .toolbar-btn:hover{
        background:var(--mc-mint-2);
        border-color:#CFE2D8;
    }
}

.toolbar-btn svg{
    width:17px;
    height:17px;
}

#filePreview{
    margin:0 0 9px !important;
    padding:9px 11px !important;
    border:1px solid var(--mc-border) !important;
    background:var(--mc-mint-2) !important;
    border-radius:10px !important;
    color:var(--mc-forest) !important;
}

.message-form{
    display:flex;
    align-items:stretch;
    gap:10px;
}

.message-form textarea{
    flex:1;
    min-height:88px;
    max-height:96px;
    overflow-y:auto;
    resize:none;
    box-sizing:border-box;
    padding:12px 14px;
    border:1px solid var(--mc-border-strong);
    border-radius:14px;
    background:#FBFDFC;
    color:var(--mc-text);
    font:inherit;
    font-size:13px;
    line-height:1.5;
    outline:none;
    transition:.18s ease;
}

.message-form textarea.is-scrollable{
    overflow-y:auto;
}

.message-form textarea::placeholder{ color:#95A49D; }

.message-form textarea:focus{
    background:white;
    border-color:rgba(35,107,85,.58);
    box-shadow:0 0 0 4px rgba(35,107,85,.08);
}

.send-btn{
    min-height:48px;
    align-self:flex-end;
    min-width:104px;
    padding:0 17px;
    border:0;
    border-radius:13px;
    background:var(--mc-forest);
    color:white;
    font:inherit;
    font-size:12px;
    font-weight:800;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    cursor:pointer;
    transition:transform .18s ease,background .18s ease,box-shadow .18s ease;
    box-shadow:0 8px 20px rgba(16,63,50,.14);
}

@media (hover: hover){
    .send-btn:hover{
        background:var(--mc-emerald);
        transform:translateY(-1px);
        box-shadow:0 10px 24px rgba(16,63,50,.18);
    }
}

.send-btn svg{
    width:16px;
    height:16px;
}

.mc-search input:focus-visible,
.student-item:focus-visible,
.mobile-conversations-back:focus-visible,
.mc-header-action:focus-visible,
.toolbar-btn:focus-visible,
.message-form textarea:focus-visible,
.send-btn:focus-visible,
#emojiPicker button:focus-visible{
    outline:2px solid var(--mc-forest);
    outline-offset:2px;
}

/* Emoji picker */
#emojiPicker{
    position:absolute !important;
    left:16px !important;
    bottom:108px !important;
    width:min(360px,calc(100% - 32px));
    margin:0 !important;
    padding:12px !important;
    border:1px solid var(--mc-border) !important;
    border-radius:14px !important;
    background:white !important;
    box-shadow:0 18px 45px rgba(16,63,50,.14) !important;
    z-index:50 !important;
}

#emojiPicker > div:first-child{
    display:grid !important;
    grid-template-columns:repeat(8,1fr) !important;
    gap:4px !important;
}

#emojiPicker button{
    min-width:0;
    padding:6px !important;
    border-radius:8px !important;
    transition:.14s ease !important;
}

@media (hover: hover){
    #emojiPicker button:hover{
        background:var(--mc-mint-2) !important;
        transform:scale(1.08) !important;
    }
}

/* Keep the old right-panel DOM for JS compatibility, but DO NOT reserve a grid column. */
.sidebar-right{
    display:none !important;
}

/* Image modal */
.image-modal{
    display:none;
    position:fixed;
    inset:0;
    z-index:9999;
    align-items:center;
    justify-content:center;
    padding:30px;
    background:rgba(10,30,24,.92);
    backdrop-filter:blur(7px);
}

.image-modal.active{ display:flex; }

.image-modal-content{
    max-width:min(1000px,92vw);
    max-height:86vh;
}

.image-modal-content img{
    display:block;
    max-width:100%;
    max-height:82vh;
    border-radius:16px;
    box-shadow:0 24px 60px rgba(0,0,0,.35);
}

.image-modal-back{
    position:absolute;
    top:22px;
    left:22px;
    height:42px;
    padding:0 15px;
    border:1px solid rgba(255,255,255,.18);
    border-radius:11px;
    background:rgba(16,63,50,.92);
    color:white;
    font:inherit;
    font-size:12px;
    font-weight:800;
    display:flex;
    align-items:center;
    gap:7px;
    cursor:pointer;
}

.image-modal-back svg{width:16px;height:16px}

/* Responsive */
@media (max-width:1100px){
    .chat-container{
        grid-template-columns:240px minmax(0,1fr) !important;
    }
}

@media (max-width:820px){
    .mc-messages-page{ padding:8px 12px max(12px,env(safe-area-inset-bottom)); }
    .mc-page-head{ align-items:flex-start; flex-direction:column; }
    .mc-head-meta{ display:none; }
    .chat-container{
        height:min(760px,calc(var(--mc-viewport-height, 100dvh) - 200px));
        min-height:0;
        grid-template-columns:minmax(0,1fr) !important;
        grid-template-rows:minmax(0,1fr);
        border-radius:16px;
    }
    .bubble-content{ max-width:88%; }

    .mc-messages-page:has(.chat-container[data-has-selection="1"]){
        padding:6px 10px 8px;
    }

    .mc-messages-page:has(.chat-container[data-has-selection="1"]) .mc-page-head{
        display:none;
    }

    .chat-container[data-has-selection="0"] .chat-panel{ display:none; }

    .chat-container[data-has-selection="1"]{
        height:min(760px,calc(var(--mc-viewport-height, 100dvh) - 100px));
        min-height:0;
    }

    .chat-container[data-has-selection="1"] .sidebar-left{ display:none; }
    .chat-container[data-has-selection="1"] .chat-panel{ display:flex; }
    .mc-search input{ height:44px; }

    .mobile-conversations-back{
        width:44px;
        height:44px;
        flex:0 0 auto;
        display:flex;
        align-items:center;
        justify-content:center;
        padding:0;
        border:1px solid var(--mc-border);
        border-radius:12px;
        background:white;
        color:var(--mc-forest);
        cursor:pointer;
    }

    .mobile-conversations-back svg{
        width:20px;
        height:20px;
    }

    .chat-container[data-has-selection="1"] .chat-panel{
        height:100%;
        min-height:0;
    }

    .chat-container[data-has-selection="1"] .chat-header{
        flex:0 0 auto;
        min-height:68px;
        padding:10px 13px;
    }

    .chat-container[data-has-selection="1"] .chat-avatar{
        width:40px;
        height:40px;
        border-radius:12px;
    }

    .chat-container[data-has-selection="1"] .messages-area{
        flex:1 1 auto;
        min-height:0;
        padding:12px;
    }

    .chat-container[data-has-selection="1"] .bubble-content{
        width:fit-content;
        max-width:min(94%,560px);
    }

    .chat-container[data-has-selection="1"] .input-area{
        flex:0 0 auto;
        padding:8px 10px max(10px,env(safe-area-inset-bottom));
    }

    .chat-container[data-has-selection="1"] .input-toolbar{
        margin-bottom:6px;
    }

    .chat-container[data-has-selection="1"] .toolbar-btn{
        width:44px;
        height:44px;
    }

    .chat-container[data-has-selection="1"] .message-form textarea{
        min-height:46px;
        max-height:96px;
        padding:11px 12px;
        font-size:16px;
    }

    .chat-container[data-has-selection="1"] .send-btn{
        min-height:48px;
    }

    .chat-container[data-has-selection="1"] .input-area--readonly{
        min-height:64px;
        padding:10px 13px;
    }
}

@media (max-width:560px){
    .chat-header{ padding:10px 12px; }
    .mc-header-actions{
        display:flex;
        flex:0 0 auto;
        margin-left:auto;
    }
    .mc-header-action#mcStartVideoCall{
        width:44px;
        height:44px;
        padding:0;
        justify-content:center;
        font-size:0;
    }
    .mc-header-action#mcStartVideoCall svg{
        width:20px;
        height:20px;
    }
    .mc-header-actions .mc-header-action:not(#mcStartVideoCall){
        display:none !important;
    }
    .messages-area{ padding:12px; }
    .input-area{ padding:9px 10px max(10px,env(safe-area-inset-bottom)); }
    .message-form{ gap:7px; }
    .send-btn{
        min-width:48px;
        width:48px;
        padding:0;
        font-size:0;
    }
    .send-btn svg{ width:18px;height:18px; }
    .chat-container[data-has-selection="1"] .chat-header{ min-height:62px; }
    .chat-container[data-has-selection="1"] .chat-header-left{ gap:8px; }
    .chat-container[data-has-selection="1"] .chat-header-info h3{ font-size:14px; }
    .chat-container[data-has-selection="1"] .chat-header-info p{ font-size:10px; }
    .chat-container[data-has-selection="1"] .bubble-content{ max-width:96%; }
    .chat-container[data-has-selection="1"] .bubble-text{ font-size:13px; }
}

@media (prefers-reduced-motion: reduce){
    .student-item,
    .mc-header-action,
    .toolbar-btn,
    .mobile-conversations-back,
    .mc-search input,
    .message-form textarea,
    .send-btn,
    #emojiPicker button{
        transition:none !important;
    }

    .message-bubble{
        animation:none !important;
    }

    .student-item:hover,
    .send-btn:hover,
    #emojiPicker button:hover{
        transform:none !important;
    }
}
</style>

<div class="mc-messages-page">
    <div class="mc-page-head">
        <div>
            <div class="mc-eyebrow">Private communication</div>
            <h1 class="mc-page-title">Messages</h1>
            <p class="mc-page-subtitle">
                Continue confidential conversations with students in one calm, secure counseling workspace.
            </p>
        </div>

        <div class="mc-head-meta" aria-label="Counselor messaging status">
            <span class="mc-head-meta-dot"></span>
            {{ $students->count() }} {{ $students->count() === 1 ? 'student' : 'students' }} available
        </div>
    </div>

    <div
        class="chat-container"
        data-presence-endpoint="{{ route('counselor.presence.index') }}"
        data-preselect-student="{{ isset($student) && $student ? $student->id : '' }}"
        data-has-selection="{{ isset($student) && $student ? '1' : '0' }}"
    >
        <aside class="sidebar-left" id="studentConversations" aria-label="Student conversations">
            <div class="sidebar-header">
                <div class="mc-conversation-heading">
                    <div class="mc-conversation-title-wrap">
                        <div class="mc-conversation-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H2v-2a4 4 0 014-4h3m4 6v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2m14-9a4 4 0 10-8 0 4 4 0 008 0z"/>
                            </svg>
                        </div>
                        <h2 class="mc-conversation-title">Conversations</h2>
                    </div>
                    <span class="mc-count">{{ $students->count() }}</span>
                </div>

                <label class="mc-search">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35m1.35-5.65a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input id="studentSearch" type="search" placeholder="Search conversations..." aria-label="Search conversations" autocomplete="off">
                </label>
            </div>

            <div class="student-list" id="studentList">
                @forelse($students as $s)
                    @php
                        $displayStudentId = $s->student_id ?? str_pad((string)$s->id, 5, '0', STR_PAD_LEFT);
                        $isSelected = isset($student) && $student && (int)$student->id === (int)$s->id;
                    @endphp

                    <button
                        type="button"
                        class="student-item {{ $isSelected ? 'active' : '' }}"
                        data-student-id="{{ $s->id }}"
                        data-search-text="student {{ strtolower((string)$displayStudentId) }} anonymous"
                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                        aria-describedby="student-status-{{ $s->id }}"
                        aria-label="Open conversation with Student #{{ $displayStudentId }}"
                    >
                        <span class="student-avatar">S</span>

                        <span class="student-info">
                            <span class="student-name">Student #{{ $displayStudentId }}</span>
                            <span class="student-id">Anonymous student</span>
                        </span>

                        <span class="status-indicator unknown" id="student-status-{{ $s->id }}" data-presence-user-id="{{ $s->id }}" role="img" aria-label="Checking status" title="Checking status"></span>
                    </button>
                @empty
                    <div style="padding:28px 16px;text-align:center;color:var(--mc-muted);font-size:12px;line-height:1.6;">
                        No students are currently available for messaging.
                    </div>
                @endforelse
            </div>
        </aside>

        <section class="chat-panel" id="chatPanel">
            <div
                class="chat-header"
                id="chatHeader"
                @if(isset($student) && $student) style="display:flex" @endif
            >
                <div class="chat-header-left">
                    <button
                        type="button"
                        class="mobile-conversations-back"
                        id="backToConversations"
                        aria-label="Back to conversations"
                        aria-controls="studentConversations"
                        onclick="returnToConversationList()"
                    >
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 18l-6-6 6-6M9 12h12"/>
                        </svg>
                    </button>
                    <div class="chat-avatar" id="chatAvatar">S</div>
                    <div class="chat-header-info">
                        <h3 id="chatName">
                            @if(isset($student) && $student)
                                Student #{{ $student->student_id ?? str_pad((string)$student->id, 5, '0', STR_PAD_LEFT) }}
                            @else
                                Select a conversation
                            @endif
                        </h3>
                        <p>
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3l7 4v5c0 4.4-3 7.8-7 9-4-1.2-7-4.6-7-9V7l7-4z"/>
                            </svg>
                            Confidential counseling conversation
                        </p>
                    </div>
                </div>

                <div class="mc-header-actions">

                    <button
                        type="button"
                        class="mc-header-action"
                        id="mcStartVideoCall"
                        style="display:none"
                        onclick="MinSuansVideoCall.startCall(Number(document.getElementById('studentId').value))"
                        title="Start private video call"
                        aria-label="Start private video call"
                    >
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 10l4.6-2.3A1 1 0 0121 8.6v6.8a1 1 0 01-1.4.9L15 14M5 6h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/>
                        </svg>
                        Video call
                    </button>
                    <button type="button" class="mc-header-action" onclick="viewStudentProfile()">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"/>
                        </svg>
                        View student
                    </button>
                </div>
            </div>

            <div
                class="empty-state"
                id="emptyState"
                @if(isset($student) && $student) style="display:none" @endif
            >
                <div class="mc-empty-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8M8 14h5m8-2a9 9 0 01-9 9 9.8 9.8 0 01-4.2-.93L3 21l1.4-3.73A8.7 8.7 0 013 12a9 9 0 019-9 9 9 0 019 9z"/>
                    </svg>
                </div>
                <h3 class="mc-empty-title">Select a conversation</h3>
                <p class="mc-empty-copy">
                    Choose a student from the conversation list to view or continue a private counseling conversation.
                </p>
            </div>

            <div
                class="messages-area"
                id="messagesArea"
                @if(isset($student) && $student) style="display:block" @endif
            ></div>

            <div
                class="input-area"
                id="inputArea"
                @if(isset($student) && $student && isset($canSend) && $canSend) style="display:block" @endif
            >
                <div class="input-toolbar">
                    <button
                        type="button"
                        class="toolbar-btn"
                        onclick="document.getElementById('fileInput').click()"
                        title="Attach file"
                        aria-label="Attach file"
                    >
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.2 7 8.6 13.6a2 2 0 102.8 2.8l6.4-6.6a4 4 0 00-5.6-5.6L5.8 10.8a6 6 0 008.5 8.4l6.2-6.2"/>
                        </svg>
                    </button>

                    <button
                        type="button"
                        class="toolbar-btn"
                        onclick="toggleEmojiPicker()"
                        title="Add emoji"
                        aria-label="Add emoji"
                    >
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 10h.01M15 10h.01M9.5 15a4 4 0 005 0M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </button>

                    <button
                        type="button"
                        class="toolbar-btn"
                        onclick="document.getElementById('imageInput').click()"
                        title="Add image"
                        aria-label="Add image"
                    >
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.6-4.6a2 2 0 012.8 0L16 16m-2-2 1.6-1.6a2 2 0 012.8 0L20 14M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </button>
                </div>

                <div id="emojiPicker" style="display:none;">
                    <div>
                        @foreach(['😊','😢','😂','❤️','👍','🙏','😍','🎉','😔','😭','😡','😱','🤔','😴','💪','🌟','😎','🤗','😇','🥰','😌','🙌','💯','✨'] as $emoji)
                            <button
                                type="button"
                                onclick="insertEmoji('{{ $emoji }}')"
                                style="background:none;border:none;font-size:1.5rem;cursor:pointer;line-height:1;"
                            >{{ $emoji }}</button>
                        @endforeach
                    </div>
                </div>

                <div id="filePreview" style="display:none;align-items:center;gap:8px;">
                    <svg style="width:16px;height:16px;flex:0 0 auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.6L19 9.4V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span id="fileName" style="flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>
                    <button
                        type="button"
                        onclick="clearFile()"
                        aria-label="Remove attachment"
                        style="border:0;background:transparent;color:var(--mc-forest);font-size:18px;cursor:pointer;"
                    >×</button>
                </div>

                <form id="messageForm" onsubmit="sendMessage(event)" class="message-form">
                    @csrf
                    <input type="hidden" name="student_id" id="studentId" value="{{ isset($student) && $student ? $student->id : '' }}">
                    <input type="file" id="fileInput" name="attachment" style="display:none" onchange="handleFileSelect(this)" accept=".pdf,.doc,.docx,.txt">
                    <input type="file" id="imageInput" name="attachment" style="display:none" onchange="handleFileSelect(this)" accept="image/*">

                    <textarea
                        id="messageInput"
                        name="message"
                        placeholder="Write a private message..."
                        rows="1"
                        aria-label="Message"
                        oninput="resizeMessageInput(this)"
                    ></textarea>

                    <button type="submit" class="send-btn">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z"/>
                        </svg>
                        Send
                    </button>
                </form>
            </div>
            <div
                class="input-area input-area--readonly"
                id="readOnlyNotice"
                role="status"
                aria-live="polite"
                @if(isset($student) && $student && (!isset($canSend) || !$canSend)) style="display:flex" @endif
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3m0 4h.01M10.3 4.4L2.9 17.2A2 2 0 004.6 20h14.8a2 2 0 001.7-2.8L13.7 4.4a2 2 0 00-3.4 0z"/>
                </svg>
                <span id="readOnlyNoticeText">This conversation is read-only because the appointment’s messaging window has ended or an outcome has been recorded. No new messages or calls can be started.</span>
            </div>
        </section>


    </div>
</div>

<div class="image-modal" id="imageModal">
    <button class="image-modal-back" onclick="closeImageModal()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 19l-7-7 7-7M3 12h18"/>
        </svg>
        Back
    </button>
    <div class="image-modal-content">
        <img id="modalImage" src="" alt="Attachment preview">
    </div>
</div>

<script>
window.authUserId = {{ auth()->id() }};
window.authUserInitial = @json(substr(auth()->user()->name, 0, 1));
</script>

<script src="{{ asset('js/counselor-chat.js') }}?v={{ filemtime(public_path('js/counselor-chat.js')) }}"></script>
<script src="/js/user-presence.js"></script>

@include('components.video-call-overlay')
@endsection
