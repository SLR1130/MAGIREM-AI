# MAGIREM hybrid emotion bias and fusion audit

**Audit date:** 2026-11-27, local time, Asia/Manila  
**Scope:** saved synthetic frontend audit, classifier and fusion code, consent-filtered admin analytics, focused regression checks  
**Production or AWS access:** none  
**Research holdout access:** none

## Findings

The saved frontend run shows that sadness concentration comes from the existing six-class model's primary outputs, not from taxonomy conversion or a default-to-sadness fallback. The model emitted sadness for 64 of 105 synthetic probes. It emitted sadness for all 35 Filipino probes, which is a significant language-behavior warning, but the probes have no independent human labels. The audit cannot establish whether any individual prediction is correct or identify the exact linguistic cause of the Filipino concentration.

The six-class model's training split contains 78 sadness examples out of 406, compared with 58 to 80 for each other class. This distribution alone does not explain the observed output concentration. The training source contains English, Tagalog, and Taglish rows, but it is not independently reviewed validation evidence.

The system produced six primary labels because the deployed primary classifier has six output classes. The registry's 35 emotion definitions do not create a 35-output classifier. GoEmotions supplies mapped secondary cues, and its narrow primary override gate can change a primary only for an eligible English result when the six-class confidence is below its configured gate. It does not turn the system into a 35-class classifier.

## Evidence and method

The existing `research/phase3/qa_frontend_emotion_accuracy/` run contains 105 actual local frontend predictions for synthetic expressions, balanced across 35 English, 35 Filipino, and 35 Taglish probes. Its `probe_category` values are intended generation labels, not ground truth. This report uses the saved model outputs and scores only for behavior and consistency checks. It does not calculate accuracy or tune thresholds against the intended categories.

The pre-change audit had 105 successful chat submissions and persistence checks. This follow-up did not submit those messages again. Instead, it replayed the saved GoEmotions score vectors using the existing global threshold of 0.5 and current fusion defaults. The saved score vectors are rounded to six decimal places. No values in the replay were exactly 0.5. The historical run did not save the per-label threshold override map, so this replay cannot reconstruct a historical override map if one was supplied.

The six-class training corpus inventory is from `ml_service/DEDICATED_35_CLASS_STATUS_20261025.md` and the associated training data. The fresh classifier probes were 18 new, benign synthetic expressions, six each in English, Filipino, and Taglish. They are qualitative probes, not an evaluation set.

## Original six-class model

The deployable model's `id2label` mapping matches the six labels used by the training scripts: sadness, joy, anxiety, anger, neutral, and grief. The classifier loads its tokenizer and model from the same local artifact, applies a softmax across those six logits, and returns the top class. The audited mapping converts joy to the canonical key `happiness_joy`; it does not map all outputs to sadness. Grief remains distinct from sadness at the emotion-key level.

The semantic and fallback paths use broad emotion classes. They do not add 29 fine-grained primary classes to the deployed classifier. Context analysis affects response style and does not rewrite the final emotion label. In the saved run, sadness came from the trained model on 55 rows, the low-confidence trained-model route on five rows, and semantic fallback on four rows. These source counts show that fallback behavior did not create most sadness predictions.

| Saved primary label | Count |
|---|---:|
| Sadness | 64 |
| Neutral | 13 |
| Anxiety | 11 |
| Joy | 11 |
| Anger | 4 |
| Grief | 2 |

Six observed labels map to six canonical emotion keys and five parent reporting categories. Sadness and Grief share a parent reporting category, but remain separate emotion keys.

### Language distribution

| Language | Probes | Base model Sadness |
|---|---:|---:|
| English | 35 | 6 |
| Filipino | 35 | 35 |
| Taglish | 35 | 23 |

The fresh 18-expression direct-model probe produced these qualitative outputs:

| Language | Observed six-class labels |
|---|---|
| English | Joy 2, Neutral 2, Anxiety 1, Grief 1 |
| Filipino | Sadness 5, Anxiety 1 |
| Taglish | Joy 4, Sadness 1, Anxiety 1 |

These results show that the model does not have a hard rule that maps every non-English input to Sadness. They also repeat a concerning Filipino concentration. Neither probe establishes classification accuracy.

### Training split counts

