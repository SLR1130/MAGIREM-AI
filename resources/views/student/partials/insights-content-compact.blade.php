<div class="insights-clean-shell-v3 mi-compact" data-insights-page>
    <header class="mi-pagebar-v3">
        <div class="mi-pagebar-copy-v3"><span class="mi-pagebar-eyebrow-v3">Your space</span><h1>MAGI Insights</h1><p>Reflect on your experiences, at your own pace.</p></div>
    </header>

    <nav class="mi-tabs" role="tablist" aria-label="Insights sections">
        <button id="overview-tab" type="button" role="tab" class="mi-tab active" data-mi-section="overview" aria-label="Overview" title="Overview" aria-selected="true" aria-controls="section-overview" tabindex="0"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 11.5 12 4l8 7.5V20a1 1 0 0 1-1 1h-5v-6h-4v6H5a1 1 0 0 1-1-1z"/></svg><span class="mi-tab-label">Overview</span></button>
        <button id="trends-tab" type="button" role="tab" class="mi-tab" data-mi-section="statistics" aria-label="Trends" title="Trends" aria-selected="false" aria-controls="section-statistics" tabindex="-1"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V5m0 14h16M8 16v-4m4 4V8m4 8v-6"/></svg><span class="mi-tab-label">Trends</span></button>
        <button id="conversations-tab" type="button" role="tab" class="mi-tab" data-mi-section="conversations" aria-label="Conversations" title="Conversations" aria-selected="false" aria-controls="section-conversations" tabindex="-1"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.4-4 8-9 8a10 10 0 01-4.25-.95L3 20l1.4-3.72A7.3 7.3 0 013 12c0-4.4 4-8 9-8s9 3.6 9 8z"/></svg><span class="mi-tab-label">Chats</span></button>
        <button id="recommendations-tab" type="button" role="tab" class="mi-tab" data-mi-section="recommendations" aria-label="AI Insights" title="AI Insights" aria-selected="false" aria-controls="section-recommendations" tabindex="-1"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v18m9-9H3m15.36-6.36L5.64 18.36m0-12.72 12.72 12.72"/></svg><span class="mi-tab-label">Suggestions</span></button>
    </nav>

    <section id="section-overview" class="insight-section active" role="tabpanel" aria-labelledby="overview-tab">
        <div class="mi-overview-greeting">
            <div><p>{{ now()->format('l, F j') }}</p><h2>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }}.</h2></div>
        </div>
        <article class="mi-magi-welcome">
            @if(file_exists(public_path('assets/magi/magi-avatar-static.png')))
                <img src="{{ asset('assets/magi/magi-avatar-static.png') }}" alt="" class="mi-magi-welcome-avatar">
            @elseif(file_exists(public_path('assets/branding/magi-avatar-static.png')))
                <img src="{{ asset('assets/branding/magi-avatar-static.png') }}" alt="" class="mi-magi-welcome-avatar">
            @endif
            <div><span class="mi-card-kicker">Talk to MAGI</span><h2>How are you feeling today?</h2><p>Take a quiet moment to reflect or continue a conversation.</p></div>
            <a class="mi-action" href="{{ route('student.ai-chat') }}">Start a chat <span aria-hidden="true">→</span></a>
        </article>
        <div class="mi-overview-grid">
            <article class="mi-overview-card">
                <div class="mi-card-head"><div><span class="mi-card-kicker">Today's reflection</span><h3>{{ $todayMessages ? 'A moment to notice' : 'No reflections recorded today' }}</h3></div></div>
                @if($todayMessages > 0)
                    <p>{{ $todayMessages }} {{ $todayMessages === 1 ? 'reflection or conversation entry' : 'reflection or conversation entries' }} recorded today.</p>
                    @php($todayRecordedLabels = collect($todayEmotionCounts)->filter(fn ($count, $label) => $count > 0 && trim((string) $label) !== '')->take(5))
                    @if($todayRecordedLabels->isNotEmpty())
                        <div class="mi-reflection-labels">
                            @foreach($todayRecordedLabels as $emotion => $count)
                                @php($mappedTodayEmotion = app(\App\Services\EmotionTaxonomy::class)->map((string) $emotion))
                                <span>{{ $mappedTodayEmotion['label'] ?? ucfirst(str_replace('_', ' ', $emotion)) }}</span>
                            @endforeach
                        </div>
                        <p class="mi-note">These are recorded observations, not a diagnosis or a measure of well-being.</p>
                    @endif
                @else
                    <p>You do not need to reflect every day.</p>
                    <a class="mi-modern-link" href="{{ route('student.ai-chat') }}">Begin when ready →</a>
                @endif
            </article>
            <article class="mi-overview-card">
                <div class="mi-card-head"><div><span class="mi-card-kicker">Support</span><h3>Appointments</h3></div></div>
                @if($upcomingAppointment)
                    <div class="mi-appointment"><small>Confirmed</small><strong>{{ optional($upcomingAppointment->counselor)->name ?? 'Your counselor' }}</strong><p>{{ optional($upcomingAppointment->appointment_date)->format('l, F j \a\t g:i A') }}</p></div>
                @else
                    <div class="mi-appointment"><strong>No upcoming appointment</strong></div>
                @endif
                <div class="mi-appointment-actions"><a href="{{ route('student.appointments') }}">View appointments →</a><a href="{{ route('student.counselor-directory') }}">Find a counselor →</a></div>
            </article>
            <article class="mi-overview-card">
                <div class="mi-card-head"><div><span class="mi-card-kicker">Your activity</span><h3>Recent entries</h3></div><a class="mi-modern-link" href="{{ route('student.entries') }}">All entries →</a></div>
                @if($recentEntries->isNotEmpty())
                    <div class="mi-overview-list">@foreach($recentEntries->take(3) as $entry)<div class="mi-overview-list-item"><strong>{{ \Illuminate\Support\Str::limit($entry->entry_text, 90) }}</strong><span>{{ $entry->created_at->diffForHumans() }}</span></div>@endforeach</div>
                @else
                    <div class="mi-empty"><strong>No recent entries</strong><a href="{{ route('student.ai-chat') }}">Talk to MAGI →</a></div>
                @endif
            </article>
            <article class="mi-overview-card"><div class="mi-card-head"><div><span class="mi-card-kicker">Explore</span><h3>Quick links</h3></div></div><div class="mi-overview-actions"><a href="{{ route('student.journal') }}">Notes</a><a href="{{ route('student.coping-toolkit') }}">Coping toolkit</a><a href="{{ route('student.resources') }}">Resources</a><a href="{{ route('student.emergency-resources') }}">Emergency support</a></div></article>
        </div>
    </section>

    <section id="section-statistics" class="insight-section" role="tabpanel" aria-labelledby="trends-tab" hidden>
        <div class="mi-section-head"><div><h2>Trends</h2><p>Understand your own recorded activity and emotion labels.</p></div></div>
        <form class="mi-periods" method="get" action="{{ route('student.insights') }}#statistics" aria-label="Reporting period">
            <button type="submit" name="period" value="7d" aria-pressed="{{ $insightsPeriod === '7d' ? 'true' : 'false' }}">7 days</button>
            <button type="submit" name="period" value="12w" aria-pressed="{{ $insightsPeriod === '12w' ? 'true' : 'false' }}">12 weeks</button>
            <button type="submit" name="period" value="12m" aria-pressed="{{ $insightsPeriod === '12m' ? 'true' : 'false' }}">12 months</button>
        </form>
        <div class="mi-metrics" aria-label="Recorded activity summary">
            <article class="mi-metric"><span class="mi-metric-label">Entries</span><strong class="mi-metric-value">{{ $totalEntries }}</strong><span class="mi-metric-note">Messages and reflections</span></article>
            <article class="mi-metric"><span class="mi-metric-label">Active days</span><strong class="mi-metric-value">{{ $activeDaysLastSeven }}</strong><span class="mi-metric-note">Last 7 days</span></article>
            <article class="mi-metric"><span class="mi-metric-label">Conversations</span><strong class="mi-metric-value">{{ $totalConversations }}</strong><span class="mi-metric-note">Visible conversation sessions</span></article>
            <article class="mi-metric"><span class="mi-metric-label">Most recorded label</span><strong class="mi-metric-value mi-label-value">{{ $nativeDistribution->first()['display_name'] ?? 'Not enough data' }}</strong><span class="mi-metric-note">Native eligible labels only</span></article>
        </div>
        <article class="mi-card mi-chart-card">
            <div class="mi-card-head"><div><span class="mi-card-kicker">Emotional trends</span><h3>Native emotion-label occurrences</h3></div></div>
            <p class="mi-note">Counts show recorded native GoEmotions occurrences. They do not represent intensity or a diagnosis.</p>
            @if($nativeDistribution->isNotEmpty())
                <div class="mi-native-selector" data-native-selector>
                    <label for="mi-native-search">Choose up to five labels</label>
                    <input id="mi-native-search" type="search" placeholder="Search 28 native labels">
                    <div class="mi-native-options" role="group" aria-label="Native emotion labels">
                        @foreach($nativeLabels as $label)
                            @php($defaultNativeLabel = $nativeDistribution->take(3)->contains('label', $label))
                            <label data-native-option><input type="checkbox" value="{{ $label }}" data-native-label @checked($defaultNativeLabel)><span>{{ ucfirst(str_replace('_', ' ', $label)) }}</span></label>
                        @endforeach
                    </div>
                </div>
                <canvas id="mi-native-trend-chart" class="mi-native-trend-chart" role="img" aria-label="Native emotion trends over the selected period"></canvas>
                <div id="mi-native-chart-legend" class="mi-native-chart-legend" aria-label="Selected native emotion legend"></div>
                <p id="mi-native-chart-status" class="mi-note" aria-live="polite"></p>
            @else
                <div class="mi-empty"><strong>No eligible native labels for this period</strong><span>Historical canonical or uncertain records are kept separately.</span></div>
            @endif
            @if($nativeDistribution->isNotEmpty())
                <div class="mi-native-chart" role="img" aria-label="Native emotion-label occurrences for the selected period">
                    @foreach($nativeDistribution->take(8) as $item)
                        @php($nativeMax = max(1, (int) $nativeDistribution->max('count')))
                        <div class="mi-native-row"><span>{{ $item['display_name'] }}</span><div><i style="width:{{ round(100 * $item['count'] / $nativeMax, 1) }}%"></i></div><strong>{{ $item['count'] }}</strong></div>
                    @endforeach
                </div>
                <details class="mi-cue-details"><summary>View all 28 native emotions</summary><div class="mi-native-all">@foreach($nativeLabels as $label)<div><span>{{ ucfirst(str_replace('_', ' ', $label)) }}</span><strong>{{ (int) ($nativeDistribution->firstWhere('label', $label)['count'] ?? 0) }}</strong></div>@endforeach</div></details>
            @else
                <div class="mi-empty"><strong>No eligible native labels for this period</strong><span>Historical canonical or uncertain records are kept separately.</span></div>
            @endif
        </article>
        <article class="mi-card mi-chart-card">
            <div class="mi-card-head"><div><span class="mi-card-kicker">Personal activity</span><h3>Recorded entries</h3></div></div>
            @if($personalActivity->isNotEmpty())
                @php($activityMax = max(1, (int) $personalActivity->max('count')))
                <div class="mi-activity-chart" role="img" aria-label="Recorded entries by reporting period">
                    @foreach($personalActivity as $bucket)
                        <div class="mi-activity-bar"><strong>{{ $bucket['count'] }}</strong><i style="height:{{ $bucket['count'] > 0 ? round(100 * $bucket['count'] / $activityMax, 1) : 0 }}%"></i><span>{{ $bucket['label'] }}</span></div>
                    @endforeach
                </div>
            @else
                <div class="mi-empty"><strong>Personal activity unavailable</strong></div>
            @endif
        </article>
        <button type="button" class="mi-action mi-action--secondary" data-open-insights-info>About your insights</button>
    </section>

    <section id="section-conversations" class="insight-section" role="tabpanel" aria-labelledby="conversations-tab" hidden>
        <div class="mi-section-head"><div><h2>Your Chats</h2><p>Private conversations with MAGI.</p></div><a class="mi-action mi-action--secondary" href="{{ route('student.ai-chat') }}">New Chat</a></div>
        <div class="mi-modern-card">
            @if($insightSessions->isNotEmpty())
                <div class="mi-history-toolbar"><label class="sr-only" for="mi-history-search">Search conversations</label><div class="mi-history-search-wrap"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m21 21-4.35-4.35M10.8 18a7.2 7.2 0 1 1 0-14.4 7.2 7.2 0 0 1 0 14.4Z"/></svg><input id="mi-history-search" class="mi-history-search" type="search" placeholder="Search conversations"></div><label class="sr-only" for="mi-history-sort">Sort conversations</label><select id="mi-history-sort" class="mi-sort" aria-label="Sort conversations"><option value="recent">Most recent</option><option value="oldest">Oldest</option></select></div>
            @endif
            <div class="mi-history" id="mi-history-list">
                @forelse($insightSessions as $session)
                    @php($firstMessage = $session->entries->first())
                    <article class="mi-history-card" data-history-card data-history-time="{{ optional($session->last_message_at ?? $session->created_at)->timestamp ?? 0 }}"><div class="mi-history-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.4-4 8-9 8a10 10 0 0 1-4.25-.95L3 20l1.4-3.72A7.3 7.3 0 0 1 3 12c0-4.4 4-8 9-8s9 3.6 9 8Z"/></svg></div><div class="mi-history-card-copy"><h3>{{ $session->title ?: 'Conversation' }}</h3><time datetime="{{ optional($session->last_message_at ?? $session->created_at)->toIso8601String() }}">{{ optional($session->last_message_at ?? $session->created_at)->format('M j, Y · g:i A') }}</time></div><a class="mi-modern-link" href="{{ route('student.ai-chat', ['session' => $session->id]) }}" aria-label="Open {{ $session->title ?: 'conversation' }}"><span aria-hidden="true">→</span></a></article>
                @empty
                    <div class="mi-history-empty"><strong>No conversations yet</strong><p>Your MAGI chats will appear here.</p><a class="mi-action" href="{{ route('student.ai-chat') }}">Talk to MAGI →</a></div>
                @endforelse
            </div>
            @if($insightSessions->isNotEmpty())<p id="mi-history-no-match" class="mi-history-empty" hidden>No conversations match your search.</p>@endif
        </div>
    </section>

    <section id="section-recommendations" class="insight-section" role="tabpanel" aria-labelledby="recommendations-tab" hidden>
        <div class="mi-section-head"><div><h2>Suggestions</h2><p>Explore supportive resources at your own pace.</p></div></div>
        <article class="mi-recommendation-card mi-personal-suggestions">
            <span class="mi-card-kicker">Personalized suggestions</span>
            @include('student.partials.recommendation-availability', ['recommendationState' => $insightRecommendationState])
        </article>
        <div class="mi-resource-grid">
            <a class="mi-resource-card" href="{{ route('student.coping-toolkit') }}"><span class="mi-card-kicker">Guided activities</span><strong>Coping Toolkit</strong><p>Breathing, grounding, relaxation, reframing, and journaling.</p><span class="mi-resource-action">Open toolkit →</span></a>
            <a class="mi-resource-card" href="{{ route('student.resources') }}?section=videos"><span class="mi-card-kicker">Video resources</span><strong>Educational videos</strong><p>Review guided wellness videos and credible educational sources.</p><span class="mi-resource-action">Browse videos →</span></a>
            <a class="mi-resource-card" href="{{ route('student.resources') }}?section=articles"><span class="mi-card-kicker">Articles</span><strong>Wellness reading</strong><p>Explore practical educational resources and support information.</p><span class="mi-resource-action">Read resources →</span></a>
            <a class="mi-resource-card" href="{{ route('student.emergency-resources') }}"><span class="mi-card-kicker">Support</span><strong>Guidance and emergency support</strong><p>Find counseling and immediate support resources when needed.</p><span class="mi-resource-action">View support →</span></a>
        </div>
    </section>
    <dialog class="mi-insights-dialog" id="mi-insights-info" aria-labelledby="mi-insights-info-title">
        <form method="dialog">
            <div class="mi-insights-dialog-head"><h2 id="mi-insights-info-title">About your insights</h2><button type="submit" value="close" aria-label="Close">×</button></div>
            <div class="mi-insights-dialog-body">
                <p><strong>Native GoEmotions</strong> describes 27 emotion categories plus Neutral. Counts are occurrences, not emotional intensity or a diagnosis.</p>
                @if(isset($hybridSignalSummary) && $hybridSignalSummary->isNotEmpty())
                    <p><strong>GoEmotions cues</strong> — {{ $hybridClassifiedCount }} {{ $hybridClassifiedCount === 1 ? 'entry checked' : 'entries checked' }}.</p>
                    @foreach($hybridSignalSummary->take(8) as $cue)
                        <p>{{ $cue['display_name'] }}: {{ $cue['count'] }} possible cue occurrences. English-trained {{ $cue['english_count'] }} · Experimental {{ $cue['experimental_count'] }} · Historical unknown {{ $cue['unknown_count'] }}.</p>
                    @endforeach
                    <p>Filipino and Taglish results are experimental, not diagnoses.</p>
                @endif
                @if(isset($evidenceSourceCounts) && $evidenceSourceCounts->isNotEmpty())
                    <p><strong>Evidence sources</strong>: AI-estimated {{ (int) ($evidenceSourceCounts['ai_estimated'] ?? 0) }} · Confirmed by you {{ (int) ($evidenceSourceCounts['student_confirmed'] ?? 0) }} · Reported by you {{ (int) ($evidenceSourceCounts['student_reported'] ?? 0) }} · Uncertain estimates {{ (int) ($evidenceSourceCounts['uncertain'] ?? 0) }} · Marked unclear by you {{ (int) ($evidenceSourceCounts['student_uncertain'] ?? 0) }}.</p>
                @endif
                <p><strong>Uncertain</strong> is an estimation status, not a native emotion. <strong>Neutral</strong> does not mean emotional stability or absence of distress.</p>
                <p>Historical canonical and hybrid outputs remain separate from native labels. Filipino and Taglish model outputs are experimental.</p>
                <p>Personal activity shows eligible recorded entries. It does not measure improvement or emotional health.</p>
            </div>
        </form>
    </dialog>
</div>
