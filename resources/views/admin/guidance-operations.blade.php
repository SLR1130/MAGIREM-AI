@extends('layouts.app')

@section('title', 'Head Counselor Operations · MAGIREM')

@section('content')
<style>
.admin-guidance-ops,
.admin-guidance-ops * { box-sizing:border-box; }
.admin-guidance-ops {
    --ops-forest:#103f32;
    --ops-emerald:#236b55;
    --ops-mint:#e6f1eb;
    --ops-ivory:#f8faf7;
    --ops-text:#263a33;
    --ops-muted:#566e63;
    --ops-line:rgba(16,63,50,.15);
    width:min(1480px,100%);
    margin:0 auto;
    padding:20px clamp(14px,2.5vw,30px) 36px;
    color:var(--ops-text);
    font-family:Inter,"Plus Jakarta Sans",system-ui,sans-serif;
}
.ago-head { display:flex; align-items:flex-end; justify-content:space-between; gap:20px; margin-bottom:16px; }
.ago-head h1 { margin:0; color:var(--ops-forest); font-size:clamp(26px,3vw,38px); line-height:1.12; letter-spacing:-.035em; }
.ago-kicker { display:block; margin-bottom:7px; color:var(--ops-emerald); font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
.ago-head p { max-width:720px; margin:8px 0 0; color:var(--ops-muted); font-size:14px; line-height:1.55; }
.ago-period { display:grid; grid-template-columns:auto minmax(150px,1fr) auto; align-items:center; gap:9px; min-width:330px; padding:10px 12px; border:1px solid var(--ops-line); border-radius:13px; background:#fff; }
.ago-period label { color:var(--ops-forest); font-size:12px; font-weight:700; }
.ago-period select { min-height:44px; width:100%; padding:8px 10px; border:1px solid var(--ops-line); border-radius:9px; background:var(--ops-ivory); color:var(--ops-forest); font:inherit; font-size:13px; }
.ago-period button { min-height:44px; padding:8px 14px; border:0; border-radius:9px; background:var(--ops-forest); color:#fff; font:inherit; font-size:13px; font-weight:750; cursor:pointer; }
.ago-period button:hover { background:var(--ops-emerald); }
.ago-period :focus-visible,
.ago-link:focus-visible { outline:3px solid #b48624; outline-offset:3px; }
.ago-note { display:flex; gap:10px; align-items:flex-start; margin:0 0 16px; padding:12px 14px; border:1px solid rgba(35,107,85,.18); border-radius:12px; background:var(--ops-mint); color:#234b3d; font-size:13px; line-height:1.5; }
.ago-note strong { flex:none; color:var(--ops-forest); }
.ago-health { display:flex; flex-wrap:wrap; gap:8px; margin:0 0 18px; }
.ago-health-item { display:inline-flex; align-items:center; gap:7px; min-height:36px; padding:7px 10px; border:1px solid var(--ops-line); border-radius:999px; background:#fff; color:var(--ops-forest); font-size:12px; font-weight:700; }
.ago-health-item::before { content:""; width:8px; height:8px; border-radius:50%; background:#9b6e2d; }
.ago-health-item[data-state="available"]::before { background:#16764d; }
.ago-health-item[data-state="unavailable"]::before { background:#a43c37; }
.ago-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin:0 0 18px; }
.ago-card { min-width:0; padding:15px; border:1px solid var(--ops-line); border-radius:14px; background:#fff; box-shadow:0 8px 22px rgba(16,63,50,.045); }
.ago-card h2 { margin:0; color:var(--ops-muted); font-size:12px; font-weight:750; }
.ago-value { display:block; margin:8px 0 4px; color:var(--ops-forest); font-size:26px; line-height:1.1; font-variant-numeric:tabular-nums; font-weight:850; }
.ago-card p { margin:0; color:var(--ops-muted); font-size:12px; line-height:1.45; }
.ago-section { margin-top:20px; padding:18px; border:1px solid var(--ops-line); border-radius:16px; background:var(--ops-ivory); scroll-margin-top:90px; }
.ago-section-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:12px; }
.ago-section-head h2 { margin:0; color:var(--ops-forest); font-size:20px; letter-spacing:-.02em; }
.ago-section-head p { max-width:640px; margin:5px 0 0; color:var(--ops-muted); font-size:13px; line-height:1.5; }
.ago-status-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; }
.ago-status { padding:12px; border:1px solid var(--ops-line); border-radius:11px; background:#fff; }
.ago-status span { display:block; color:var(--ops-muted); font-size:12px; font-weight:700; }
.ago-status strong { display:block; margin-top:5px; color:var(--ops-forest); font-size:22px; font-variant-numeric:tabular-nums; }
.ago-empty { padding:14px; border:1px dashed var(--ops-line); border-radius:10px; background:#fff; color:var(--ops-muted); font-size:13px; }
.ago-links { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; }
.ago-link { display:inline-flex; align-items:center; justify-content:center; min-height:44px; padding:8px 12px; border:1px solid var(--ops-line); border-radius:9px; background:#fff; color:var(--ops-forest); font-size:13px; font-weight:750; text-decoration:none; }
.ago-link:hover { background:var(--ops-mint); }
.ago-link.primary { background:var(--ops-forest); color:#fff; }
.ago-link.primary:hover { background:var(--ops-emerald); }
@media(max-width:1100px) { .ago-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } }
@media(max-width:760px) {
    .admin-guidance-ops { padding:14px 12px 28px; }
    .ago-head { align-items:stretch; flex-direction:column; }
    .ago-period { min-width:0; grid-template-columns:auto minmax(0,1fr); }
    .ago-period button { grid-column:1 / -1; }
    .ago-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px; }
    .ago-status-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .ago-section { padding:14px; }
}
@media(max-width:390px) { .ago-grid { grid-template-columns:1fr; } }
@media(prefers-reduced-motion:reduce) { .ago-link,.ago-period button { transition:none; } }
</style>

<section class="admin-guidance-ops" aria-labelledby="guidance-operations-title">
    <header class="ago-head">
        <div>
            <span class="ago-kicker">Administrative oversight</span>
            <h1 id="guidance-operations-title">Head Counselor operations</h1>
            <p>Monitor staffing, service volume, appointments, and platform activity. This view contains counts only; private counseling content stays with authorized case staff.</p>
        </div>
        <form class="ago-period" method="get" action="{{ route('admin.guidance-operations') }}">
            <label for="operations-period">Reporting period</label>
            <select id="operations-period" name="period">
                @foreach(['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', 'all' => 'All available time'] as $value => $label)
                    <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit">Apply</button>
        </form>
    </header>

    <p class="ago-note"><strong>Privacy boundary</strong><span>Appointment and message figures are operational totals only. Journal and consent-scoped emotion activity is withheld below five distinct students; zero means no records, while unavailable means the source is not present.</span></p>

    <div class="ago-health" aria-label="Core service connectivity">
        <span class="ago-health-item" data-state="{{ $operations['database_health'] }}" role="status">MySQL {{ $operations['database_health'] === 'available' ? 'connection available' : 'connection unavailable' }}</span>
        <span class="ago-health-item" data-state="{{ $operations['ml_listener_health'] }}" role="status">ML service listener {{ $operations['ml_listener_health'] === 'available' ? 'reachable' : 'unavailable' }}</span>
        <span class="ago-health-item" data-state="available">Laravel admin page available</span>
    </div>

    <section class="ago-grid" aria-label="Administrative overview metrics">
        <article class="ago-card"><h2>Registered students</h2><strong class="ago-value">{{ number_format($operations['students']) }}</strong><p>{{ number_format($operations['new_students']) }} registered in {{ strtolower($operations['period_label']) }}.</p></article>
        <article class="ago-card"><h2>Active students</h2><strong class="ago-value">{{ $operations['active_students']['value'] ?? ($operations['active_students']['state'] === 'suppressed' ? 'Withheld' : 'Unavailable') }}</strong><p>Accounts seen in the last 30 days; privacy minimum {{ $operations['minimum'] }}.</p></article>
        <article class="ago-card"><h2>Active counselors</h2><strong class="ago-value">{{ number_format($operations['counselors']) }}</strong><p>Approved counselor-role accounts. Admins are counted separately.</p></article>
        <article class="ago-card"><h2>Active administrators</h2><strong class="ago-value">{{ number_format($operations['admins']) }}</strong><p>Approved active administrator accounts; not classified as counselors.</p></article>
        <article class="ago-card"><h2>Consented AI interactions</h2><strong class="ago-value">{{ $operations['ai_interactions']['value'] ?? ($operations['ai_interactions']['state'] === 'suppressed' ? 'Withheld' : 'Unavailable') }}</strong><p>{{ $operations['period_label'] }}; only current analytics consent is included.</p></article>
        <article class="ago-card"><h2>Personal journal activity</h2><strong class="ago-value">{{ $operations['journals']['value'] ?? ($operations['journals']['state'] === 'suppressed' ? 'Withheld' : 'Unavailable') }}</strong><p>{{ $operations['period_label'] }}; aggregate count only, never journal text.</p></article>
        @if($operations['can_review_accounts'])
            <article class="ago-card"><h2>Account review queue</h2><strong class="ago-value">{{ number_format((int) $operations['pending_reviews']) }}</strong><p>Pending applications; applicant records remain in the reviewer workflow.</p></article>
        @endif
    </section>

    <section class="ago-section" id="appointments" aria-labelledby="operations-appointments-title">
        <div class="ago-section-head"><div><h2 id="operations-appointments-title">Appointments</h2><p>Status totals for appointments created in {{ strtolower($operations['period_label']) }}. No names, reasons, notes, or counselor-linked records are displayed.</p></div><span class="ago-health-item" data-state="available">{{ $operations['pending_backlog'] === null ? 'Unavailable' : number_format($operations['pending_backlog']).' open requests' }}</span></div>
        <div class="ago-status-grid">
            @foreach($operations['appointments'] as $status => $count)
                <article class="ago-status"><span>{{ ucfirst($status) }}</span><strong>{{ number_format($count) }}</strong></article>
            @endforeach
        </div>
        <div class="ago-links"><a class="ago-link" href="{{ route('admin.reports', ['period' => $period]) }}">Open privacy-safe reports</a></div>
    </section>

    <section class="ago-section" id="messages" aria-labelledby="operations-messages-title">
        <div class="ago-section-head"><div><h2 id="operations-messages-title">Messages</h2><p>Volume-only monitoring. This administrative page never loads message bodies, participants, attachments, or counselor case notes.</p></div></div>
        <div class="ago-status-grid">
            <article class="ago-status"><span>Total messages · {{ strtolower($operations['period_label']) }}</span><strong>{{ $operations['messages']['value'] === null ? 'Unavailable' : number_format($operations['messages']['value']) }}</strong></article>
            <article class="ago-status"><span>Unread messages · same period</span><strong>{{ $operations['messages']['unread'] === null ? 'Unavailable' : number_format($operations['messages']['unread']) }}</strong></article>
        </div>
        <div class="ago-links">
            <a class="ago-link primary" href="{{ route('admin.users', ['role' => 'student']) }}">Open student accounts</a>
            @if(auth()->user()?->canAccessGuidanceWorkspace())
                <a class="ago-link" href="{{ route('counselor.messages') }}">Open explicitly authorized casework</a>
            @else
                <span class="ago-link" aria-label="Private message content requires authorized counselor casework">Private message content · assigned casework only</span>
            @endif
        </div>
    </section>

    <section class="ago-section" id="students" aria-labelledby="operations-students-title">
        <div class="ago-section-head"><div><h2 id="operations-students-title">Students</h2><p>Open the existing account directory filtered to student accounts. This does not grant access to journals, emotional histories, or private conversations.</p></div></div>
        <div class="ago-links"><a class="ago-link primary" href="{{ route('admin.users', ['role' => 'student']) }}">Manage student accounts</a><a class="ago-link" href="{{ route('admin.users') }}">View all users</a></div>
    </section>
</section>
@endsection
