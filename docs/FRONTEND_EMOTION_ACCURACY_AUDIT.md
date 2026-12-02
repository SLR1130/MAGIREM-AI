# MAGIREM Frontend Emotion Classification Audit

**Run date:** 2026-11-27 (local, Asia/Manila)  
**Environment:** isolated local Laravel + Flask ML service + disposable MySQL + Microsoft Edge CDP  
**Production/AWS:** not accessed; nothing deployed

## Result

The real student chat flow reached Laravel, the local ML service, both classifiers, hybrid fusion, persistence, Student Insights, and consent-filtered Admin analytics for 105 synthetic messages. All 105 chat requests returned HTTP 200 and all 105 GoEmotions results reported `status=ok`. The disposable database contained exactly 105 corresponding entries across five synthetic consenting student accounts at final verification.

This is a functional and qualitative probe, **not an accuracy evaluation**. The 35 fixture categories are generation intents, not independently reviewed reference labels. No accuracy, precision, recall, F1, or psychological-validity result is claimed.

## Execution path

Student chat UI → Laravel `/api/ai/chat` → local Flask inference → existing six-class DistilRoBERTa and INT8 ONNX GoEmotions → hybrid fusion and taxonomy metadata → independent safety assessment → configured response path/fallback → `ChatHistoryService` persistence → Student Insights and authorized admin aggregates.

Five synthetic student accounts were assigned 21 probes each; one synthetic admin opened the admin pages. The synthetic accounts had current analytics consent and the separate `share_emotion_data` opt-in. The seed fixture now enables both for synthetic-only QA. The application’s consent query and small-group privacy suppression were left unchanged.

## Actual results

| Check | Observed |
|---|---:|
| Frontend submissions | 105/105 successful; 105 HTTP 200 |
| Coverage | 35 intended probe categories × English, Filipino, Taglish (35 each) |
| Persisted entries | 105; all had GoEmotions status `ok`, hybrid primary, and taxonomy metadata |
| Student Insights | Rendered; synthetic student’s 21 persisted entries and label totals were visible |
| Admin Dashboard | Rendered; showed 105 classified entries and hybrid distribution |
| Admin Reports | Rendered; showed 105/105 classified entries and three charts |
| Mobile chat emulation | 390×844 CSS px; 390 px document width; no horizontal overflow; input focus succeeded |
| Browser errors / failed API requests | 0 failed chat submissions in the captured run |
| Safety level | `none` for all benign probes; no crisis prompts were used |

The admin dashboard’s visible primary counts matched persistence: Sadness 64, Neutral 13, Anxiety 11. The Happiness/Joy group (11 entries from four distinct students) was suppressed because the configured minimum is five students. Reports mapped the taxonomy distribution as Sadness & Disconnection 66/105 (62.9%), Neutral 13, Anxiety & Stress 11, Positive Well-being 11, and Anger & Aversion 4. The two Grief primary labels map into Sadness & Disconnection. Student Insights showed 21 entries for the first synthetic account, matching its assigned records. No raw messages are shown in admin screenshots.

The mobile capture had no horizontal page overflow and the composer remained focusable; a narrow edge of the history rail was visible beside the canvas in the screenshot. This was recorded as a visual follow-up rather than changed during a classifier audit; confirm the intended drawer state on a physical device before making a separate UI change.

## Classifier observations

The six-class model’s observed primary outputs were:

| Output | Count |
|---|---:|
| Sadness | 64 |
| Neutral | 13 |
| Anxiety | 11 |
| Joy | 11 |
| Anger | 4 |
| Grief | 2 |

The final hybrid primary values were Sadness 64, Neutral 13, Anxiety 11, `happiness_joy` 11, Anger 4, and Grief 2. Thus six final labels appeared, not all 35 taxonomy categories. These map to six canonical emotion keys across five parent reporting categories. Sadness and Grief share a parent category but remain separate keys. The taxonomy metadata's `direct` status describes the mapping record; it must not be read as evidence that a 35-class model directly predicts all 35 categories.

