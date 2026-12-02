<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#103f32">
    <title>Session expired · MAGIREM</title>
    <style>
        :root{color-scheme:light;--forest:#103f32;--emerald:#236b55;--mint:#e6f1eb;--paper:#f8faf7;--ink:#263a33;--muted:#53675e}
        *{box-sizing:border-box}body{margin:0;min-height:100dvh;display:grid;place-items:center;padding:20px;background:radial-gradient(circle at 80% 10%,#dbece2 0,transparent 34%),var(--paper);color:var(--ink);font-family:Inter,"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif}
        main{width:min(100%,520px);padding:clamp(22px,5vw,38px);border:1px solid rgba(16,63,50,.16);border-radius:22px;background:#fff;box-shadow:0 18px 50px rgba(16,63,50,.09)}
        .brand{margin:0 0 22px;color:var(--emerald);font-size:12px;font-weight:800;letter-spacing:.13em;text-transform:uppercase}h1{margin:0 0 10px;color:var(--forest);font-size:clamp(25px,5vw,32px);line-height:1.15;letter-spacing:-.03em}p{margin:0;color:var(--muted);font-size:15px;line-height:1.65}.note{margin-top:14px;padding:12px 14px;border-left:3px solid var(--emerald);border-radius:8px;background:var(--mint);color:var(--forest);font-size:13px;line-height:1.55}
        .actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px}a{min-height:46px;display:inline-flex;align-items:center;justify-content:center;padding:10px 17px;border:1px solid var(--emerald);border-radius:11px;color:var(--forest);font-size:14px;font-weight:700;text-decoration:none}a.primary{background:var(--forest);color:#fff}a:hover{filter:brightness(.96)}a:focus-visible{outline:3px solid #d49a12;outline-offset:3px}@media(max-width:420px){.actions a{width:100%}}
    </style>
</head>
<body>
<main>
    <p class="brand">MAGIREM · Secure session</p>
    <h1>Your session needs a refresh</h1>
    <p>Your sign-in is still active, but MAGIREM could not verify a safe page to return to. The form was not submitted and no action was repeated.</p>
    <div class="note" role="status">Use your browser’s Back control to check any unsaved fields, then review the page before submitting again. Your access permissions remain unchanged.</div>
    <nav class="actions" aria-label="Session recovery actions">
        <a class="primary" href="{{ $signInUrl }}">Sign in</a>
        <a href="{{ $returnUrl }}">Return to MAGIREM</a>
    </nav>
</main>
</body>
</html>
