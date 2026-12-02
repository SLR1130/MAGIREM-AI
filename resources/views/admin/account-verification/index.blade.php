@extends('layouts.app')

@section('title','Account verification · MAGIREM AI')

@section('content')
@php
    $statusNames = ['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected','needs_information'=>'Needs information','suspended'=>'Suspended'];
    $countFor = fn($key) => (int) $counts->where('approval_status',$key)->sum('aggregate');
@endphp
<style>
.avi,.avi *{box-sizing:border-box}.avi{--forest:#103f32;--emerald:#236b55;--mint:#e6f1eb;--paper:#f8faf7;--ink:#263a33;--muted:#71837a;--line:rgba(16,63,50,.11);width:100%;max-width:1480px;margin:auto;padding:22px;color:var(--ink);font-family:Inter,"Plus Jakarta Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}.avi a{text-decoration:none;color:inherit}.avi-head{display:flex;justify-content:space-between;align-items:flex-end;gap:18px;margin-bottom:18px}.avi-kicker{color:var(--emerald);font-size:10px;font-weight:850;letter-spacing:.14em;text-transform:uppercase}.avi-kicker:before{content:"";display:inline-block;width:18px;height:2px;margin:0 8px 3px 0;background:#f4c84e}.avi h1{margin:8px 0 4px;color:var(--forest);font-size:clamp(29px,3vw,40px);letter-spacing:-.045em;line-height:1.05}.avi-head p{margin:0;color:var(--muted);font-size:12px;line-height:1.55}.avi-counts{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:14px}.avi-count{padding:14px;border:1px solid var(--line);border-radius:13px;background:white;box-shadow:0 5px 18px rgba(16,63,50,.035)}.avi-count strong{display:block;color:var(--forest);font-size:24px;line-height:1}.avi-count span{display:block;margin-top:6px;color:var(--muted);font-size:9px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}.avi-tabs{display:flex;flex-wrap:wrap;gap:7px;margin-bottom:12px}.avi-tab{display:inline-flex;align-items:center;gap:7px;min-height:35px;padding:0 12px;border:1px solid var(--line);border-radius:999px;background:white;color:var(--muted);font-size:10px;font-weight:750}.avi-tab.active{border-color:var(--forest);background:var(--forest);color:#fff}.avi-tab b{font-size:9px}.avi-filter{display:grid;grid-template-columns:minmax(220px,1fr) 190px auto auto;gap:9px;align-items:end;margin-bottom:12px;padding:14px;border:1px solid var(--line);border-radius:14px;background:white}.avi-filter label{display:block;margin-bottom:5px;color:var(--muted);font-size:9px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}.avi-filter input,.avi-filter select{width:100%;height:39px;padding:0 11px;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--ink);font:inherit;font-size:11px}.avi-btn{min-height:39px;display:inline-flex;align-items:center;justify-content:center;padding:0 13px;border:1px solid transparent;border-radius:9px;background:var(--forest);color:#fff!important;font:inherit;font-size:10px;font-weight:780;cursor:pointer}.avi-btn:hover{background:#174f3f}.avi-btn--light{border-color:var(--line);background:#fff;color:var(--forest)!important}.avi-table-shell{overflow:hidden;border:1px solid var(--line);border-radius:15px;background:white}.avi-table-wrap{overflow-x:auto}.avi-table{width:100%;border-collapse:collapse;min-width:760px}.avi-table th{padding:11px 13px;background:#f8faf7;color:#7b8b83;text-align:left;font-size:8px;letter-spacing:.08em;text-transform:uppercase}.avi-table td{padding:12px 13px;border-top:1px solid rgba(16,63,50,.07);font-size:10px;vertical-align:middle}.avi-table tr:hover td{background:#fbfdfb}.avi-person{display:flex;align-items:center;gap:10px;min-width:210px}.avi-avatar{width:35px;height:35px;display:grid;place-items:center;flex:0 0 35px;border-radius:11px;background:var(--mint);color:var(--forest);font-size:11px;font-weight:850}.avi-person strong,.avi-person small{display:block}.avi-person strong{color:var(--forest);font-size:11px}.avi-person small{margin-top:3px;color:var(--muted);font-size:9px}.avi-pill{display:inline-flex;padding:6px 8px;border-radius:999px;background:#fff4d8;color:#805c12;font-size:8px;font-weight:850;text-transform:uppercase}.avi-pill--approved{background:#edf8f2;color:#216e55}.avi-pill--rejected,.avi-pill--suspended{background:#fff0ee;color:#9b443e}.avi-pill--needs_information{background:#edf5f7;color:#3e6573}.avi-empty{padding:35px 18px;text-align:center;color:var(--muted);font-size:12px}.avi-pagination{padding:12px 14px;border-top:1px solid var(--line)}.avi-pagination nav{font-size:11px}.avi-note{margin-top:12px;color:var(--muted);font-size:10px;line-height:1.5}
.avi-counts{grid-template-columns:repeat(6,minmax(0,1fr))}
@media(max-width:900px){.avi-counts{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:760px){.avi{padding:15px 11px 26px}.avi-head{align-items:flex-start;flex-direction:column}.avi-counts{grid-template-columns:repeat(2,minmax(0,1fr))}.avi-filter{grid-template-columns:1fr 1fr}.avi-filter .wide{grid-column:1/-1}.avi-filter .avi-btn{width:100%}}
</style>
@include('admin.partials.workspace-polish')
<style>
@media(max-width:1024px){
    body.admin-layout{display:block;width:100%;max-width:100vw;min-width:0;height:auto!important;min-height:100dvh;overflow-x:hidden;overflow-y:auto!important;-webkit-overflow-scrolling:touch;touch-action:pan-y}
    body.admin-layout .app-main{display:block;grid-column:1 / -1;grid-row:auto;position:relative;left:0;width:100%;max-width:100vw;min-width:0;height:auto!important;min-height:0;margin:0;padding:0;overflow:visible!important;overscroll-behavior-y:auto;touch-action:pan-y}
    body.admin-layout .app-main>.content-wrapper{display:block;position:relative;left:0;width:100%;max-width:100vw;min-width:0;height:auto;margin:0;padding:0;overflow:visible}
    body.admin-layout .app-main .avi{display:block;width:100%;min-width:0;max-width:980px;margin:0 auto;padding:16px clamp(12px,3vw,22px) 28px}
    body.admin-layout .app-main .avi>*{min-width:0;max-width:100%}
    body.admin-layout .app-main .avi nav.avi-tabs{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));width:100%;min-width:0;overflow:visible}
    body.admin-layout .app-main .avi nav.avi-tabs[aria-label="Filter by account creation workflow"]{grid-template-columns:minmax(0,1fr)}
    body.admin-layout .app-main .avi .avi-tab{min-width:0;justify-content:space-between;flex-wrap:wrap;white-space:normal;overflow-wrap:anywhere}
    body.admin-layout .app-main .avi .avi-tab b{flex:0 0 auto;margin-left:6px}
    body.admin-layout .app-main .avi .avi-filter{grid-template-columns:minmax(0,1fr);min-width:0}
    body.admin-layout .app-main .avi .avi-filter .wide{grid-column:auto}
    body.admin-layout .app-main .avi .avi-filter>div:not(.wide){grid-column:auto}
}
@media(max-width:480px){
    body.admin-layout .app-main .avi .avi-counts{grid-template-columns:repeat(2,minmax(0,1fr))}
}
</style>
<style>.avi-flash{margin:0 0 12px;padding:11px 13px;border:1px solid #b7d9c5;border-radius:10px;background:#edf8f2;color:#103f32;font-size:12px;line-height:1.5}</style>
<main class="avi">
    <header class="avi-head"><div><span class="avi-kicker">Identity &amp; access</span><h1>Account verification</h1><p>Review student and counselor applications before granting access to protected MAGIREM AI features.</p></div><a class="avi-btn avi-btn--light avi-back" href="{{ route('admin.users') }}" aria-label="Back to users" title="Back to users"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 12H5m7-7-7 7 7 7"/></svg></a></header>
    @if(session('success'))<div class="avi-flash" role="status">{{ session('success') }}</div>@endif
    @if(session('info'))<div class="avi-flash" role="status">{{ session('info') }}</div>@endif
    <section class="avi-counts" aria-label="Application totals">
        <div class="avi-count"><strong>{{ $counts->sum('aggregate') }}</strong><span>All applications</span></div>
        @foreach($statusNames as $key=>$label)<div class="avi-count"><strong>{{ $countFor($key) }}</strong><span>{{ $label }}</span></div>@endforeach
    </section>
    <nav class="avi-tabs" aria-label="Filter applications by status">
        @foreach($statusNames as $key=>$label)<a class="avi-tab {{ $status===$key?'active':'' }}" @if($status===$key) aria-current="page" @endif href="{{ route('admin.account-verification.index',['status'=>$key,'role'=>$role,'source'=>$source,'q'=>$search]) }}">{{ $label }} <b>{{ $countFor($key) }}</b></a>@endforeach
        <a class="avi-tab {{ $status==='all'?'active':'' }}" @if($status==='all') aria-current="page" @endif href="{{ route('admin.account-verification.index',['status'=>'all','role'=>$role,'source'=>$source,'q'=>$search]) }}">All <b>{{ $counts->sum('aggregate') }}</b></a>
    </nav>
    <nav class="avi-tabs" aria-label="Filter by account creation workflow">
        <a class="avi-tab {{ $source==='self_registration'?'active':'' }}" @if($source==='self_registration') aria-current="page" @endif href="{{ route('admin.account-verification.index',['status'=>$status,'role'=>$role,'source'=>'self_registration','q'=>$search]) }}">Self-registered applicants <b>{{ $sourceCounts['self_registration'] }}</b></a>
        <a class="avi-tab {{ $source==='admin_created'?'active':'' }}" @if($source==='admin_created') aria-current="page" @endif href="{{ route('admin.account-verification.index',['status'=>$status,'role'=>$role,'source'=>'admin_created','q'=>$search]) }}">Admin-created restricted accounts <b>{{ $sourceCounts['admin_created'] }}</b></a>
        <a class="avi-tab {{ $source==='all'?'active':'' }}" @if($source==='all') aria-current="page" @endif href="{{ route('admin.account-verification.index',['status'=>$status,'role'=>$role,'source'=>'all','q'=>$search]) }}">Both workflows</a>
    </nav>
    <form class="avi-filter" method="GET" action="{{ route('admin.account-verification.index') }}">
        <div class="wide"><label for="avi-search">Search applications</label><input id="avi-search" type="search" name="q" value="{{ $search }}" placeholder="Name, institutional email, student ID, or campus"></div>
        <div><label for="avi-role">Requested role</label><select id="avi-role" name="role"><option value="all" @selected($role==='all')>All roles</option><option value="student" @selected($role==='student')>Student</option><option value="counselor" @selected($role==='counselor')>Counselor</option></select></div>
        <input type="hidden" name="status" value="{{ $status }}"><input type="hidden" name="source" value="{{ $source }}"><button class="avi-btn" type="submit">Apply filters</button><a class="avi-btn avi-btn--light" href="{{ route('admin.account-verification.index') }}">Reset</a>
    </form>
    <section class="avi-table-shell" aria-label="Account applications">
        @if($applications->isEmpty())<div class="avi-empty">No applications match these filters.</div>@else
        <div class="avi-table-wrap" role="region" aria-label="Applications; details are shown as cards on small screens" tabindex="0"><table class="avi-table"><thead><tr><th>Applicant</th><th>Role</th><th>Campus / office</th><th>Reviewer identity check</th><th>Status</th><th>Submitted</th><th><span class="sr-only">Review</span></th></tr></thead><tbody>
            @foreach($applications as $application)
                <tr><td data-label="Applicant"><div class="avi-person"><span class="avi-avatar" aria-hidden="true">{{ mb_substr($application->name,0,1) }}</span><div><strong>{{ $application->name }}</strong><small>{{ $application->institutional_email }}</small><small>{{ $application->admin_created_account ? 'Admin-created account' : 'Self-registration' }}</small></div></div></td><td data-label="Role">{{ ucfirst($application->requested_role) }}</td><td data-label="Campus / office">{{ $application->campus ?: '—' }}</td><td data-label="Reviewer identity check">{{ $application->institutional_verified_at && $application->approval_reviewer_id ? 'Reviewer confirmed' : ($application->institutional_verified_at ? 'Legacy timestamp' : 'Not confirmed') }}</td><td data-label="Status"><span class="avi-pill avi-pill--{{ $application->approval_status }}">{{ str_replace('_',' ',$application->approval_status) }}</span></td><td data-label="Submitted">{{ optional($application->approval_submitted_at)->format('M j, Y') ?: '—' }}</td><td data-label="Review"><a class="avi-btn avi-btn--light" href="{{ route('admin.account-verification.show',$application) }}">Review</a></td></tr>
            @endforeach
        </tbody></table></div>
        <div class="avi-pagination">{{ $applications->links() }}</div>
        @endif
    </section>
    <p class="avi-note">Identification images and private contact details are available only inside an authorized administrator review. Review actions are recorded in the application audit history.</p>
</main>
@endsection
