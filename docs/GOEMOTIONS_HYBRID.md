# MAGIREM GoEmotions hybrid classifier

This change adds an optional local GoEmotions multilabel signal alongside the existing six-class classifier. It is additive: the trained six-class model, safety pipeline, Ollama/Gemini response path, conversation history, and existing taxonomy remain intact.

## Architecture

1. `ml_service/goemotions_classifier.py` lazy-loads the original `SamLowe/roberta-base-go_emotions` Transformers checkpoint or the official INT8 ONNX export and applies independent sigmoid scores to all 28 labels.
2. `ml_service/hybrid_emotion_fusion.py` keeps the six-class result and GoEmotions result separate, maps only defensible labels to the MAGIREM taxonomy, and retains unsupported labels as `goemotions:<label>`.
3. `ml_service/unified_ml_api_with_model.py` exposes `goemotions` and `hybrid_emotion` metadata from `/analyze` and `/chat`. Safety decisions remain independent.
4. `ChatHistoryService` stores bounded model metadata in additive columns on `emotional_entries`.
5. Admin Reports uses only consented entries and reports primary emotion mix, label occurrences, source counts, average inference latency, failures, and disagreement counts. A multilabel entry may count once for each distinct label; percentages use classified messages as the denominator and may therefore exceed 100% in total.
6. `ChatHistoryService` normalizes confidence values from either the Laravel decimal form or Flask percentage form before writing the legacy 0–100 database column.

## Labels and mapping

The verified model mapping is in the `goemotions` registry inside `config/emotion_taxonomy.json`, which is the single source used by Flask classification and the existing MAGIREM taxonomy. The 28 labels are preserved exactly. Only labels with a defensible MAGIREM equivalent are mapped; `nervousness`, for example, remains an extended label and is not silently merged into `anxiety`. The original six-class label is still the backward-compatible `detected_emotion` field.

Model sources: [`SamLowe/roberta-base-go_emotions`](https://huggingface.co/SamLowe/roberta-base-go_emotions) and its official [`roberta-base-go_emotions-onnx`](https://huggingface.co/SamLowe/roberta-base-go_emotions-onnx) export, both MIT licensed. The model card describes multilabel outputs and independent probability thresholds. It is trained on English Reddit data, so Filipino and Taglish outputs are retained as experimental signals and never override the existing classifier unless the language is English and the explicit hybrid gate passes.

The local validation used the quantized ONNX file (`125,397,543` bytes, SHA-256 `0C1981C5B479674747911C8E2228F0C4EC90BF47BF66E830F7D4FC62BE082958`) at revision `90ee0c1c4796d370e68968687b8ba51fc11224f4`. The standard Transformers revision `d75048347613a25d77de8cf6412eaae9fa7b26be` remained incomplete locally, so it was not used for inference.

## Local setup

Install the existing ML requirements, then download the model once while online:

```powershell
python -m pip install -r ml_service/requirements.txt
$env:GOEMOTIONS_ENABLED='true'
$env:GOEMOTIONS_SHADOW_MODE='true'
$env:GOEMOTIONS_LOCAL_FILES_ONLY='false'
python -c "from ml_service.goemotions_classifier import classify_goemotions; print(classify_goemotions('I feel sad and nervous'))"
```

For the validated local INT8 path, install `onnxruntime`, download `onnx/model_quantized.onnx`, place `config.json` and the tokenizer files beside it, then set:

```powershell
$env:GOEMOTIONS_ENABLED='true'
$env:GOEMOTIONS_SHADOW_MODE='false'
$env:HYBRID_EMOTION_FUSION_ENABLED='true'
$env:GOEMOTIONS_BACKEND='onnx'
$env:GOEMOTIONS_LOCAL_FILES_ONLY='true'
$env:GOEMOTIONS_ONNX_MODEL_PATH='C:\path\to\model_quantized.onnx'
$env:GOEMOTIONS_TOKENIZER_PATH='C:\path\to\goemotions-tokenizer'
```

For a local pilot after inspecting shadow results:

```powershell
$env:GOEMOTIONS_ENABLED='true'
$env:GOEMOTIONS_SHADOW_MODE='false'
$env:HYBRID_EMOTION_FUSION_ENABLED='true'
python ml_service/unified_ml_api_with_model.py
```

The default `.env.example` values keep both gates off. The model is loaded once per Flask process. `GOEMOTIONS_LOCAL_FILES_ONLY=true` makes missing weights fail closed without a network request.

## Rollback

Set `GOEMOTIONS_ENABLED=false`, `GOEMOTIONS_SHADOW_MODE=false`, and `HYBRID_EMOTION_FUSION_ENABLED=false`, then restart Flask. Existing six-class fields and historical rows remain usable. The migration is reversible with `php artisan migrate:rollback --step=1` in a local database after confirming no newer migration depends on these columns.

## Validation status

- Python unit tests cover the 28-label mapping, disabled fallback, duplicate label removal, independent scores, and conservative nervousness handling.
- Laravel feature test covers bounded additive persistence and confirms `detected_emotion` remains unchanged.
- Existing six-class `/analyze` path returns successfully with GoEmotions disabled.
- The official INT8 ONNX model loaded and produced real predictions for English, Filipino, and Taglish messages. Observed GoEmotions inference was about 13.8 seconds on the first cold process and 12.9–21.5 ms for warm calls on this workstation; these are operational observations, not accuracy claims.
- Sample local results: English `nervousness` (0.584) was retained as an extended secondary cue beside the base `anxiety`; Filipino and Taglish results remained experimental and did not override the multilingual base model.
- A local Flask → Laravel persistence run stored the real `goemotions_status`, labels, hybrid primary/secondary metadata, and normalized `57.72` confidence in `emotional_entries`; the synthetic row and account were deleted after verification.
- Admin analytics tests confirm consent filtering, small-group suppression, source/date filtering, primary-mix reporting, and distinct multilabel occurrences.
- The standard Transformers weight download remained incomplete; no GoEmotions accuracy, precision, recall, or F1 claim is made without a labeled MAGIREM evaluation set.
