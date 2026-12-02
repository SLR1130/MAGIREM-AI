@extends('layouts.app')

@section('title', 'Student Profile - Anonymous')

@section('content')
<div class="profile-content">

    {{-- Back --}}
    <a href="{{ route('counselor.students') }}" class="back-link">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        Back to Students
    </a>

    {{-- Header Card --}}
    <div class="profile-header-card">
        <div class="profile-header-cover" aria-hidden="true"></div>
        <div class="profile-header-inner">
            <div class="profile-header-left">
                <div class="profile-big-avatar" aria-hidden="true">S</div>
                <div class="profile-header-copy">
                    <h1 class="profile-name">Student #{{ $student->student_id ?? 'Unknown' }}</h1>
                    <p class="profile-meta">Anonymous &bull; Privacy protected</p>
                </div>
            </div>
            <div class="profile-header-actions">
                <a href="{{ route('counselor.chat', $student->id) }}" class="action-btn-primary">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                    Message Student
                </a>
                <a href="{{ route('counselor.appointments') }}" class="action-btn-secondary">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    View Appointments
                </a>
            </div>
        </div>
    </div>

    {{-- Emotion Summary + 7-Day Activity --}}
    <div class="profile-stats-row">
        {{-- Emotion Breakdown --}}
        <div class="profile-emotion-card">
            <div class="risk-card-title">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                Authorized emotional information
            </div>
            <p class="profile-emotion-note">Native GoEmotions estimates are time-bound, informational, and never a permanent student status or diagnosis.</p>
            @php
                $emotionColors = [
                    'happy'=>'#10b981','joy'=>'#10b981','excited'=>'#10b981',
                    'neutral'=>'#3b82f6','calm'=>'#3b82f6',
                    'sad'=>'#8b5cf6','sadness'=>'#8b5cf6','depressed'=>'#ec4899',
                    'anxious'=>'#f59e0b','anxiety'=>'#f59e0b',
                    'angry'=>'#ef4444','anger'=>'#ef4444',
                ];
                $totalEntries = $emotionSummary->sum('cnt');
            @endphp
            @forelse($emotionSummary as $item)
            @php
                $pct = $totalEntries > 0 ? round(($item->cnt / $totalEntries) * 100) : 0;
                $eColor = $emotionColors[strtolower($item->detected_emotion)] ?? '#6b7280';
            @endphp
            <div class="emotion-row">
                <span class="emotion-name">{{ ucfirst($item->detected_emotion) }}</span>
                <div class="emotion-bar-track">
                    <div class="emotion-bar-fill" style="width: {{ $pct }}%; background: {{ $eColor }}"></div>
                </div>
                <span class="emotion-count">{{ $item->cnt }}</span>
            </div>
            @empty
            <p class="profile-empty">No entries yet.</p>
            @endforelse
            <p class="emotion-total">Total: {{ $totalEntries }} entries</p>
        </div>

        {{-- Daily Breakdown (last 7 days) --}}
        <div class="profile-daily-card">
            <div class="risk-card-title">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                7-Day Activity
            </div>
            @php
                $profileTimezone = config('appointments.timezone', 'Asia/Manila');
                $today = now($profileTimezone)->startOfDay();
                $dailyCounts = $entries->filter(fn ($entry) => $entry->created_at && $entry->created_at->copy()->timezone($profileTimezone)->between($today->copy()->subDays(6), $today->copy()->endOfDay()))
                    ->groupBy(fn ($entry) => $entry->created_at->copy()->timezone($profileTimezone)->format('Y-m-d'));
                $dailyMax = max(1, $dailyCounts->map(fn ($items) => $items->count())->max() ?? 0);
            @endphp
            @if($dailyCounts->isEmpty())
                <p class="profile-empty">No journal activity in the last 7 days.</p>
            @else
                @foreach($dailyCounts as $day => $dayEntries)
                @php $dayPct = round(($dayEntries->count() / $dailyMax) * 100); @endphp
                <div class="daily-row">
                    <span class="daily-date">{{ \Carbon\Carbon::parse($day)->format('M j') }}</span>
                    <div class="daily-bar-track">
                        <div class="daily-bar-fill" style="width: {{ $dayPct }}%; background: #185b43"></div>
                    </div>
                    <span class="daily-count">{{ $dayEntries->count() }}</span>
                </div>
                @endforeach
                <p class="emotion-total">Journal entries per day</p>
            @endif
        </div>
    </div>

    {{-- Journal Entries --}}
    <div class="profile-entries-card">
        <div class="entries-header">
            <h2 class="entries-title">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                Journal Entries
            </h2>
            <span class="entries-count">{{ $entries->count() }} total</span>
        </div>

        @forelse($entries as $entry)
        @php
            $entryColor = $emotionColors[strtolower($entry->detected_emotion ?? 'neutral')] ?? '#6b7280';
            $isCrisis   = in_array($entry->crisis_level, ['critical','severe','moderate']);
        @endphp
        <div class="entry-item {{ $isCrisis ? 'entry-crisis' : '' }}" style="border-inline-start: 3px solid {{ $entryColor }}">
            <div class="entry-item-header">
                <span class="entry-emotion-badge" style="background: {{ $entryColor }}1a; color: {{ $entryColor }}; border: 1px solid {{ $entryColor }}33">
                    {{ ucfirst($entry->detected_emotion ?? 'neutral') }}
                </span>
                @if($isCrisis)
                <span class="entry-crisis-badge">{{ strtoupper($entry->crisis_level) }}</span>
                @endif
                <span class="entry-date">{{ $entry->created_at->format('M d, Y h:i A') }}</span>
            </div>
            <p class="entry-text-content">{{ $entry->entry_text }}</p>
            @if($entry->ai_response)
            <div class="entry-ai-response">
                <span class="entry-ai-label">AI Response:</span>
                {{ Str::limit($entry->ai_response, 200) }}
            </div>
            @endif
        </div>
        @empty
        <div class="profile-empty profile-empty-entries">
            <svg style="width:2.5rem;height:2.5rem;margin:0 auto 0.75rem;display:block;opacity:.55" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
            <p>No journal entries yet</p>
        </div>
        @endforelse
    </div>