GoEmotions returned 28 distinct label names across score vectors and 21 distinct top labels in this run. Its top-label distribution was led by Neutral (55/105), Disappointment (8), Joy (6), Sadness (5), and Confusion (5); the remaining labels occurred one to four times. GoEmotions status was `ok` for every request. Fusion metadata recorded 96 model disagreements, 89 non-empty secondary-emotion values, four rows with `hybrid` as primary source, and one explicit primary override. The existing classifier remained the primary source on 101 rows. GoEmotions therefore ran and contributed fine-grained/secondary signals, but it rarely changed the primary output in this sample.

The four historical `hybrid` primary-source values included three agreements. Only one row had `override_applied=true`; see the follow-up note below for the corrected source meaning.

The API reported GoEmotions model version `goemotions-1.0.0` and taxonomy version `1.0.0`. The six-class DistilRoBERTa service produced predictions on every sample, but its exact model artifact version was not present in the API metadata and is not inferred here. Both hybrid and fusion flags were enabled in all 105 responses.

Language support needs careful interpretation. Input probes were balanced at 35 per language, but GoEmotions marked 68 results `experimental_non_english` and 37 `english`; all 35 Taglish inputs and 33 Filipino inputs were experimental non-English, while two Filipino inputs were detected as English. The English-oriented GoEmotions scores on Filipino/Taglish are exploratory and not validated multilingual predictions. The existing multilingual classifier remains authoritative in fusion.

## Confidence and latency

All 105 confidence values were explicitly uncalibrated. Their range was 0.2829–1.0000; values consisted of 93 `model_softmax_max`, 11 `semantic_heuristic_score`, and one `hybrid_non_calibrated` result. These scores are not accuracy estimates or calibrated probabilities.

| Timing | Mean | Median | P95 | Range |
|---|---:|---:|---:|---:|
| API response | 2,344.9 ms | 2,132.1 ms | 4,125.1 ms | 922.1–5,204.2 ms |
| Browser round trip | 2,481.0 ms | 2,336.0 ms | 4,177.0 ms | 1,043–5,290 ms |
| Primary analysis inference | 642.8 ms | 519.8 ms | 1,397.5 ms | 171.4–1,878.2 ms |
| GoEmotions inference | 246.1 ms | 283.2 ms | 377.3 ms | 96.7–401.8 ms |

These are measurements from this local run only, not AWS capacity estimates.

## Response provider, context, and safety

No authorized Gemini credential was configured and Ollama was disabled. The actual response provider was the existing fallback on all 105 messages; the UI displayed an availability response. The request/response payload included emotion analysis and hybrid metadata, but this run **does not establish that emotional predictions shaped a natural-language provider reply**. Live Gemini validation and provider-driven response-quality checks remain pending. No external provider request was made.

All 105 fallback replies were non-empty and used three response templates; they were availability responses rather than context-specific MAGI support.

Messages were submitted sequentially in five chat sessions, exercising persisted conversation history and changing language/emotion signals. Dedicated controlled contradiction, correction, short-follow-up, and high-risk referral scenarios were not separately evaluated. Benign inputs all had safety level `none`; the independent safety pathway was not disabled or altered.

## Privacy, analytics, and logging

- Only synthetic accounts and synthetic fixture text were used in the disposable local database.
- Consent and role-gated student/admin pages rendered through the actual browser. Dashboard aggregates matched the isolated persisted records; categories below the five-student minimum remained suppressed.
- The fixture was corrected to set `share_emotion_data=true` in addition to analytics consent. No production application consent logic was changed.
- Exact fixture-text searches found zero matches in Laravel and Flask logs. API-key/private-key pattern searches found zero matches in those logs.
- The final CSV/JSON contains only synthetic probe text and outputs. No account IDs, emails, passwords, or credentials are included in the generated reports.
- The `--rm` synthetic MySQL and ML containers and local Laravel/browser processes were stopped. Temporary browser/storage directories remain under `%TEMP%` because recursive cleanup was rejected by the local execution policy: `magirem-frontend-audit-20261126`, `magirem-frontend-audit-edge-20261126`, `magirem-frontend-audit-laravel-20261126`, and `magirem-frontend-emotion-audit-*`. They are test caches/storage only; the separate test database container was removed on stop.

