# MAGIREM local QA readiness report

Date: 2026-11-26  
Branch: `codex/goemotions-hybrid-local`  
Scope: local code, an isolated SQLite database, synthetic QA accounts, and a local Flask/Laravel stack only.  
Production database, `magiremai.online`, and production deployment were not accessed.

## 1. Final architecture

```text
Student message
  -> Laravel authentication, consent, ownership, and safety gates
  -> existing multilingual six-class DistilRoBERTa classifier (authoritative)
  -> optional local INT8 ONNX GoEmotions multilabel signal (auxiliary)
  -> conservative fusion and taxonomy mapping
  -> Gemini provider when configured, otherwise explicit safe fallback
  -> bounded additive metadata on emotional_entries
  -> consent-scoped student Insights and admin analytics
```

The six-class model remains the primary route for English, Filipino, and Taglish. GoEmotions is an English Reddit-trained auxiliary signal; it may add secondary cues and contextual prompt metadata, but it does not diagnose, replace safety/referral logic, or silently redefine historical classifications. Filipino and Taglish GoEmotions outputs are marked experimental and cannot override the primary model.

## 2. Emotion classification method

`config/emotion_taxonomy.json` is the shared registry consumed by Laravel and Python. It retains the 35 MAGIREM identifiers and eight categories, plus the 28 official GoEmotions labels. Each registry entry has a stable key, display name, non-clinical definition, source, canonical mapping, chart color, language limitation, and `direct`, `mapped`, or `derived` status.

- **Direct:** the existing six-class model or an explicitly supported GoEmotions label has a corresponding canonical label.
- **Mapped:** a GoEmotions label is mapped only where the mapping is defensible (for example, `joy` to `happiness_joy`).
- **Derived:** semantic/lexical categories such as `calmness`, `stress`, or `loneliness`; these are not presented as direct classifier heads.
- Unsupported GoEmotions labels remain namespaced `goemotions:<label>` cues rather than being falsely collapsed into a MAGIREM category.

The response layer receives the base emotion, confidence, hybrid primary/secondary cues, disagreement state, and language compatibility. Student-facing text uses “possible additional cues”; it does not expose numeric confidence or clinical conclusions. Crisis detection and referral remain independent.

## 3. Model card and reproducibility

| Component | Version/source | Local validation |
| --- | --- | --- |
| Primary classifier | Existing MAGIREM multilingual six-class DistilRoBERTa (`sadness`, `joy`, `anxiety`, `anger`, `neutral`, `grief`) | Preserved; existing routing and historical fields unchanged |
| Auxiliary classifier | `SamLowe/roberta-base-go_emotions-onnx`, INT8 ONNX, 28 labels | Revision `90ee0c1c4796d370e68968687b8ba51fc11224f4`; 125,397,543 bytes; SHA-256 `0C1981C5B479674747911C8E2228F0C4EC90BF47BF66E830F7D4FC62BE082958` |
| Python dependencies | `nltk==3.9.2`, `vaderSentiment==3.3.2` | Pinned in `ml_service/requirements.txt`; VADER lexicon installed in the chosen local NLTK data directory |

Production-like local inference uses `GOEMOTIONS_BACKEND=onnx`, explicit local model/tokenizer paths, and `GOEMOTIONS_LOCAL_FILES_ONLY=true`. This prevents startup downloads. No API key is stored in source, test fixtures, logs, or this report.

## 4. Actual regression results

All commands were run locally; exit code was 0 unless stated otherwise.

| Suite | Result |
| --- | --- |
| Laravel full suite with `tests/Fixtures/openssl.cnf` | **448 passed, 3 skipped, 4,101 assertions** in 165.23 s |
| Python `unittest discover -s ml_service -p 'test_*.py'` | **176 passed, 1 skipped** in 5.317 s |
| Python emotion suite (`test_*emotion*.py`) | **69 passed** in 1.283 s |
| GoEmotions/evaluator/35-label targeted suite (run from `ml_service`) | **15 passed** in 0.189 s |
| Account verification + presence targeted suite | **42 passed, 572 assertions** |
| Student header/support targeted suite | **24 passed, 243 assertions** |
| Taxonomy/persistence targeted suite | **7 passed, 243 assertions** |
| Browser component checks | 8 scripts passed across mobile/desktop layouts, touch/swipe behavior, editor controls, counselor messages, profile, and PWA intro |
| Vite production build | Passed (35.13 s); existing dependency `use client` notices, unresolved botanical SVG runtime reference, and large-chunk warnings remain non-blocking |

The three Laravel skips are honest environment/manual cases: crisis appointment verification requiring a real database/manual check, and the optional live MAGI bridge. They are not converted to passes.

Recommended reproducible commands:

```powershell
$env:OPENSSL_CONF = (Resolve-Path tests/Fixtures/openssl.cnf).Path
php artisan test --colors=never

$env:PYTHONIOENCODING = 'utf-8'
python -m unittest discover -s ml_service -p 'test_*.py'
python -m unittest discover -s ml_service -p 'test_*emotion*.py'
Push-Location ml_service
python -m unittest test_goemotions_classifier test_evaluate_hybrid_emotions test_emotion_35_multilabel_pipeline
Pop-Location
```

## 5. Workflow and browser evidence

An isolated `.codex/qa-local.sqlite` run used synthetic student/admin accounts only. It exercised authenticated navigation and rendered the following pages with the real local application:

- Admin Dashboard: real shell, authorized stats, and an honest empty hybrid signal state.
- Admin Reports: real analytics shell and empty-state handling without fabricated charts.
- Student Insights: student-scoped history and empty-state handling without a misleading zero-evidence wellbeing baseline.
- MAGI mobile chat: greeting/composer, hybrid response metadata path, and no visible client error.

Screenshots from that run:

- [Admin Dashboard](../.codex/qa-screenshots/admin-dashboard-desktop.png)
- [Admin Reports](../.codex/qa-screenshots/admin-reports-desktop.png)
- [Student Insights mobile](../.codex/qa-screenshots/student-insights-mobile.png)
- [MAGI mobile chat](../.codex/qa-screenshots/student-magi-chat-mobile.png)

The screenshots are QA evidence from synthetic local data, not production snapshots. They do not establish visual correctness at every device size; the browser component scripts cover the tested breakpoints and interaction paths.

## 6. Hybrid response and fallback verification

The local Flask API was started with the local INT8 ONNX model and queried through `/analyze` and `/chat`:

- English nervousness sample: base `anxiety` remained authoritative; GoEmotions returned `nervousness` as an extended cue and flagged model disagreement.
- Filipino sample: GoEmotions was marked `experimental_non_english`; the base result remained authoritative and uncertainty was preserved.
- `/chat` returned `response_source=fallback`, `ml_system=hybrid_fallback`, and GoEmotions metadata when Gemini credentials were unavailable.

No Gemini credential was available for this local run. The fallback was therefore tested, not guessed. Configure credentials only through the runtime environment when a secured provider test is approved; never place them in `.env`, source, browser code, or logs.

## 7. Operational benchmarks

CPU-only measurements on the local workstation are operational observations, not accuracy claims:

| Path | Cold/startup observation | Warm observation | RSS observation |
| --- | ---: | ---: | ---: |
| Existing six-class model | 1,412.73 ms load; first 137.42 ms | 101.71 ms mean over 5 | +369.75 MB |
| GoEmotions INT8 ONNX | 14,319.42 ms first local request | 10.71 ms mean over 5; 12.36 ms max | +575.54 MB |

Warm application requests with the local Flask process:

| Request | Wall latency | Process CPU time | RSS |
| --- | ---: | ---: | ---: |
| `/analyze` #1 | 142.03 ms | 843.75 ms | 981.76 MB |
| `/analyze` #2 | 291.71 ms | 2,593.75 ms | 983.05 MB |
| `/analyze` #3 | 207.30 ms | 1,750.00 ms | 983.59 MB |
| `/chat` fallback | 335.54 ms | 2,828.12 ms | 984.38 MB |

The process CPU time is higher than wall time because the runtime uses multiple Torch/ONNX worker threads. Re-measure on the target host before enabling the auxiliary model for all traffic.

## 8. Privacy, authorization, safety, and history checks

- Student Insights reads only the authenticated student’s own authorized entries.
- Admin analytics keep existing consent scope, role checks, date/source filters, deduplication, and `privacy.analytics_min_group_size` suppression.
- Hybrid metadata is additive; legacy `detected_emotion` and historical rows remain readable.
- Account approval/registration gates require institution-approved privacy/retention configuration and an authorized active reviewer outside the isolated local preview.
- Crisis and referral paths are independent of classifier confidence and provider availability.
- Secrets were scanned by pattern without printing values; matches were limited to expected environment-variable/template references in `.env.example` and design/deployment documentation, with no high-confidence credential or private-key value found.

## 9. Scientific evaluation requirements and limitations

`ml_service/evaluate_hybrid_emotions.py` is reusable for reviewer-labelled English, Filipino, and Taglish JSONL. It reports precision, recall, macro/micro F1, per-label F1, Hamming loss, latency, disagreement, and fallback frequency, while separating direct-model and taxonomy-mapping evaluation.

No independently labelled MAGIREM dataset was available in this local run. Therefore this report makes **no new accuracy, precision, recall, or F1 claim**. A future study needs a consented, de-identified, reviewer-labelled multilingual dataset, a frozen evaluation split, reviewer agreement protocol, confidence intervals, subgroup/safety analysis, and a pre-registered mapping policy.

Other limitations: Gemini live behavior was not exercised, crisis verification remains partly manual/real-DB dependent, GoEmotions is English-trained, target-instance memory/CPU has not been measured, and browser evidence is synthetic/local.

## 10. Production prerequisites (not performed)

1. Review model/license and privacy approval with the institution.
2. Provision and checksum model assets on the target host; set explicit local-only paths.
3. Re-measure cold startup, RSS, CPU, latency, and concurrency on that host.
4. Run migrations against a verified backup/change window and review additive-column compatibility.
5. Configure Gemini credentials through a secret manager/runtime environment; test redaction and provider failure handling.
6. Run the full regression and browser smoke suites in staging with a non-production dataset.
7. Verify consent, small-group suppression, safety referrals, monitoring, and rollback gates before any release.

## 11. Safe local rollback

Disable only the optional hybrid layer and restart the Flask process:

```powershell
$env:GOEMOTIONS_ENABLED = 'false'
$env:GOEMOTIONS_SHADOW_MODE = 'false'
$env:HYBRID_EMOTION_FUSION_ENABLED = 'false'
```

The six-class path and historical records remain usable. In an isolated local database, reverse the additive migration only after checking migration dependencies:

```powershell
php artisan migrate:rollback --step=1
```

This report does not authorize or describe a production rollback. No production change was made.