</div>

<style>
.profile-content {
    --cp-900: #0d3728;
    --cp-800: #103f32;
    --cp-700: #185b43;
    --cp-500: #2d9e78;
    --cp-200: #b6dfc9;
    --cp-100: #dff2e9;
    --cp-50:  #f0faf4;
    --cp-muted: #4a6558;
    --cp-line: #d0e3d7;
    --cp-white: #ffffff;
    --cp-shadow-sm: 0 1px 3px rgba(13,55,40,.07), 0 1px 2px rgba(13,55,40,.05);
    --cp-shadow-md: 0 4px 16px rgba(13,55,40,.08), 0 2px 6px rgba(13,55,40,.05);
    --cp-transition: 150ms cubic-bezier(.4,0,.2,1);

    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 1280px;
    margin: 0 auto;
    padding: clamp(16px, 2.5vw, 32px);
    color: var(--cp-800);
    font-family: inherit;
}
.profile-content *, .profile-content *::before, .profile-content *::after {
    box-sizing: border-box;
}
.profile-content :is(a, button):focus-visible {
    outline: 2px solid var(--cp-500);
    outline-offset: 3px;
}

/* Back link */
.profile-content .back-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 40px;
    padding: 6px 12px;
    margin: 0 0 16px;
    border: 1.5px solid var(--cp-line);
    border-radius: 8px;
    background: var(--cp-white);
    color: var(--cp-700);
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: background var(--cp-transition), border-color var(--cp-transition), box-shadow var(--cp-transition);
}
.profile-content .back-link svg { width: 16px; height: 16px; flex-shrink: 0; }
@media (hover: hover) {
    .profile-content .back-link:hover {
        background: var(--cp-50);
        border-color: var(--cp-500);
        box-shadow: var(--cp-shadow-sm);
    }
}

/* Cards */
.profile-content .profile-header-card,
.profile-content .profile-emotion-card,
.profile-content .profile-daily-card,
.profile-content .profile-entries-card {
    min-width: 0;
    background: var(--cp-white);
    border: 1px solid var(--cp-line);
    box-shadow: var(--cp-shadow-md);
}