| Six-class label | Training examples | English | Tagalog | Taglish |
|---|---:|---:|---:|---:|
| Anger | 58 | 10 | 20 | 28 |
| Anxiety | 69 | 11 | 21 | 37 |
| Grief | 58 | 8 | 25 | 25 |
| Joy | 63 | 13 | 22 | 28 |
| Neutral | 80 | 25 | 24 | 31 |
| Sadness | 78 | 14 | 37 | 27 |
| Total | 406 | 81 | 149 | 176 |

## GoEmotions behavior

The configured GoEmotions model has 28 independent sigmoid outputs. It is English-trained. Its outputs for Filipino and Taglish are marked experimental, not validated multilingual classifications.

### Saved top-label distribution before the fix

The historical run returned a top label on all 105 probes and produced 21 distinct GoEmotions top labels. Neutral was the most frequent label. Counts were:

| GoEmotions top label | Count | GoEmotions top label | Count | GoEmotions top label | Count |
|---|---:|---|---:|---|---:|
| Neutral | 55 | Disappointment | 8 | Joy | 6 |
| Confusion | 5 | Sadness | 5 | Excitement | 4 |
| Curiosity | 3 | Caring | 2 | Embarrassment | 2 |
| Fear | 2 | Nervousness | 2 | Surprise | 2 |
| Admiration | 1 | Anger | 1 | Annoyance | 1 |
| Approval | 1 | Disgust | 1 | Gratitude | 1 |
| Optimism | 1 | Pride | 1 | Remorse | 1 |

All 28 labels were present in the raw score vectors. Six labels have no canonical mapping in the 35-emotion registry: Admiration, Approval, Desire, Disapproval, Nervousness, and Realization. The system can retain these as `goemotions:<label>` extended cues. In particular, Nervousness is not silently mapped to Anxiety.

The historical response metadata reports a global threshold of 0.5. Sixteen rows had every saved GoEmotions score below that global threshold but still carried a top label. The former code selected the maximum score when threshold selection returned no label. Since the old audit did not preserve the per-label threshold map, it is not possible to prove that all 16 labels were forced rather than accepted by a lower per-label threshold. The code nevertheless had a confirmed argmax fallback that could create a below-threshold label.

### Replay after threshold correction

Both transformer and ONNX implementations now select labels using their unrounded inference scores and the configured thresholds. If no score reaches its threshold, they return no label and `primary: null`. The change does not alter model weights, thresholds, or the five-label maximum.

Replaying the saved vectors under the recorded global threshold of 0.5 selected a GoEmotions label for 89 of 105 rows. Sixteen rows had no selected label: 11 English and five Taglish. No saved score was exactly 0.5. The 89 selected top labels covered 17 distinct labels:

| Replay top label | Count | Replay top label | Count | Replay top label | Count |
|---|---:|---|---:|---|---:|
| Neutral | 51 | Disappointment | 7 | Confusion | 5 |
| Sadness | 5 | Excitement | 3 | Caring | 2 |
| Curiosity | 2 | Embarrassment | 2 | Fear | 2 |
| Joy | 2 | Surprise | 2 | Admiration | 1 |
| Anger | 1 | Approval | 1 | Gratitude | 1 |
| Nervousness | 1 | Remorse | 1 |  |  |

At the 0.5 threshold, two raw GoEmotions secondary-label occurrences remained across the run: Annoyance once and Remorse once. This is distinct from the fused candidate list, which can also include the base classifier's alternative label.

## Fusion decisions and fixes

The fusion path retains the six-class result unless all primary-override conditions pass:

1. Hybrid fusion is enabled.
2. The input language is English.
3. The highest selected GoEmotions label has a score at or above the configured override threshold, default 0.70.
4. The base classifier confidence is below its configured uncertainty gate, default 0.50.
5. The mapped GoEmotions category is in the override allowlist.

The effective GoEmotions primary override categories are Happiness / Joy, Sadness, Anger, Grief, and Neutral. Anxiety is present in the allowlist, but no GoEmotions label currently maps to Anxiety, so the Go model cannot reach it. GoEmotions and six-class scores are not averaged or treated as calibrated equivalents.

Confirmed defects corrected in this audit:

