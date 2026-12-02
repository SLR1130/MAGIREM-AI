# MAGIREM hybrid emotion architecture and local readiness

Status: local validation only on `codex/goemotions-hybrid-local` (2026-11-26). No production database or `magiremai.online` deployment was used.

## Architecture

```text
student message
  -> Laravel consent/ownership and safety gates
  -> existing multilingual six-class model (primary routing)
  -> local GoEmotions ONNX multilabel signal (auxiliary)
  -> conservative hybrid fusion
  -> Gemini response provider, or explicit safe fallback when unavailable
  -> additive persistence on emotional_entries
  -> consent-filtered Admin Reports and student-owned Insights
```

GoEmotions labels can enrich tone and secondary cues in the response prompt. They do not make a diagnosis, replace crisis/referral logic, or override the multilingual model for Filipino/Taglish. An override is possible only for an English request, a mapped supported label, and the existing low-confidence gate.

## Taxonomy registry

`config/emotion_taxonomy.json` is the single registry consumed by Laravel and Python. It retains the original 35 MAGIREM keys and eight categories, and now includes `registry` metadata for every key:

- stable identifier and display name;
- operational, non-clinical definition;
- source (`six_class_model`, `goemotions`, `semantic_layer`, or `heuristic`);
- canonical mapping and `direct` / `mapped` / `derived` status;
- chart color;
- supported languages and limitations.

The six-class labels remain directly routable. GoEmotions has 28 official labels; only defensible mappings become canonical labels, while unsupported labels remain `goemotions:<label>` extended cues. Derived MAGIREM categories are explicitly marked derived rather than presented as direct model predictions.

## Model card and assets

- Existing primary: MAGIREM multilingual six-class DistilRoBERTa checkpoint, local deployable copy, labels `sadness`, `joy`, `anxiety`, `anger`, `neutral`, `grief`.
- Auxiliary: [`SamLowe/roberta-base-go_emotions`](https://huggingface.co/SamLowe/roberta-base-go_emotions), official [`roberta-base-go_emotions-onnx`](https://huggingface.co/SamLowe/roberta-base_go_emotions-onnx) export.
- Dataset reference: Demszky et al. (2020), [GoEmotions: A Dataset of Fine-Grained Emotions](https://doi.org/10.18653/v1/2020.acl-main.372).
- GoEmotions revision: `d75048347613a25d77de8cf6412eaae9fa7b26be`.
- ONNX revision: `90ee0c1c4796d370e68968687b8ba51fc11224f4`.
- Validated local file: `model_quantized.onnx`, 125,397,543 bytes.
- SHA-256: `0C1981C5B479674747911C8E2228F0C4EC90BF47BF66E830F7D4FC62BE082958`.
- License: MIT as stated by the model cards.
- `GOEMOTIONS_LOCAL_FILES_ONLY=true` prevents startup downloads.

## Response and privacy behavior

Laravel remains the authorization and safety boundary. Student Insights only reads the authenticated student’s own entries. Admin Dashboard and Reports use the existing consent scope, exclude Gemma shadow records unless explicitly enabled, deduplicate multilabel occurrences per entry, and suppress groups below `privacy.analytics_min_group_size`. Student-facing hybrid cues are labeled “Possible additional cues” and contain no numeric confidence.

## Local benchmark

Measured on this workstation with CPU-only local inference; values are operational observations, not accuracy claims.

| Path | Startup / first inference | Warm inference | RSS increase |
| --- | ---: | ---: | ---: |
| Existing six-class model | 1,412.73 ms load; first 137.42 ms | 101.71 ms mean over 5 | +369.75 MB |
| GoEmotions INT8 ONNX | 14,319.42 ms first local request | 10.71 ms mean over 5 (12.36 ms max) | +575.54 MB |

One real three-language ONNX run measured 14,119.40 ms total: English first inference 14,084.41 ms, Filipino 17.60 ms, Taglish 15.79 ms. The first call includes tokenizer/session initialization; keep the Flask process warm for normal operation.

## Evaluation framework

`ml_service/evaluate_hybrid_emotions.py` accepts reviewer-labelled JSONL rows:

```json
{"text":"I feel sad","language":"english","labels":["sadness"],"canonical_labels":["sadness"],"base_label":"sadness","base_confidence":0.81}
```

Run only with a properly labeled dataset:

```powershell
python ml_service/evaluate_hybrid_emotions.py `
  --dataset C:\path\to\reviewer-labelled.jsonl `
  --output storage\app\hybrid-evaluation.json
```

The report separates direct GoEmotions metrics from taxonomy-mapping metrics and includes precision, recall, macro/micro F1, per-label F1, Hamming loss, language slices, startup/warm latency, fusion overhead, RSS when `psutil` is available, model disagreement, and fallback frequency. Missing reviewer labels produce `not_available`; the script never manufactures scores.

The reproducible Python environment pins `nltk==3.9.2` and `vaderSentiment==3.3.2`. NLTK's VADER lexicon is data, not a pip package; install it once in the chosen local data directory before running the legacy tests:

```powershell
python -m nltk.downloader -d "$env:USERPROFILE\nltk_data" vader_lexicon
```

## Regression verification

The final local QA evidence is consolidated in [`docs/LOCAL_QA_READINESS_2026-11-26.md`](LOCAL_QA_READINESS_2026-11-26.md).

- Laravel full suite with the repository OpenSSL fixture: **448 passed, 3 skipped, 4,101 assertions**.
- Python `unittest` discovery: **176 passed, 1 skipped**; emotion-specific suite: **69 passed**; GoEmotions/evaluator/35-label targeted suite: **15 passed**.
- Account verification/presence: **42 passed, 572 assertions**; student header/support: **24 passed, 243 assertions**; taxonomy/persistence: **7 passed, 243 assertions**.
- Browser component checks passed for the tested mobile/desktop layouts, touch interactions, PWA intro, community editor, counselor messages, and student profile.
- Local `/analyze` and `/chat` calls returned hybrid metadata and safe fallback behavior when Gemini credentials were absent.

The two legacy NLTK import failures were resolved by pinning `nltk==3.9.2` and `vaderSentiment==3.3.2`, plus documenting the VADER lexicon data setup. No accuracy claim is made without a reviewer-labelled MAGIREM dataset.

## Production readiness checklist

- [x] Model files pinned, hashed, and loaded locally without network startup.
- [x] Feature flags and ONNX paths documented; `.env.example` defaults remain disabled.
- [x] Secrets stay in environment configuration and are not logged or committed.
- [x] Existing model remains primary for multilingual text.
- [x] Safety and counselor-referral paths remain independent.
- [x] Consent, ownership, role access, deduplication, and small-group suppression verified.
- [ ] Collect and review an independently labeled MAGIREM English/Filipino/Taglish dataset before making accuracy claims.
- [x] Install and pin the legacy Python test/runtime dependencies (`nltk==3.9.2`, `vaderSentiment==3.3.2`) and document the VADER lexicon setup.
- [ ] Re-measure RSS and cold-start behavior on the target production instance before enabling hybrid inference for all traffic.
- [ ] Run migration and deployment review against a production backup/change window; none was performed here.

## Rollback

For local Flask only:

```powershell
$env:GOEMOTIONS_ENABLED='false'
$env:GOEMOTIONS_SHADOW_MODE='false'
$env:HYBRID_EMOTION_FUSION_ENABLED='false'
```

Restart Flask after changing the flags. Existing six-class fields remain usable. The additive migration can be rolled back only in the local database after checking that no later migration depends on its columns:

```powershell
php artisan migrate:rollback --step=1
```

No production rollback or production deployment was executed.
