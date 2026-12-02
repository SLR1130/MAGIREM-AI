"""Evaluate local emotion models without inventing an accuracy dataset.

Dataset JSONL rows must be reviewer-labelled and contain at least:

    {"text": "...", "language": "english", "labels": ["sadness"]}

Optional fields:

* ``canonical_labels``: reviewer-labelled MAGIREM taxonomy keys for the
  separate mapping evaluation.
* ``base_label`` and ``base_confidence``: an independently produced six-class
  prediction for disagreement reporting.

The script never creates labels, treats synthetic rows as evidence, or sends
text to a remote service. It reports ``not_available`` for metrics whose
required labels were not supplied.
"""

from __future__ import annotations

import argparse
import json
import math
import os
import statistics
import sys
import time
from pathlib import Path
from typing import Any, Iterable


ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(Path(__file__).resolve().parent))

SUPPORTED_LANGUAGES = {"english", "filipino", "taglish"}


def _percentile(values: list[float], percentile: float) -> float | None:
    if not values:
        return None
    ordered = sorted(values)
    if len(ordered) == 1:
        return round(ordered[0], 3)
    position = (len(ordered) - 1) * percentile
    lower = math.floor(position)
    upper = math.ceil(position)
    if lower == upper:
        return round(ordered[lower], 3)
    value = ordered[lower] + (ordered[upper] - ordered[lower]) * (position - lower)
    return round(value, 3)


def _safe_labels(value: Any, field: str, row_number: int) -> list[str]:
    if not isinstance(value, list) or any(not isinstance(item, str) or not item.strip() for item in value):
        raise ValueError(f"row {row_number}: {field} must be a list of non-empty strings")
    return list(dict.fromkeys(item.strip() for item in value))


def load_rows(path: Path, model_labels: set[str]) -> list[dict[str, Any]]:
    if not path.is_file():
        raise FileNotFoundError(f"dataset not found: {path}")
    rows: list[dict[str, Any]] = []
    with path.open("r", encoding="utf-8") as handle:
        for row_number, raw in enumerate(handle, 1):
            if not raw.strip():
                continue
            try:
                row = json.loads(raw)
            except json.JSONDecodeError as exc:
                raise ValueError(f"row {row_number}: invalid JSON ({exc})") from exc
            if not isinstance(row, dict) or not isinstance(row.get("text"), str) or not row["text"].strip():
                raise ValueError(f"row {row_number}: text is required")
            language = str(row.get("language", "")).strip().lower()
            if language not in SUPPORTED_LANGUAGES:
                raise ValueError(f"row {row_number}: language must be one of {sorted(SUPPORTED_LANGUAGES)}")
            labels = _safe_labels(row.get("labels"), "labels", row_number)
            unknown = sorted(set(labels) - model_labels)
            if unknown:
                raise ValueError(f"row {row_number}: labels are not official GoEmotions labels: {unknown}")
            canonical = row.get("canonical_labels")
            if canonical is not None:
                row["canonical_labels"] = _safe_labels(canonical, "canonical_labels", row_number)
            row["labels"] = labels
            row["language"] = language
            rows.append(row)
    return rows