1. **Below-threshold forced label:** both GoEmotions inference paths used the top score when no label passed threshold. They now return an empty label set in that case.
2. **Secondary list assumed index zero was the final primary:** the fusion output previously removed the first canonical label regardless of the chosen final primary. It now excludes the final primary by canonical identity, preserving other labels and preventing the final primary from appearing again as a secondary.
3. **Agreement reported as a primary override:** a GoEmotions match could label `primary_source` as `hybrid` even when the base primary did not change. It now reports `hybrid` only for an actual override. Agreement remains available in the decision reason.
4. **Admin analytics mixed different quantities:** the report now labels GoEmotions top labels separately from secondary cue occurrences. The Hybrid source filter and contribution count use the final primary provenance rather than agreement metadata. Dashboard copy distinguishes primary labels, GoEmotions cues, primary changes, and uncertainty markers.

Uncertainty-marker counts use the existing `emotion_uncertainty` field, respect the current consent-filtered report scope, and are suppressed below the configured minimum number of consenting students. The UI explicitly states that these estimates are not calibrated. It does not call them accuracy results.

### Before and after, using saved scores

| Measure | Stored frontend run | Saved-score replay with corrected rules |
|---|---:|---:|
| Final primary Sadness | 64 / 105 | 64 / 105 |
| Distinct final primary labels | 6 | 6 |
| GoEmotions top labels with a selected label | 105 | 89 |
| Distinct selected GoEmotions top labels | 21 | 17 |
| Fused secondary candidate occurrences | 90 | 83 |
| Distinct fused secondary candidate labels | 19 | 17 |
| Rows with GoEmotions source called `hybrid` | 4 | 1 actual primary override |
| Explicit primary overrides | 1 | 1 |

The recorded `hybrid` source count included three agreements. The corrected output calls those base-classifier primaries. The saved-score replay did not change the primary distribution. It removes labels not supported by the global threshold and corrects the source and secondary metadata. More diversity is not evidence of better accuracy.

## 35-emotion capability matrix

The matrix combines the authoritative registry metadata with the audited production route. `Direct`, `mapped`, and `derived` are registry statuses, not validation claims. `Go` names are the canonical mappings from the 28-label GoEmotions output. A Go label can normally contribute a secondary cue; only the narrow override categories listed above can change a primary, and only when the English and confidence gates pass.

