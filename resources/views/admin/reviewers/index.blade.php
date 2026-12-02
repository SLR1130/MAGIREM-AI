@extends('layouts.app')

@section('title', 'Account reviewers · MAGIREM AI')

@section('content')
@include('admin.partials.workspace-polish')
<style>
.reviewers{--ink:#103f32;--muted:#61796e;--line:#dce9e2;max-width:1000px;margin:0 auto;padding:24px;color:var(--ink)}
.reviewers *{box-sizing:border-box}.reviewers a{color:inherit}.reviewers-head{display:flex;align-items:end;justify-content:space-between;gap:16px;margin-bottom:20px}.reviewers h1{margin:6px 0;font-size:clamp(26px,3vw,36px);letter-spacing:-.035em}.reviewers h2{font-size:17px;margin:0}.reviewers p{color:var(--muted);line-height:1.5;margin:6px 0 0}.reviewers-kicker{font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#26735b}.reviewers-panel{background:#fff;border:1px solid var(--line);border-radius:16px;overflow:hidden}.reviewers-intro{padding:18px 20px;border-bottom:1px solid var(--line)}.reviewers-list{list-style:none;padding:0;margin:0}.reviewers-row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:15px 20px;border-bottom:1px solid var(--line)}.reviewers-row:last-child{border:0}.reviewers-person{min-width:0}.reviewers-person strong,.reviewers-person small{display:block;overflow-wrap:anywhere}.reviewers-person small{color:var(--muted);margin-top:4px}.reviewers-badge{display:inline-flex;margin-top:6px;padding:4px 9px;border-radius:999px;background:#e6f1eb;color:#246c54;font-size:12px;font-weight:700}.reviewers-badge.inactive{background:#fff4dd;color:#78520c}.reviewers-btn{min-height:42px;border:1px solid #bdd5c8;border-radius:10px;background:white;color:var(--ink);font:inherit;font-weight:700;padding:8px 14px;cursor:pointer;white-space:nowrap}.reviewers-btn.primary{background:var(--ink);color:white;border-color:var(--ink)}.reviewers-btn:focus-visible,.reviewers a:focus-visible{outline:3px solid #d7ab32;outline-offset:3px}.reviewers-notice{margin-bottom:16px;padding:13px 16px;border:1px solid #c9dfd2;border-radius:10px;background:#edf8f0}.reviewers-error{border-color:#efc5bf;background:#fff2f0;color:#8b2d28}.reviewers-empty{padding:24px;color:var(--muted)}
@media(max-width:600px){.reviewers{padding:16px 12px 28px}.reviewers-head{align-items:flex-start;flex-direction:column}.reviewers-row{align-items:stretch;flex-direction:column}.reviewers-row form,.reviewers-row button{width:100%}}
</style>
<main class="reviewers">
    <header class="reviewers-head">
        <div><span class="reviewers-kicker">Identity &amp; access</span><h1>Account reviewers</h1><p>Choose which approved admins can review applications and receive application alerts.</p></div>
        <a href="{{ route('admin.users') }}">← Back to users</a>
    </header>
    @if(session('success')) <div class="reviewers-notice" role="status">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="reviewers-notice reviewers-error" role="alert">{{ $errors->first() }}</div> @endif
    <section class="reviewers-panel" aria-labelledby="reviewers-heading">
        <div class="reviewers-intro"><h2 id="reviewers-heading">Admin access</h2><p>Only the designated head admin can manage this list. Inactive or unapproved accounts cannot review applications.</p></div>
        <ul class="reviewers-list">
            @forelse($reviewers as $reviewer)
                <li class="reviewers-row">
                    <div class="reviewers-person"><strong>{{ $reviewer->name }}</strong><small>{{ $reviewer->email }}</small>
                        @if(!$reviewer->reviewer_eligible)<span class="reviewers-badge inactive">Inactive or not approved</span>
                        @elseif($reviewer->reviewer_configured)<span class="reviewers-badge">Reviewer · server configured</span>
                        @elseif($reviewer->reviewer_managed)<span class="reviewers-badge">Reviewer</span>
                        @else<span class="reviewers-badge inactive">No review access</span>@endif
                    </div>
                    @if($reviewer->reviewer_configured)
                        <small>Server-configured access</small>
                    @elseif($reviewer->reviewer_managed)
                        <form method="POST" action="{{ route('admin.reviewers.destroy', $reviewer->id) }}">@csrf @method('DELETE') <button class="reviewers-btn" type="submit" aria-label="Remove reviewer access for {{ $reviewer->name }}">Remove access</button></form>
                    @elseif($reviewer->reviewer_eligible)
                        <form method="POST" action="{{ route('admin.reviewers.store') }}">@csrf <input type="hidden" name="user_id" value="{{ $reviewer->id }}"><button class="reviewers-btn primary" type="submit" aria-label="Give reviewer access to {{ $reviewer->name }}">Add reviewer</button></form>
                    @endif
                </li>
            @empty <li class="reviewers-empty">No admin accounts found.</li> @endforelse
        </ul>
    </section>
</main>
@endsection
