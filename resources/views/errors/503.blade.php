<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#103f32">
    <title>Temporarily unavailable · MAGIREM</title>
    <style>
        :root{color-scheme:light;--forest:#103f32;--emerald:#236b55;--mint:#e6f1eb;--paper:#f8faf7;--ink:#263a33;--muted:#53675e}
        *{box-sizing:border-box}body{margin:0;min-height:100dvh;display:grid;place-items:center;padding:20px;background:radial-gradient(circle at 80% 10%,#dbece2 0,transparent 34%),var(--paper);color:var(--ink);font-family:Inter,"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif}
        main{width:min(100%,520px);padding:clamp(22px,5vw,38px);border:1px solid rgba(16,63,50,.16);border-radius:22px;background:#fff;box-shadow:0 18px 50px rgba(16,63,50,.09)}
        .brand{margin:0 0 22px;color:var(--emerald);font-size:12px;font-weight:800;letter-spacing:.13em;text-transform:uppercase}h1{margin:0 0 10px;color:var(--forest);font-size:clamp(25px,5vw,32px);line-height:1.15;letter-spacing:-.03em}p{margin:0;color:var(--muted);font-size:15px;line-height:1.65}.status{min-height:24px;margin-top:16px;color:var(--forest);font-size:13px;line-height:1.55}
        .actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:22px}button,a{min-height:46px;display:inline-flex;align-items:center;justify-content:center;padding:10px 17px;border:1px solid var(--emerald);border-radius:11px;background:#fff;color:var(--forest);font:inherit;font-size:14px;font-weight:700;text-decoration:none;cursor:pointer}button.primary,a.primary{background:var(--forest);color:#fff}button:disabled{cursor:not-allowed;opacity:.68}button:focus-visible,a:focus-visible{outline:3px solid #d49a12;outline-offset:3px}.return-link[hidden]{display:none}@media(max-width:420px){.actions>*{width:100%}}
    </style>
</head>
<body>
<main>
    <p class="brand">MAGIREM · Service status</p>
    <h1>The service is temporarily unavailable</h1>
    <p>MAGIREM could not complete this page request. It will check for recovery a few times, then stop and wait for you.</p>
    <p class="status" id="recovery-status" role="status" aria-live="polite" aria-atomic="true">Reconnecting…</p>
    <div class="actions">
        <button class="primary" id="retry-service" type="button">Check again</button>
        <a class="return-link" id="return-link" href="{{ $returnUrl }}" @if($retrySafeGet) hidden @endif>{{ $retrySafeGet ? 'Return to MAGIREM' : 'Return to previous page' }}</a>
    </div>
</main>
<script>
(() => {
    const safeGet = @json($retrySafeGet);
    const retryUrl = '/up';
    const returnUrl = @json($returnUrl);
    const status = document.getElementById('recovery-status');
    const retryButton = document.getElementById('retry-service');
    const returnLink = document.getElementById('return-link');
    const storageKey = `magirem:503-retry:${location.pathname}`;
    const windowMs = 60000;
    const maxAutoAttempts = 3;
    const maxTotalAttempts = 6;
    const delays = [2000, 4000, 8000];
    let attempts = 0;
    let autoAttempts = 0;
    let busy = false;
    let canPersist = true;
    let lastManualAt = 0;
    let serviceAvailable = false;

    try {
        const saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
        if (saved && Date.now() - saved.startedAt < windowMs) attempts = Number(saved.attempts) || 0;
        else sessionStorage.removeItem(storageKey);
    } catch (_) { canPersist = false; }

    function persist() {
        if (!canPersist) return;
        try { sessionStorage.setItem(storageKey, JSON.stringify({ attempts, startedAt: Date.now() })); }
        catch (_) { canPersist = false; }
    }

    function finishSafely() {
        if (safeGet) {
            if (!canPersist) {
                serviceAvailable = true;
                status.textContent = 'The service check succeeded. Reload this page when you are ready.';
                retryButton.disabled = false;
                retryButton.textContent = 'Reload page';
                returnLink.hidden = false;
                return;
            }
            status.textContent = 'The service is responding again. Reloading this page…';
            location.reload();
            return;
        }
        status.textContent = 'The service is responding again. Your request was not repeated; check its status before trying again.';
        retryButton.disabled = true;
        retryButton.textContent = 'Service is available';
        returnLink.hidden = false;
        returnLink.href = returnUrl;
    }

    async function check({ automatic = false } = {}) {
        if (busy) return;
        if (automatic && autoAttempts >= maxAutoAttempts) {
            status.textContent = 'Automatic checks have stopped. Use Check again when you are ready.';
            retryButton.disabled = attempts >= maxTotalAttempts;
            returnLink.hidden = false;
            return;
        }
        if (attempts >= maxTotalAttempts) {
            status.textContent = 'To avoid repeated requests, checks are paused for a minute. You can return to the previous page.';
            retryButton.disabled = true;
            returnLink.hidden = false;
            return;
        }
        const now = Date.now();
        if (!automatic && now - lastManualAt < 5000) {
            status.textContent = 'Please wait a few seconds before checking again.';
            return;
        }
        if (!automatic) lastManualAt = now;
        busy = true;
        attempts += 1;
        if (automatic) autoAttempts += 1;
        persist();
        retryButton.disabled = true;
        status.textContent = automatic
            ? `Reconnecting… automatic check ${autoAttempts} of ${maxAutoAttempts}.`
            : 'Checking MAGIREM…';
        let available = false;
        let retryAfterMs = 0;
        try {
            const response = await fetch(retryUrl, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'text/plain' },
            });
            available = response.ok;
            const retryAfterHeader = response.headers.get('Retry-After');
            const retryAfterSeconds = Number(retryAfterHeader);
            if (!available && Number.isFinite(retryAfterSeconds) && retryAfterSeconds > 0) {
                retryAfterMs = Math.min(15000, retryAfterSeconds * 1000);
            } else if (!available && retryAfterHeader) {
                const retryAt = Date.parse(retryAfterHeader);
                if (Number.isFinite(retryAt) && retryAt > Date.now()) {
                    retryAfterMs = Math.min(15000, retryAt - Date.now());
                }
            }
        } catch (_) {
            available = false;
        }
        busy = false;
        if (available) {
            finishSafely();
            return;
        }
        status.textContent = 'MAGIREM is still unavailable. No form or action was resubmitted.';
        retryButton.textContent = 'Check again';
        retryButton.disabled = attempts >= maxTotalAttempts;
        if (automatic && autoAttempts < maxAutoAttempts && attempts < maxTotalAttempts) {
            const backoff = delays[autoAttempts] || delays[delays.length - 1];
            window.setTimeout(() => check({ automatic: true }), Math.max(backoff, retryAfterMs));
        } else if (automatic) {
            status.textContent = 'Automatic checks have stopped. Use Check again when you are ready.';
            returnLink.hidden = false;
        }
    }

    retryButton.addEventListener('click', () => {
        if (serviceAvailable && safeGet) {
            location.reload();
            return;
        }
        check();
    });
    if (!canPersist) {
        status.textContent = 'The service is temporarily unavailable. One automatic check will run shortly.';
        window.setTimeout(() => check({ automatic: true }), delays[0]);
    } else if (attempts < maxTotalAttempts) {
        window.setTimeout(() => check({ automatic: true }), delays[0]);
    } else {
        status.textContent = 'Automatic checks have stopped. Use Check again when you are ready.';
        retryButton.disabled = false;
        returnLink.hidden = false;
    }
})();
</script>
</body>
</html>