| Canonical key / display name | Operational definition | Registry status and sources | Six-class / Go signal | Audited runtime capability | Language limits | Color |
|---|---|---|---|---|---|---|
| `happiness_joy` / Happiness / Joy | A positive, uplifted, or pleased emotional signal. | direct; six_class_model, goemotions | Base: joy. Go: amusement, joy. | Base primary; eligible Go primary override; may be secondary. | Base training includes English, Tagalog, and Taglish but lacks independent multilingual validation. Go evidence is English-trained. | `#237A5A` |
| `excitement` / Excitement | Energetic anticipation or eagerness about an event or possibility. | mapped; goemotions, semantic_layer | Go: excitement. | Go secondary cue only; not eligible for primary override. No distinct 35-way primary output. | Registry supports English. Other languages are experimental for Go. | `#2A9D8F` |
| `calmness` / Calmness | A settled or low-arousal emotional signal. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path in the audited runtime. | Registry lists English, Filipino, and Taglish, but runtime coverage is not validated as a distinct category. | `#4F8D78` |
| `contentment` / Contentment | A sense of enoughness, ease, or quiet satisfaction. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path in the audited runtime. | Registry lists English, Filipino, and Taglish, but runtime coverage is not validated as a distinct category. | `#5C9B86` |
| `hope_optimism` / Hope / Optimism | A forward-looking signal that a desired outcome may be possible. | mapped; goemotions, semantic_layer | Go: optimism. | Go secondary cue only; not eligible for primary override. | Registry limits Go support to English; other languages are experimental. | `#2E8B57` |
| `pride` / Pride | A positive signal associated with accomplishment or self-respect. | mapped; goemotions, semantic_layer | Go: pride. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained. | `#7B6DAF` |
| `curiosity` / Curiosity | Interest in learning, exploring, or understanding something. | mapped; goemotions, semantic_layer | Go: curiosity. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained. | `#4B7E8F` |
| `gratitude` / Gratitude | An appreciative or thankful emotional signal. | mapped; goemotions, semantic_layer | Go: gratitude. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained. | `#8A6A2B` |
| `love_affection` / Love / Affection | Warm attachment, care, or affectionate regard. | mapped; goemotions, semantic_layer | Go: love. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained; it is not a relationship assessment. | `#B45B68` |
| `relief` / Relief | A reduction in worry or tension after difficulty or uncertainty. | mapped; goemotions, semantic_layer | Go: relief. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained. | `#6A9D83` |
| `confidence` / Confidence | A signal of self-assurance or perceived ability to act. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path; not a validated self-esteem measure. | Registry lists English, Filipino, and Taglish, but runtime coverage is not validated as a distinct category. | `#3D7C9E` |
| `sadness` / Sadness | A low-valence signal involving sorrow, heaviness, or loss. | direct; six_class_model, goemotions | Base: sadness. Go: sadness. | Base primary; eligible Go primary override; may be secondary. | Base is routed for the three training languages without independent validation. Go evidence is English-trained. | `#6C7FA3` |
| `grief` / Grief | A signal associated with loss, mourning, or profound absence. | direct; six_class_model, goemotions, semantic_layer | Base: grief. Go: grief. | Base primary; eligible Go primary override; may be secondary. | Emotional signal only, not a bereavement determination. Go evidence is English-trained. | `#5E718F` |
| `disappointment` / Disappointment | A negative signal when an expected or hoped-for outcome does not occur. | mapped; goemotions, semantic_layer | Go: disappointment. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained. | `#7188A8` |
| `loneliness` / Loneliness | A signal of social disconnection or wanting meaningful company. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path; broad sadness is not a validated substitute. | Registry lists English, Filipino, and Taglish; lexical coverage is not validated as a distinct class. | `#8B7A68` |
| `homesickness` / Homesickness | A signal of missing home, family, or a familiar place. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path. | Registry lists English, Filipino, and Taglish; explicit-phrase coverage is not validated. | `#7B8FA0` |
| `hopelessness` / Hopelessness | A signal that a positive future outcome feels unavailable or unlikely. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path. Independent safety and referral logic remains separate. | Registry lists English, Filipino, and Taglish; this is not a clinical assessment. | `#66738C` |
| `rejection_emotional_hurt` / Rejection / Emotional Hurt | A signal of feeling dismissed, excluded, or emotionally wounded by another person or group. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path; does not infer another person's intent. | Registry lists English, Filipino, and Taglish, but contextual coverage is not validated. | `#8E6F86` |
| `anxiety` / Anxiety | A worried, apprehensive, or uncertainty-focused emotional signal. | direct; six_class_model, semantic_layer | Base: anxiety. No Go canonical mapping; nervousness remains unmapped. | Base primary only. Go cannot override to Anxiety with the current mapping. | Base is routed for the three training languages without independent validation; not a diagnosis. | `#C4873B` |
| `fear` / Fear | A signal of perceived threat, danger, or alarm. | mapped; goemotions, semantic_layer | Go: fear. | Go secondary cue only; not eligible for primary override. Independent safety routing is separate. | Go evidence is English-trained. | `#9B7A55` |
| `stress` / Stress | A signal of pressure, demand, or difficulty coping with load. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path; not a physiological measurement. | Registry lists English, Filipino, and Taglish, but runtime coverage is not validated as a distinct class. | `#AE6A47` |
| `overwhelm` / Overwhelm | A signal that demands feel greater than available capacity in the moment. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path; not a severity score. | Registry lists English, Filipino, and Taglish, but runtime coverage is not validated as a distinct class. | `#8B6C9E` |
| `anger` / Anger | A high-arousal signal of perceived wrongdoing, obstruction, or offense. | direct; six_class_model, goemotions | Base: anger. Go: anger. | Base primary; eligible Go primary override; may be secondary. | Base is routed for the three training languages without independent validation. Go evidence is English-trained. | `#B95E57` |
| `frustration` / Frustration | A signal of blocked goals, repeated difficulty, or irritation. | mapped; goemotions, semantic_layer | Go: annoyance. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained. | `#A8624B` |
| `jealousy_envy` / Jealousy / Envy | A signal of comparison-based distress about another person's position or possession. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path; not a character judgment. | Registry lists English, Filipino, and Taglish, but runtime coverage is not validated as a distinct class. | `#936E54` |
| `disgust` / Disgust | A strong aversive reaction signal toward something perceived as unpleasant or unacceptable. | mapped; goemotions, semantic_layer | Go: disgust. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained. | `#B36C5A` |
| `shame` / Shame | A self-conscious signal involving exposure, embarrassment, or perceived personal fault. | mapped; goemotions, semantic_layer | Go: embarrassment. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained; not a character judgment. | `#8A6F86` |
| `guilt` / Guilt | A signal of responsibility or remorse about a perceived harmful action. | mapped; goemotions, semantic_layer | Go: remorse. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained and does not establish actual responsibility. | `#806B8D` |
| `insecurity_self_doubt` / Insecurity / Self-Doubt | A signal of uncertainty about one's adequacy, choices, or standing. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path; not a personality or self-esteem assessment. | Registry lists English, Filipino, and Taglish, but runtime coverage is not validated as a distinct class. | `#71849C` |
| `boredom` / Boredom | A low-engagement signal of insufficient interest or stimulation. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path. | Registry lists English, Filipino, and Taglish; explicit wording and context affect coverage. | `#75868A` |
| `confusion` / Confusion | A signal of uncertainty about meaning, options, or how to proceed. | mapped; goemotions, semantic_layer | Go: confusion. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained; multilingual semantic support is not a separate validated classifier. | `#748A9A` |
| `neutral` / Neutral | No strong supported positive or negative emotional signal was identified. | direct; six_class_model, goemotions | Base: neutral. Go: neutral. | Base primary; eligible Go primary override; may be secondary. | Base is routed for the three training languages without independent validation. Go evidence is English-trained. | `#91A098` |
| `surprise` / Surprise | A signal of unexpectedness or a sudden change in expectation. | mapped; goemotions, semantic_layer | Go: surprise. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained. | `#C99A3D` |
| `compassion_empathy` / Compassion / Empathy | A caring signal directed toward another person's experience or needs. | mapped; goemotions, semantic_layer | Go: caring. | Go secondary cue only; not eligible for primary override. | Go evidence is English-trained; does not infer relationship quality. | `#4D8B74` |
| `anticipation` / Anticipation | A forward-looking signal of expecting or preparing for an event. | derived; semantic_layer, heuristic | No six-class or Go mapping. | No dedicated 35-way recognition path; not a prediction that an event will occur. | Registry lists English, Filipino, and Taglish, but runtime coverage is not validated as a distinct class. | `#7E6A9B` |

