# MAGIREM GoEmotions utilization audit

Date: 2026-11-27 (Asia/Manila)

This is a local-only functional audit. It is not an accuracy study: the 420-expression coverage set and the 60-expression browser set are synthetic, and their generation labels are not treated as ground truth. No production database, model, threshold, or deployed website was changed.

## What changed

- Stored GoEmotions input language and compatibility metadata on new emotional entries. Historical rows remain `unknown` rather than being inferred retroactively.
- Stored the original six-class base label only when its provenance is explicitly `ml_server_trained` or `trained_model`. This prevents a semantic fallback label from being reported as a six-class model output.
- Kept all 28 native GoEmotions labels in the analytics registry, even when their accepted occurrence is zero or privacy-suppressed.
- Added consent-aware, date/source/language/compatibility filtering to Admin Reports and a complete native-label disclosure on Dashboard.
- Added Student Insights language-status disclosure and an expandable full native-cue list. Labels are possible indicators, not diagnoses.
- Tightened small-group suppression for failure counts, latency, model disagreement, and primary-source change counts.
- Preserved the existing fallback. When Gemini is unavailable, the fallback says it cannot connect and does not pretend to provide a personalized model response.

## 28-label utilization matrix

`420 accepted` is the existing synthetic English coverage audit count. `60 browser accepted` is the count from the focused local browser run; it is a functional utilization count, not accuracy. `Mapping` is the configured canonical mapping status.

| Native label | 420 accepted | 60 browser accepted | Mapping | Functional status |
|---|---:|---:|---|---|
| admiration | 7 | 3 | unsupported-direct-map | retained native cue |
| amusement | 8 | 4 | happiness_joy | mapped cue |
| anger | 3 | 0 | anger | mapped cue |
| annoyance | 2 | 0 | frustration | mapped cue |
| approval | 8 | 4 | unsupported-direct-map | retained native cue |
| caring | 2 | 0 | compassion_empathy | mapped cue |
| confusion | 7 | 1 | confusion | mapped cue |
| curiosity | 7 | 2 | curiosity | mapped cue |
| desire | 7 | 3 | unsupported-direct-map | retained native cue |
| disappointment | 9 | 0 | disappointment | mapped cue |
| disapproval | 7 | 4 | unsupported-direct-map | retained native cue |
| disgust | 3 | 0 | disgust | mapped cue |
| embarrassment | 2 | 0 | shame | mapped cue |
| excitement | 5 | 0 | excitement | mapped cue |
| fear | 3 | 0 | fear | mapped cue |
| gratitude | 5 | 3 | gratitude | mapped cue |
| grief | 0 | 0 | grief | retained native label; no accepted score in audit |
| joy | 12 | 4 | happiness_joy | mapped cue |
| love | 9 | 2 | love_affection | mapped cue |
| nervousness | 4 | 1 | unsupported-direct-map | retained native cue |
| optimism | 6 | 1 | hope_optimism | mapped cue |
| pride | 0 | 0 | pride | retained native label; no accepted score in audit |
| realization | 9 | 3 | unsupported-direct-map | retained native cue |
| relief | 0 | 0 | relief | retained native label; no accepted score in audit |
| remorse | 3 | 0 | guilt | mapped cue |
| sadness | 9 | 4 | sadness | mapped cue |
| surprise | 5 | 2 | surprise | mapped cue |
| neutral | 254 | 11 | neutral | mapped cue |

The complete label list is rendered independently of observed counts. In the focused screenshot run, zero is shown as `0`; a label with fewer than five consenting students is shown as `Suppressed`. Historical rows without stored language remain in the `unknown` bucket.

## Targeted grief, pride, and relief probes

The diagnostic runner performed 30 fresh English probes (10 per target) using the verified INT8 ONNX model and the existing six-class model. ONNX SHA-256: `0c1981c5b479674747911c8e2228f0c4ec90bf47bf66e830f7d4fc62be082958`. Model version: `goemotions-1.0.0`. Threshold: `0.5` (unchanged).

| Target | Accepted target labels | Target score max | Target score mean | Common top competitors |
|---|---:|---:|---:|---|
| grief | 0/10 | 0.056499 | 0.0346 | sadness 8/10; desire 1/10; realization 1/10 |
| pride | 0/10 | 0.489402 | 0.4471 | pride 9/10; admiration 1/10 |
| relief | 0/10 | 0.327404 | 0.2113 | joy 7/10; fear 1/10; approval 1/10 |

These observations do not justify lowering thresholds or forcing labels. The diagnostic output shows scores below the existing acceptance threshold, with the model often placing the target near the top for pride but not above threshold. This is a model/threshold limitation, not evidence of a persistence defect. Full rows are in `research/phase3/qa_goemotions_28_labels/focused_2026_11_27/diagnostics.json`.

## End-to-end browser evidence

The focused run used 60 synthetic English expressions across 12 target labels, five synthetic consenting students, the local Laravel app, and the existing local ML service. The prior actual chat run recorded 60/60 HTTP 200 submissions and 60/60 language-metadata comparisons. Two high-risk messages followed the independent safety-confirmation path; 58 reached the full 28-score classifier response. That is expected safety routing, not a classifier failure.

Screenshot-only replay then imported the measured rows into a fresh temporary SQLite database and verified the actual UI without re-running inference:

- Student Insights: desktop and 390px mobile, expandable native cues visible, no horizontal overflow.
- Admin Dashboard: desktop and mobile, expandable all-28 native labels visible, no horizontal overflow.
- Admin Reports: desktop and mobile Distribution panel, all native labels visible, zero/suppressed distinction visible, no horizontal overflow.

Evidence directory: `research/phase3/qa_goemotions_28_labels/focused_capture_final_20261127/`.

The screenshots are replay evidence only; they do not represent live production data.

## Regression results

- Laravel focused suite: **25 passed, 154 assertions**.
- Python unit tests (`test_fallback_language_continuity`, `test_goemotions_classifier`): **16 passed**.
- The browser capture process exited successfully and cleaned its temporary SQLite database and Laravel server.
- Python `pytest` was not installed in the local interpreter; the relevant unittest modules were run directly instead.

## Remaining limitations

- The 28-label counts are utilization and persistence evidence, not model accuracy. Independent human labels are required for precision, recall, F1, calibration, and bias claims.
- Grief, pride, and relief need a reviewed multilingual evaluation set before any operational change is considered.
- Gemini credentials were not used in this local run. The tested response provider was the existing transparent fallback; live-provider quality remains unverified.
- Filipino and Taglish GoEmotions outputs remain experimental and are separated from established English statistics.
- Small-group suppression intentionally hides some counts. This is a privacy result, not missing data.