/* Header Card */
.profile-content .profile-header-card {
    overflow: hidden;
    border-radius: 20px;
    margin-bottom: 18px;
}
.profile-content .profile-header-cover {
    height: 52px;
    background:
        radial-gradient(circle at 12% 20%, rgba(43,151,114,.18), transparent 48%),
        radial-gradient(circle at 88% 30%, rgba(24,91,67,.16), transparent 52%),
        linear-gradient(120deg, #e7f5ee 0%, #f4faf6 55%, #eaf5ef 100%);
    border-bottom: 1px solid var(--cp-line);
}
.profile-content .profile-header-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    padding: 0 clamp(18px, 2.5vw, 26px) clamp(18px, 2.5vw, 22px);
}
.profile-content .profile-header-left {
    display: flex;
    align-items: flex-end;
    gap: 16px;
    min-width: 0;
    margin-top: -26px;
}
.profile-content .profile-header-copy { min-width: 0; padding-top: 32px; }
.profile-content .profile-big-avatar {
    display: grid;
    place-items: center;
    width: 72px;
    height: 72px;
    border-radius: 18px;
    background: linear-gradient(135deg, var(--cp-700), var(--cp-500));
    border: 4px solid var(--cp-white);
    box-shadow: var(--cp-shadow-md);
    color: var(--cp-white);
    font-size: 24px;
    font-weight: 800;
    flex-shrink: 0;
}
.profile-content .profile-name {
    margin: 0;
    font-size: clamp(20px, 2.2vw, 26px);
    font-weight: 800;
    line-height: 1.2;
    letter-spacing: -.025em;
    color: var(--cp-900);
    overflow-wrap: anywhere;
}
.profile-content .profile-meta {
    margin: 6px 0 0;
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 999px;
    background: var(--cp-50);
    border: 1px solid var(--cp-line);
    color: var(--cp-muted);
    font-size: 12px;
    font-weight: 600;
    line-height: 1.4;
}
.profile-content .profile-header-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.profile-content .action-btn-primary,
.profile-content .action-btn-secondary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    padding: 10px 18px;
    border-radius: 10px;
    border: 1.5px solid;
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 600;
    line-height: 1.3;
    transition: background var(--cp-transition), border-color var(--cp-transition), box-shadow var(--cp-transition), transform var(--cp-transition);
}
.profile-content .action-btn-primary {
    background: var(--cp-700);
    border-color: var(--cp-700);
    color: #fff;
    box-shadow: var(--cp-shadow-sm);
}
.profile-content .action-btn-secondary {
    background: var(--cp-white);
    border-color: var(--cp-200);
    color: var(--cp-800);
}
@media (hover: hover) {
    .profile-content .action-btn-primary:hover {
        background: var(--cp-800);
        border-color: var(--cp-800);
        box-shadow: var(--cp-shadow-md);
        transform: translateY(-1px);
    }
    .profile-content .action-btn-secondary:hover {
        background: var(--cp-50);
        border-color: var(--cp-500);
        box-shadow: var(--cp-shadow-sm);
        transform: translateY(-1px);
    }
}
.profile-content .action-btn-primary svg,
.profile-content .action-btn-secondary svg {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

/* Stats Row */
.profile-content .profile-stats-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 18px;
}
.profile-content .profile-emotion-card,
.profile-content .profile-daily-card {
    padding: 22px;
    border-radius: 18px;
}
.profile-content .risk-card-title {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px;
    color: var(--cp-900);
    font-size: 15px;
    font-weight: 800;
    letter-spacing: -.015em;
}
.profile-content .risk-card-title svg {
    width: 18px;
    height: 18px;
    color: var(--cp-700);
    flex-shrink: 0;
}