## Admin, student, and MAGI integration

- The Student Insights query is scoped to the authenticated student's own records. It labels these as GoEmotions cues, notes they can overlap with the recorded primary, and says they are model signals rather than a diagnosis. These labels should not be presented as clinically verified states.
- Laravel persists raw GoEmotions labels and scores separately from the final hybrid primary and secondary metadata. The source correction now distinguishes a true final-primary override from agreement.
- Admin Reports separates the final primary distribution, GoEmotions top-label counts, and raw GoEmotions secondary cue occurrences. It applies the existing consent query and suppresses labels with too few distinct consenting students.
- The Admin Dashboard now uses the same consent-filtered entries and reports final primaries. It only counts a primary override when final-primary provenance says the base label changed. Uncertainty-marker counts are separate and suppressed for small groups.
- MAGI's response path receives hybrid metadata as contextual evidence, while independent safety checks remain separate. The existing 105-message run used fallback responses for all messages; this does not verify that a live Gemini response used those cues. The Gemini boundary test uses a synthetic response and is not a live-provider result.

## Verification

| Check | Result |
|---|---|
| GoEmotions threshold and fusion unit tests | 12 passed |
| Gemini response boundary tests | 5 passed with a synthetic provider response; no live credential or live request used |
| Admin, student insights, persistence feature tests | 20 passed, 116 assertions, using the PHPUnit SQLite in-memory database |
| GoEmotions hybrid persistence feature test | 1 passed, 8 assertions, using the PHPUnit SQLite in-memory database |
| PHP controller syntax | Passed |
| 105-row post-fix replay | Primary distribution unchanged; 16 below-global-threshold rows now have no selected Go label under the default 0.5 replay; Go source and secondary semantics corrected |
| Fresh base classifier probes | 18 synthetic expressions completed on the local six-class model; qualitative only |
| Live post-fix ONNX inference | Not run. The GoEmotions ONNX weights are absent from the current checkout and local release volume |
| Post-fix browser screenshot / click-through | Not rerun. The regression tests rendered dashboard and report views. The 21st review CLI reported zero Blade files reviewed, so it supplied no meaningful Blade-specific findings |
| Production database, website, AWS | Not accessed |

