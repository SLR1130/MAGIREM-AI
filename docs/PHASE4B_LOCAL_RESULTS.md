# Phase 4B: actual local reliability and performance results

Local-only verification on `codex/goemotions-hybrid-local`. The accepted model weights, taxonomy, research data, reviewer materials and operational thresholds were not changed. No production database, external student records or deployed site was accessed.

## Actual end-to-end workflow

Laravel ran at `127.0.0.1:8018` using an explicitly guarded, newly created `.codex/phase4b_qa/qa.sqlite`. Flask ran at `127.0.0.1:5018` using the existing secure wrapper, process-only randomized HMAC credentials, dedicated memory/consent/replay SQLite stores, and actual local six-class/ONNX assets. QA timing wrappers observed existing calls without replacing predictions. Mail was disabled and Gemini credentials were absent.

Six-turn English, Filipino and Taglish conversations covered academic pressure, a follow-up, achievement, homesickness/mixed wording, a topic change and a neutral exam statement. All returned HTTP 200 with explicitly identified **fallback**, not Gemini-generated advice. Real classifications and GoEmotions metadata persisted through Laravel. Flask reused `/analyze` outputs: there were zero extra six-class or GoEmotions calls inside `/chat` in each timed six-turn run. Ordered history counts increased from 0 through 5.

Additional real HTTP checks:

- Filipino preference followed by English `yes` retained the Filipino unavailable-provider notice.
- An idempotent retry returned the same response without adding an entry under the persistent QA cache. The initial array-cache trial was unsuitable across separate PHP requests and was excluded from the before/after benchmark comparison.
- Cross-user chat-session use was rejected with 403; another user's history returned 404.
- At the audited privacy snapshot, 42 entries had actual GoEmotions results, including one private student's entry. Admin Reports counted only the 41 consented entries; dashboard/reports returned 200 and small-group distributions were suppressed with the default threshold intact.
- The final persistence snapshot had 52 synthetic entries with GoEmotions `ok`. Cleanup then removed all synthetic users/entries and related QA records from the isolated stores, leaving schemas/evidence only. `cleanup.json` verifies zero remaining rows in those stores. Services were stopped. Test data can be recreated; no original user records were deleted.

## Defects fixed

1. **Completed identical replies disappeared.** `addAIMessage` returned early when any older bubble contained the same text, leaving the typing indicator visible. Content-text suppression was removed; request IDs remain the deduplication mechanism. Each separate completed turn now adds its own answer and clears loading. Browser history counts match before/after reload.
2. **Fallback language lost short-follow-up context.** The already resolved language is now passed into provider-failure fallback calls. Empty/malformed/generation-failure cases also use honest language-aware retry notices instead of inventing emotional reassurance from weak classifications. Safety-rejection handling remains independent.
3. **Short-session digest no-op saves.** `ConversationContextService` no longer calls save when there are no older entries and no digest fields to remove. Tests verify no saving event/update, and verify stale digests still clear while unrelated metadata survives. This is not claimed as a proven end-to-end speedup.
4. **Message controls lacked accessible names.** Added names to the existing input and icon-only Send control without changing branding/layout. Browser-side full-response/debug excerpt logging was removed.

Main modified files: `ml_service/hybrid_response_engine.py`, `app/Services/ConversationContextService.php`, `resources/views/student/chat.blade.php`. New regression tests: `ml_service/test_fallback_language_continuity.py`, `tests/Feature/ConversationContextWriteTest.php`, `tests/js/magi-completed-turn-rendering.test.cjs`. QA-only runners/evidence are under `.codex/phase4b_qa/`.

## Measured performance

Each timing run used the same six messages. Warm means exclude the first message, leaving **five warm samples**, on this workstation. Values are operational observations, not scientific predictive-performance results.