def multilabel_metrics(rows: list[dict[str, Any]], predictions: list[list[str]], labels: list[str], truth_field: str = "labels") -> dict[str, Any]:
    if not rows:
        return {"status": "not_available", "reason": "no_labeled_rows"}
    if len(rows) != len(predictions) or not labels or len(set(labels)) != len(labels):
        raise ValueError("predictions must match rows and labels must be nonempty and unique")
    label_set = set(labels)
    counts = {label: {"tp": 0, "fp": 0, "fn": 0, "tn": 0, "support": 0} for label in labels}
    exact = 0
    for row, predicted in zip(rows, predictions):
        truth = set(row.get(truth_field) or [])
        predicted_set = set(predicted)
        if (truth | predicted_set) - label_set:
            raise ValueError("truth or prediction contains labels outside the declared evaluation universe")
        exact += truth == predicted_set
        for label in labels:
            if label in truth:
                counts[label]["support"] += 1
            if label in truth and label in predicted_set:
                counts[label]["tp"] += 1
            elif label not in truth and label in predicted_set:
                counts[label]["fp"] += 1
            elif label in truth and label not in predicted_set:
                counts[label]["fn"] += 1
            else:
                counts[label]["tn"] += 1

    per_label: dict[str, dict[str, Any]] = {}
    total_tp = total_fp = total_fn = 0
    for label, values in counts.items():
        tp, fp, fn = values["tp"], values["fp"], values["fn"]
        precision = tp / (tp + fp) if tp + fp else 0.0
        recall = tp / (tp + fn) if tp + fn else 0.0
        f1 = 2 * precision * recall / (precision + recall) if precision + recall else 0.0
        per_label[label] = {
            **values,
            "precision": round(precision, 6),
            "recall": round(recall, 6),
            "f1": round(f1, 6),
        }
        total_tp += tp
        total_fp += fp
        total_fn += fn

    micro_precision = total_tp / (total_tp + total_fp) if total_tp + total_fp else 0.0
    micro_recall = total_tp / (total_tp + total_fn) if total_tp + total_fn else 0.0
    micro_f1 = 2 * micro_precision * micro_recall / (micro_precision + micro_recall) if micro_precision + micro_recall else 0.0
    hamming_loss = (total_fp + total_fn) / (len(rows) * len(labels)) if labels else 0.0
    return {
        "status": "ok",
        "records": len(rows),
        "precision": round(micro_precision, 6),
        "recall": round(micro_recall, 6),
        "micro_f1": round(micro_f1, 6),
        "macro_f1": round(statistics.mean(value["f1"] for value in per_label.values()), 6),
        "weighted_f1": round(sum((2 * value["tp"] / (2 * value["tp"] + value["fp"] + value["fn"]) if 2 * value["tp"] + value["fp"] + value["fn"] else 0) * value["support"] for value in counts.values()) / sum(value["support"] for value in counts.values()), 6) if sum(value["support"] for value in counts.values()) else None,
        "exact_match_ratio": round(exact / len(rows), 6),
        "accuracy_definition": "subset accuracy (exact multilabel match)",
        "accuracy": round(exact / len(rows), 6),
        "hamming_loss": round(hamming_loss, 6),
        "per_label": per_label,
    }


def _memory_rss_mb() -> float | None:
    try:
        import psutil

        return round(psutil.Process().memory_info().rss / (1024 * 1024), 2)
    except Exception:
        return None


