<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:24px;background:#f5f8f5;color:#173e30;font-family:Arial,sans-serif;line-height:1.6">
    <main style="max-width:520px;margin:auto;padding:28px;background:#fff;border:1px solid #dcebe2;border-radius:16px">
        <p style="margin:0 0 16px;font-weight:bold;color:#246a50">MAGIREM AI</p>
        <h1 style="font-size:22px;line-height:1.3;margin:0 0 12px">{{ $kind === 'account_verification' ? 'A registration needs review' : 'You have an update' }}</h1>
        <p>{{ match ($kind) {
            'call' => 'There was a recent call attempt for you.',
            'appointment' => 'Appointment activity is available in your secure MAGIREM workspace.',
            'message' => 'A new appointment-related message is waiting in your secure MAGIREM workspace.',
            'account_verification' => 'A student registration is awaiting review by an authorized reviewer.',
            default => 'An update is available in your secure MAGIREM workspace.',
        } }}</p>
        <p>Sign in to MAGIREM AI to view the details and any next steps.</p>
        <p style="margin:24px 0"><a href="{{ $actionUrl ?: route('login') }}" style="display:inline-block;background:#103f32;color:#fff;text-decoration:none;padding:11px 18px;border-radius:9px">Open MAGIREM AI</a></p>
        <p style="font-size:12px;color:#687e71">This email does not include message content, journal entries, emotional estimates, or consultation details.</p>
    </main>
</body>
</html>
