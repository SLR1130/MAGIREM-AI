'use strict';

// Deliberately network-only: no student pages, messages, or API responses are
// stored in Cache Storage. Offline navigations receive a branded, bounded
// recovery page; mutations are never intercepted or repeated.
const offlinePage = `<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#103f32"><meta name="robots" content="noindex,nofollow"><title>Temporarily unavailable · MAGIREM</title>
<style>*{box-sizing:border-box}body{margin:0;min-height:100dvh;display:grid;place-items:center;padding:20px;background:radial-gradient(circle at 80% 10%,#dbece2 0,transparent 34%),#f8faf7;color:#263a33;font-family:Inter,system-ui,sans-serif}main{width:min(100%,520px);padding:clamp(22px,5vw,38px);border:1px solid #c4d8cb;border-radius:22px;background:#fff;box-shadow:0 18px 50px #103f3217}header{margin:0 0 22px;color:#236b55;font-size:12px;font-weight:800;letter-spacing:.13em;text-transform:uppercase}h1{margin:0 0 10px;color:#103f32;font-size:clamp(25px,5vw,32px);line-height:1.15;letter-spacing:-.03em}p{margin:0;color:#40584d;font-size:15px;line-height:1.65}#status{min-height:24px;margin-top:16px;color:#103f32;font-size:13px}button{min-height:46px;margin-top:22px;border:1px solid #103f32;border-radius:11px;background:#103f32;color:#fff;padding:10px 17px;font:inherit;font-size:14px;font-weight:700;cursor:pointer}button:disabled{cursor:not-allowed;opacity:.68}button:focus-visible{outline:3px solid #d49a12;outline-offset:3px}@media(max-width:420px){button{width:100%}}@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important}}</style></head>
<body><main><header>MAGIREM · Connection status</header><h1>The service is temporarily unavailable</h1><p>MAGIREM could not be reached. It will check again a few times, then pause so it does not keep sending requests.</p><p id="status" role="status" aria-live="polite" aria-atomic="true">Reconnecting…</p><button type="button" id="retry">Check again</button></main>
<script>(()=>{const status=document.getElementById('status');const button=document.getElementById('retry');const key='magirem:offline-retry:'+location.pathname;const maxAuto=3;const maxTotal=6;const delays=[2000,4000,8000];let attempts=0;let autoAttempts=0;let busy=false;let canPersist=true;let available=false;let lastManualAt=0;try{const saved=JSON.parse(sessionStorage.getItem(key)||'null');if(saved&&Date.now()-saved.startedAt<60000)attempts=Number(saved.attempts)||0;else sessionStorage.removeItem(key)}catch(_){canPersist=false}function persist(){if(!canPersist)return;try{sessionStorage.setItem(key,JSON.stringify({attempts:attempts,startedAt:Date.now()}))}catch(_){canPersist=false}}async function check(automatic){if(busy)return;if(automatic&&autoAttempts>=maxAuto){status.textContent='Automatic checks have stopped. Use Check again when you are ready.';button.disabled=attempts>=maxTotal;return}if(attempts>=maxTotal){status.textContent='Checks are paused briefly to avoid repeated requests. Try again in a minute.';button.disabled=true;return}if(!automatic&&Date.now()-lastManualAt<5000){status.textContent='Please wait a few seconds before checking again.';return}if(!automatic)lastManualAt=Date.now();busy=true;attempts+=1;if(automatic)autoAttempts+=1;persist();button.disabled=true;status.textContent=automatic?'Reconnecting… check '+autoAttempts+' of '+maxAuto+'.':'Checking MAGIREM…';try{const response=await fetch(location.href,{method:'GET',credentials:'same-origin',cache:'no-store',headers:{'Accept':'text/html'}});if(response.ok){available=true;if(canPersist){status.textContent='Connection restored. Loading MAGIREM…';location.replace(location.href);return}status.textContent='Connection restored. Reload this page when you are ready.';button.textContent='Reload page';button.disabled=false;busy=false;return}}catch(_){}busy=false;status.textContent='MAGIREM is still unreachable. No form or action was resubmitted.';button.textContent='Check again';button.disabled=attempts>=maxTotal;if(automatic&&autoAttempts<maxAuto&&attempts<maxTotal){setTimeout(()=>check(true),delays[autoAttempts]||delays[delays.length-1])}}button.addEventListener('click',()=>{if(available){location.reload();return}check(false)});if(!canPersist){status.textContent='MAGIREM is temporarily unavailable. One automatic check will run shortly.';setTimeout(()=>check(true),delays[0])}else if(attempts<maxTotal){setTimeout(()=>check(true),delays[0])}else{status.textContent='Automatic checks have stopped. Use Check again when you are ready.';button.disabled=false}})();</script></body></html>`;

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET' || event.request.mode !== 'navigate') return;
    event.respondWith(fetch(event.request).then((response) => {
        const unavailableStatuses = [502, 503, 504];
        if (unavailableStatuses.includes(response.status)
            && response.headers.get('X-Magirem-Recovery') !== 'branded') {
            return new Response(offlinePage, {
                status: 503,
                headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' },
            });
        }
        return response;
    }).catch(() => new Response(offlinePage, {
        status: 503,
        headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' },
    })));
});

// Browser alerts are raised only after the signed-in page's user-opted-in
// notification poll discovers a new server-side notification. This is not a
// Web Push subscription and will not wake a closed browser/app.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const dataUrl = event.notification.data && event.notification.data.url;
    let destination = new URL(self.registration.scope);
    try {
        const candidate = new URL(dataUrl || self.registration.scope);
        if (candidate.origin === self.location.origin) destination = candidate;
    } catch (_) {
        // Fall back to this app's own scope for malformed notification data.
    }

    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const client of windows) {
            if (new URL(client.url).origin !== self.location.origin) continue;
            await client.focus();
            client.postMessage({ type: 'MAGIREM_OPEN_NOTIFICATIONS' });
            return;
        }
        await self.clients.openWindow(destination.href);
    })());
});