def evaluate(path: Path, *, max_records: int | None = None, warmup: int = 0) -> dict[str, Any]:
    from goemotions_classifier import _load_mapping, classify_goemotions, reset_classifier_for_tests
    from hybrid_emotion_fusion import fuse_emotions
    from emotion_taxonomy import load_taxonomy

    mapping = _load_mapping()
    official_labels = list(mapping["labels"])
    rows = load_rows(path, set(official_labels))
    taxonomy_keys = {str(item.get("key")) for item in load_taxonomy().get("emotions", []) if item.get("key")}
    for row_number, row in enumerate(rows, 1):
        unknown_canonical = sorted(set(row.get("canonical_labels") or []) - taxonomy_keys)
        if unknown_canonical:
            raise ValueError(f"row {row_number}: canonical_labels are not MAGIREM taxonomy keys: {unknown_canonical}")
    if max_records is not None:
        rows = rows[:max_records]
    if not rows:
        raise ValueError("dataset contains no rows")

    for _ in range(max(0, warmup)):
        classify_goemotions("warmup", "english")

    rss_before = _memory_rss_mb()
    startup_started = time.perf_counter()
    first = classify_goemotions(rows[0]["text"], rows[0]["language"])
    startup_ms = (time.perf_counter() - startup_started) * 1000
    predictions = [list(first.get("labels") or [])]
    result_rows = [first]
    direct_latencies = [float(first.get("inference_time_ms") or startup_ms)]
    fusion_latencies: list[float] = []
    fallback_count = 0 if first.get("status") == "ok" else 1
    disagreements = 0
    disagreement_denominator = 0

    for row in rows[1:]:
        started = time.perf_counter()
        result = classify_goemotions(row["text"], row["language"])
        elapsed = (time.perf_counter() - started) * 1000
        result_rows.append(result)
        predictions.append(list(result.get("labels") or []))
        direct_latencies.append(float(result.get("inference_time_ms") or elapsed))
        if result.get("status") != "ok":
            fallback_count += 1

    for row, result in zip(rows, result_rows):
        base_label = row.get("base_label")
        if not isinstance(base_label, str) or not base_label.strip():
            continue
        disagreement_denominator += 1
        started = time.perf_counter()
        fused = fuse_emotions(
            {"emotion": base_label, "confidence": row.get("base_confidence", 0.0), "source": "provided_base_prediction"},
            result,
            language=row["language"],
        )
        fusion_latencies.append((time.perf_counter() - started) * 1000)
        if fused.get("disagreement"):
            disagreements += 1

    direct = multilabel_metrics(rows, predictions, official_labels)
    mapping_rows = [row for row in rows if isinstance(row.get("canonical_labels"), list)]
    mapping_predictions = []
    if mapping_rows:
        canonical_map = mapping.get("canonical_map") or {}
        # Keep prediction/row pairing stable when only some rows carry
        # canonical labels.
        mapping_predictions = []
        for row, result in zip(rows, result_rows):
            if isinstance(row.get("canonical_labels"), list):
                mapping_predictions.append(list(dict.fromkeys(canonical_map[label] for label in result.get("labels", []) if canonical_map.get(label))))
    mapping_labels = sorted(taxonomy_keys)
    mapping_metrics = multilabel_metrics(mapping_rows, mapping_predictions, mapping_labels, truth_field="canonical_labels") if mapping_rows and mapping_labels else {
        "status": "not_available",
        "reason": "rows need canonical_labels for a separate mapping evaluation",
    }

    by_language = {}
    for language in sorted(SUPPORTED_LANGUAGES):
        indexes = [index for index, row in enumerate(rows) if row["language"] == language]
        if indexes:
            by_language[language] = multilabel_metrics([rows[index] for index in indexes], [predictions[index] for index in indexes], official_labels)

    rss_after = _memory_rss_mb()
    reset_classifier_for_tests()
    return {
        "schema": "magirem-hybrid-emotion-evaluation-v1",
        "dataset": str(path),
        "records": len(rows),
        "languages": sorted({row["language"] for row in rows}),
        "model": {
            "name": mapping.get("model"),
            "version": mapping.get("version"),
            "backend": os.getenv("GOEMOTIONS_BACKEND", "transformers"),
            "local_files_only": os.getenv("GOEMOTIONS_LOCAL_FILES_ONLY", "false"),
        },
        "direct_model_metrics": direct,
        "taxonomy_mapping_metrics": mapping_metrics,
        "by_language": by_language,
        "performance": {
            "startup_first_inference_ms": round(startup_ms, 3),
            "average_inference_ms": round(statistics.mean(direct_latencies), 3),
            "p50_inference_ms": _percentile(direct_latencies, 0.50),
            "p95_inference_ms": _percentile(direct_latencies, 0.95),
            "average_fusion_ms": round(statistics.mean(fusion_latencies), 3) if fusion_latencies else None,
            "memory_rss_before_mb": rss_before,
            "memory_rss_after_mb": rss_after,
            "memory_measurement_status": "ok" if rss_after is not None else "not_available_psutil_missing",
        },
        "operational": {
            "fallback_frequency": round(fallback_count / len(rows), 6),
            "fallback_count": fallback_count,
            "model_disagreement_frequency": round(disagreements / disagreement_denominator, 6) if disagreement_denominator else None,
            "model_disagreement_count": disagreements,
            "model_disagreement_denominator": disagreement_denominator,
            "disagreement_status": "ok" if disagreement_denominator else "not_available_base_predictions_missing",
        },
        "limitations": [
            "Metrics are evidence only when the input JSONL contains independently reviewed labels.",
            "GoEmotions is English-trained; Filipino and Taglish rows must be interpreted as separate language slices.",
            "Taxonomy mapping metrics measure label mapping, not psychological validity.",
        ],
    }


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--dataset", required=True, type=Path, help="Reviewer-labelled JSONL dataset")
    parser.add_argument("--output", type=Path, help="Optional JSON report output path")
    parser.add_argument("--max-records", type=int, default=None)
    parser.add_argument("--warmup", type=int, default=0)
    args = parser.parse_args()
    report = evaluate(args.dataset, max_records=args.max_records, warmup=args.warmup)
    serialized = json.dumps(report, ensure_ascii=False, indent=2)
    if args.output:
        args.output.parent.mkdir(parents=True, exist_ok=True)
        args.output.write_text(serialized + "\n", encoding="utf-8")
    print(serialized)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
