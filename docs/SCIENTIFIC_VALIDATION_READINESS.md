# Scientific validation readiness

Functional QA is documented in `LOCAL_QA_READINESS_2026-11-26.md`; it does not establish scientific validity. A consented, independently labeled dataset, approved annotation protocol, adjudication, agreement analysis, frozen held-out split and language-specific scientific evaluation remain outstanding. `evaluate_three_models.py` executes both local models and the existing fusion function, reports language slices, native, shared and canonical scopes, and exports JSON/CSV/Markdown. Unsupported predictions are accounted for explicitly. `scientific_dataset.py` validates reviewed JSONL and computes per-reviewer-pair Cohen kappa and nominal Krippendorff alpha; `scientific_calibration.py` computes validation-only Brier, ECE and threshold curves from supplied scores. Do not assert hybrid improvement without valid independent evaluation.

Local synthetic inference verification on 2026-11-26 loaded both actual models and executed fusion for English, Filipino and Taglish; both non-English cases retained the base prediction. This demonstrates code execution, not predictive validity. The targeted regression run passed 22 tests. `docs/phase2_readiness.{json,csv,md}` contains readiness-only output without scientific metrics.

The comparative runner automatically infers on separately validated validation rows for native six-class and GoEmotions calibration, then reports Brier, equal-width ECE, threshold precision/recall, sample counts and coverage per language. A slice needs at least 20 eligible observations and both positive and negative examples; otherwise it remains pending. Hybrid calibration remains pending because the fusion does not expose a comparable probability and combining incompatible scores would be misleading. Thresholds are descriptive and never update operational settings. JSON, path-keyed CSV and Markdown carry the same underlying report data. Shared-scope rows require independently annotated `shared_labels` exclusively in the declared shared set; out-of-scope predictions are counted as false positives. Native scopes require `six_class_labels` or `goemotions_labels` from human reviewers; missing native annotations are reported unavailable.

```powershell
python ml_service/evaluate_three_models.py --output-prefix docs/phase2_readiness
# With independently reviewed local JSONL, distinct validation/test splits,
# native label annotations, and local ONNX assets already provisioned:
$env:GOEMOTIONS_ENABLED='true'
$env:GOEMOTIONS_BACKEND='onnx'
$env:GOEMOTIONS_LOCAL_FILES_ONLY='true'
$env:GOEMOTIONS_ONNX_MODEL_PATH='C:\path\to\model_quantized.onnx'
$env:GOEMOTIONS_TOKENIZER_PATH='C:\path\to\tokenizer'
$env:HYBRID_EMOTION_FUSION_ENABLED='true'
python ml_service/evaluate_three_models.py --dataset C:\path\reviewed.jsonl --split test --output-prefix C:\path\report
```

Professional forms are in `PROFESSIONAL_EVALUATION_INSTRUMENTS.md`. Consent, ethics approval, professional review, data provenance and split integrity must be independently verified; software checks alone cannot establish them.

```powershell
python ml_service/scientific_dataset.py path/to/reviewed.jsonl --output path/to/agreement.json
python ml_service/scientific_calibration.py path/to/validation_predictions.jsonl --label sadness --output path/to/calibration.json
Push-Location ml_service
python -m unittest test_scientific_dataset test_scientific_calibration test_evaluate_hybrid_emotions test_goemotions_classifier
Pop-Location
```

Rows use `sample_id`, `text`, `language`, `split`, optional `group_id`, `final_reviewed_labels`, `reviewer_approved`, `reviewer_id`, and `annotations` objects with `annotator_id`, `origin` (`human`), `primary`, and `labels`. For native calibration, provide independently reviewed `six_class_labels` and/or `goemotions_labels` on validation rows; the runner obtains scores directly from local models. The separate calibration CLI accepts precomputed `scores`. Review approval is a recorded assertion, not a cryptographic guarantee. Split validation covers the complete dataset before calibration. Supply dataset provenance, ethics approvals and sampling documentation separately; reports do not include source text. Use `--synthetic` for functional fixtures and never treat their output as research evidence.

The accepted operational ML architecture is frozen for this phase: no model replacement, retraining or threshold changes. Human research inputs and professional review remain outstanding. The readiness-only command produces pending status, not fabricated metrics.

The annotation template contains no student records. Synthetic inputs may test code only. Production data, production deployment and model retraining are outside this local phase.

## Final scientific-validation freeze - 2026-11-27

Functional feature development is frozen. The 630-expression candidate package and reviewer workbooks were inspected locally: 630 candidates, 35 intended categories, 18 candidates per category, 210 English, 210 Filipino, 210 Taglish, 210 validation and 420 held-out candidates. Candidate QC returned zero issues. The three full reviewer workbooks contain 630 rows each with blank annotation fields; the coordinator and adjudication files are blank. A structural workbook check passed without relying on generation labels.

The repository records the reviewer-package test result as 4 passed in `research/phase3/reviewer_package/coordinator/QA_REPORT.md`. The current global Python interpreter does not have the optional `openpyxl` package installed, so that test module was not re-run in this pass; a standard-library XLSX inspection independently confirmed the three workbooks' 630 annotation rows and blank annotation cells.

The framework independently supports the original six-class scope, all 28 native GoEmotions labels, hybrid fusion, canonical 35-category mapping, shared-label evaluation, language slices, coverage, per-label metrics, confusion-capable multilabel utilities, agreement, and validation-only calibration. The native scopes require separate reviewer fields (`six_class_labels` and `goemotions_labels`); canonical annotations must not be reused as native GoEmotions ground truth.

Current readiness status is **awaiting independent human annotations**. The final readiness-only export is `docs/scientific_validation_final_2026-11-27.{json,csv,md}`. It intentionally reports pending dataset, agreement, calibration, and scientific metrics. No precision, recall, F1, confusion matrix, Brier score or ECE is claimed.

The local release candidate was rebuilt as `magirem-phase6a-ml:release-local-20261127`. In a network-disabled container, both existing models loaded and performed actual inference, hybrid fusion remained active, all 12 model asset hashes matched, and the measured synthetic benchmark was 23.59 s cold load/first path, 163.26 ms warm hybrid mean, 408.33 ms for four two-worker requests, and 937.87 MiB RSS. These are local functional measurements, not AWS capacity claims. Additive migration and rollback compatibility tests passed. No production access or deployment occurred.

Human participation still required: independent annotation, adjudication, inter-rater agreement review, native GoEmotions reference-label creation, ethics/consent verification, multilingual review, calibration interpretation, and approval of any eventual operational change. Until those steps are complete, the system remains functionally verified but scientifically unvalidated.