The previous browser run's screenshots remain in `research/phase3/qa_frontend_emotion_accuracy/screenshots/`. They predate these changes and are not evidence of post-fix browser rendering.

## Remaining limitations

1. The synthetic 105 probes have no independent human annotations. Sadness concentration is a model behavior signal, not a measured error rate.
2. Filipino primary behavior needs a professionally reviewed Filipino and Taglish dataset before anyone can distinguish language mismatch, expression difficulty, domain shift, or probe-set effects with evidence.
3. GoEmotions Filipino and Taglish outputs remain experimental. The saved-score replay uses prior model scores; the actual ONNX model could not be re-run after the threshold change because its weights are unavailable locally.
4. The historical per-label threshold map was not saved. The exact count of labels admitted by a lower per-label threshold versus the old argmax fallback cannot be reconstructed.
5. Prediction confidence and uncertainty estimates are uncalibrated. No Brier score, ECE, precision, recall, F1, or accuracy is claimed here.
6. The 35-output model files are an isolated evaluation path, not the active application inference path. Thirteen registry categories are marked derived and lack a dedicated category-specific recognition mechanism in the audited production route. Sixteen mapped Go categories can appear as English-oriented cues, but cannot become primary outputs under current fusion rules.
7. Live Gemini use was not tested. Existing frontend probe replies used fallback responses, and no live provider credentials were available or exercised.
8. Dashboard and report changes passed feature tests, but no post-change browser screenshot or physical mobile verification was produced.

## Modified files

- `ml_service/goemotions_classifier.py`: below-threshold labels now remain empty in both transformer and ONNX inference paths.
- `ml_service/hybrid_emotion_fusion.py`: final primary is excluded from secondaries by identity; `primary_source` means an actual primary override.
- `ml_service/test_goemotions_classifier.py`: threshold selection and fusion ordering regressions.
- `app/Http/Controllers/AdminController.php`: consent-filtered source, contribution, privacy suppression, and uncertainty-marker aggregates.
- `resources/views/admin/dashboard.blade.php`: precise primary, contribution, and uncertainty wording.
- `resources/views/admin/reports.blade.php`: separate top labels, secondary cues, uncertainty markers, and primary changes.
- `resources/views/student/partials/insights-content-compact.blade.php`: GoEmotions cues are no longer mislabeled as only additional cues; language limits are visible.
- `tests/Feature/AdminEmotionAnalyticsTest.php`: source accounting and privacy-suppression tests.
- `tests/Feature/StudentInsightsDataAccuracyTest.php`: cue wording and student ownership test.
- `docs/FRONTEND_EMOTION_ACCURACY_AUDIT.md`: corrected canonical-key count and documented this follow-up.
- `docs/HYBRID_EMOTION_BIAS_FUSION_AUDIT.md`: this audit and complete capability matrix.

No model weights, taxonomy values, operational thresholds, held-out research dataset, production data, or deployed environment were modified.

## Sources inspected

- `config/emotion_taxonomy.json`
- `ml_service/trained_emotion_classifier.py`
- `ml_service/goemotions_classifier.py`
- `ml_service/hybrid_emotion_fusion.py`
- `ml_service/semantic_analysis.py`
- `ml_service/unified_ml_api_with_model.py`
- `ml_service/DEDICATED_35_CLASS_STATUS_20261025.md`
- `app/Services/ChatHistoryService.php`
- `app/Http/Controllers/AdminController.php`
- `app/Http/Controllers/StudentController.php`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/reports.blade.php`
- `resources/views/student/partials/insights-content-compact.blade.php`
- `research/phase3/qa_frontend_emotion_accuracy/frontend_emotion_accuracy_results.json`
- `research/phase3/qa_frontend_emotion_accuracy/emotion_coverage_report.csv`
- `research/phase3/qa_frontend_emotion_accuracy/language_discrepancy_report.csv`
- `research/phase3/qa_frontend_emotion_accuracy/hybrid_contribution_report.json`