## Limitations and next validation

1. The synthetic probe intent is not ground truth; independent blinded annotation and adjudication are required before scientific metrics or model-quality claims.
2. Filipino and Taglish GoEmotions outputs are explicitly experimental and require a professionally annotated multilingual validation set.
3. The output distribution is concentrated in the existing six classes (Sadness 64/105); this may reflect the probe set and model behavior. It is an audit signal, not evidence of population prevalence or clinical meaning. Thresholds were not changed.
4. Gemini/Ollama response generation was not exercised; all user-facing replies used the fallback. Verify emotional-context response behavior only after an authorized provider is securely configured.
5. Controlled context-change/correction and safety-referral test cases remain to be run with an approved, age-appropriate QA protocol.
6. This audit did not validate AWS resources, concurrency capacity, or production authorization policies.

## Generated evidence

- Full captured predictions and synthetic expressions: `research/phase3/qa_frontend_emotion_accuracy/frontend_emotion_accuracy_results.csv` and `.json`
- Run summary: `research/phase3/qa_frontend_emotion_accuracy/frontend_emotion_accuracy_summary.json`
- Per-intended-category output coverage: `research/phase3/qa_frontend_emotion_accuracy/emotion_coverage_report.csv`
- Per-sample, per-language classifier/fusion differences: `research/phase3/qa_frontend_emotion_accuracy/language_discrepancy_report.csv`
- Language aggregate: `research/phase3/qa_frontend_emotion_accuracy/language_prediction_summary.csv`
- Hybrid contribution, confidence, and latency summary: `research/phase3/qa_frontend_emotion_accuracy/hybrid_contribution_report.json`
- Screenshots: `research/phase3/qa_frontend_emotion_accuracy/screenshots/`

To regenerate derived CSV/JSON summaries without rerunning inference:

```powershell
node research/phase3/qa_frontend_emotion_accuracy/generate_audit_reports.mjs
```

The browser harness is `research/phase3/qa_frontend_emotion_accuracy/browser_cdp_probe.mjs`; it requires an explicitly isolated local Laravel/ML/test-DB setup and synthetic accounts. Never point it at production or use real student messages.

## Changes made during this audit

- Corrected the synthetic account seeder to grant the explicit synthetic `share_emotion_data` consent required by the existing authorized analytics query.
- Added a guarded views-only mode to the local browser QA harness so page screenshots can be refreshed without submitting probe messages.
- Added a deterministic report generator for coverage, language differences, hybrid contribution, confidence, and measured latency.
- No classifier, threshold, production data, production environment, or website deployment was changed.

## Follow-up correction, 2026-11-27

The original report above preserves the measurements from its pre-fix browser run. A separate follow-up replayed the saved GoEmotions score vectors under the recorded global 0.5 threshold. Both inference implementations now leave the label set empty when no label reaches its threshold. Fusion now reports `hybrid` as the primary source only when GoEmotions actually changed the final primary, and removes the final primary from secondary candidates by matching the canonical key rather than assuming it is the first list item.

The replay kept the six-class primary distribution unchanged: Sadness 64, Neutral 13, Anxiety 11, Happiness / Joy 11, Anger 4, and Grief 2. Sixteen rows had no label under the 0.5 replay. The saved audit did not preserve per-label threshold overrides, so the exact historical number of labels that used the former below-threshold argmax fallback cannot be reconstructed. No live GoEmotions ONNX inference or post-fix browser run was possible because the model weights are not present in the local checkout. See `docs/HYBRID_EMOTION_BIAS_FUSION_AUDIT.md` for the full capability matrix, replay details, fixes, tests, and limitations.