| Stage | Before | First post-change run (concurrent QA) | Quieter post-change repeat |
| --- | ---: | ---: | ---: |
| Six-class inference mean | 89.73 ms | 221.68 ms | 99.23 ms |
| GoEmotions inference mean | 14.45 ms | 193.91 ms | 14.68 ms |
| Full `/analyze` mean (hybrid recognition) | 115.02 ms | 443.50 ms | 126.30 ms |
| Full Flask `/chat` mean | 34.76 ms | 106.70 ms | 27.99 ms |
| Python bounded context mean | 0.018 ms | 0.035 ms | 0.020 ms |
| Missing-credential provider path mean | 0.010 ms | 0.017 ms | 0.012 ms |
| Laravel database time, all six requests mean | 34.88 ms | 118.08 ms | 37.54 ms |
| Complete HTTP API warm mean | 577.20 ms | 2,288.06 ms | 560.01 ms |
| Flask maximum observed RSS | 979.19 MB | 979.63 MB | 980.50 MB |
| PHP peak memory | 28 MB | 28 MB | 28 MB |

Latest process import/cold initialization: **74,786.04 ms**, initial RSS **772.00 MB**. First full HTTP request in the quieter post-change repeat: **2,844.19 ms**. One separate authorized PHP context retrieval measured **3.46 ms** including its session lookup. Process CPU time over Flask chat windows averaged **895.83 ms** in the quiet repeat; this is process-wide CPU across threads, not wall latency or per-student CPU attribution. Cold start and timing variation are substantial and require target-host/concurrency testing before release. No statistically meaningful speedup is established by these small runs. Model inference code was not changed; do not attribute model-time differences to the no-op save optimization.

The provider measurement is a local credentials-unavailable path, **not** actual Gemini network or generation latency. A live provider was unavailable; mocked responses are used only in separate provider unit tests. The old `_post_to_ollama` name currently routes to Gemini and does not authorize silent switching to Ollama. Timeout tests verify one bounded transport attempt with the existing 15-second timeout; existing quality-retry behavior was retained.

## Actual browser verification

Headless Edge authenticated through the actual login form, using the local application:

- Desktop **1366 x 900** and mobile **390 x 844**: message submission, real loading state, new answer per turn, cleared thinking state, no horizontal overflow, and scroll-to-latest (measured bottom gap 0).
- English, Filipino and Taglish text rendered in user/fallback messages.
- History reload retained the same ten message elements at the final recorded checkpoint.
- An induced network block showed a recoverable error and retained the pending message; removing the block allowed retry and a new answer with no stuck loading state. This was a simulated network failure, not a simulated provider answer.
- Shrinking the mobile viewport to **390 x 460** while focused kept the input bottom at **440 px** with no horizontal overflow. This is keyboard-viewport emulation, **not a physical mobile keyboard test**.
- Admin Dashboard and Reports rendered actual consented data. The Distribution tab showed GoEmotions reporting and privacy-suppression text. Student Insights was captured under the student account.

Screenshots: [desktop chat](../.codex/phase4b_qa/screenshots/desktop-chat.png), [mobile chat](../.codex/phase4b_qa/screenshots/mobile-taglish.png), [keyboard viewport](../.codex/phase4b_qa/screenshots/mobile-keyboard-viewport.png), [network error](../.codex/phase4b_qa/screenshots/mobile-network-error.png), [admin distribution](../.codex/phase4b_qa/screenshots/admin-distribution.png), [student insights](../.codex/phase4b_qa/screenshots/student-insights-mobile.png).

## Regression results

- Python provider/quality/fallback suites: **56 tests, OK**. Covers timeout, provider provenance, no silent Ollama calls, invalid/empty/blocked parsing, uncertainty, languages and actual sent prompt contents using synthetic mocked provider boundaries.
- Laravel privacy/safety/analytics/persistence/insights/context suites: **34 passed, 158 assertions**. Uses isolated test databases; deterministic safety floors, consent and ownership remain enforced.
- JavaScript completed-turn rendering: **2 passed**; identical replies both render/clear loading, accessible names exist and raw response logging is absent.
- PHP/Python syntax checks and `git diff --check` passed (existing line-ending warnings only).

## Remaining genuine limitations

No live Gemini credential was available, so natural generated response quality, real network latency and provider recovery cannot be established. Fallback intentionally repeats a transparent retry notice; it is not claimed to solve the student's problem or demonstrate conversational intelligence. Actual classifier/context/persistence integration is verified, but this does not establish psychological accuracy or professional safety validation. Native mobile keyboards, real screen-reader use, target AWS performance and concurrent real-user workloads remain untested. No production deployment was performed.