/* Emotion & Daily rows */
.profile-content .emotion-row,
.profile-content .daily-row {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    margin-bottom: 11px;
}
.profile-content .emotion-name,
.profile-content .daily-date {
    color: var(--cp-muted);
    font-size: 13px;
    font-weight: 600;
    flex-shrink: 0;
}
.profile-content .emotion-name { width: 88px; overflow-wrap: anywhere; }
.profile-content .daily-date { width: 54px; font-variant-numeric: tabular-nums; }
.profile-content .emotion-bar-track,
.profile-content .daily-bar-track {
    flex: 1;
    min-width: 24px;
    height: 8px;
    background: var(--cp-50);
    border: 1px solid var(--cp-line);
    border-radius: 999px;
    overflow: hidden;
}
.profile-content .emotion-bar-fill,
.profile-content .daily-bar-fill {
    height: 100%;
    border-radius: 999px;
    transition: width 0.5s ease;
}
.profile-content .emotion-count,
.profile-content .daily-count {
    width: 32px;
    text-align: end;
    flex-shrink: 0;
    color: var(--cp-900);
    font-size: 13px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
.profile-content .emotion-total {
    margin: 14px 0 0;
    text-align: end;
    color: var(--cp-muted);
    font-size: 12px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

/* Entries Card */
.profile-content .profile-entries-card {
    padding: 22px;
    border-radius: 18px;
}
.profile-content .entries-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--cp-line);
}
.profile-content .entries-title {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--cp-900);
    font-size: 17px;
    font-weight: 800;
    letter-spacing: -.015em;
}
.profile-content .entries-title svg {
    width: 20px;
    height: 20px;
    color: var(--cp-700);
    flex-shrink: 0;
}
.profile-content .entries-count {
    flex-shrink: 0;
    padding: 4px 12px;
    border-radius: 999px;
    background: var(--cp-50);
    border: 1px solid var(--cp-line);
    color: var(--cp-700);
    font-size: 12px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
.profile-content .entry-item {
    min-width: 0;
    padding: 14px 16px;
    margin-bottom: 10px;
    border: 1px solid var(--cp-line);
    border-radius: 12px;
    background: #fafcfa;
    transition: background var(--cp-transition);
}
@media (hover: hover) {
    .profile-content .entry-item:hover { background: var(--cp-50); }
}
.profile-content .entry-crisis {
    background: #fff8f7;
    border-color: #f0c5c2;
}
.profile-content .entry-item-header {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 8px;
}
.profile-content .entry-emotion-badge {
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .03em;
}
.profile-content .entry-crisis-badge {
    padding: 2px 8px;
    border-radius: 6px;
    background: #ffe8e6;
    color: #9b2626;
    border: 1px solid #f0c5c2;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}
.profile-content .entry-date {
    margin-inline-start: auto;
    color: var(--cp-muted);
    font-size: 12px;
    font-variant-numeric: tabular-nums;
}
.profile-content .entry-text-content {
    margin: 0 0 8px;
    color: var(--cp-900);
    font-size: 14px;
    line-height: 1.6;
    overflow-wrap: anywhere;
    white-space: pre-wrap;
    text-wrap: pretty;
}
.profile-content .entry-ai-response {
    padding: 10px 12px;
    border-radius: 8px;
    background: var(--cp-50);
    border-inline-start: 3px solid var(--cp-500);
    color: var(--cp-800);
    font-size: 13px;
    line-height: 1.55;
    overflow-wrap: anywhere;
}
.profile-content .entry-ai-label {
    font-weight: 700;
    color: var(--cp-700);
    margin-inline-end: 4px;
}
.profile-content .profile-empty {
    padding: 18px 8px;
    text-align: center;
    color: var(--cp-muted);
    font-size: 13.5px;
    line-height: 1.5;
}
.profile-content .profile-empty-entries { padding: 36px 12px; }

/* Responsive */
@media (max-width: 760px) {
    .profile-content .profile-stats-row { grid-template-columns: minmax(0, 1fr); }
    .profile-content .profile-header-inner { flex-direction: column; align-items: stretch; }
    .profile-content .profile-header-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 420px) {
    .profile-content .profile-header-actions { grid-template-columns: minmax(0, 1fr); }
    .profile-content .entry-date { flex-basis: 100%; margin-inline-start: 0; }
    .profile-content .emotion-name { width: 72px; }
}
@media (prefers-reduced-motion: reduce) {
    .profile-content *, .profile-content *::before, .profile-content *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>
@endsection
