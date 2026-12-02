"""Analyze held-in validation predictions; never modify operational thresholds."""
import argparse
import json
from pathlib import Path


def calibration(rows, label, thresholds, bins=10):
    if not rows or any(row.get("split") != "validation" for row in rows):
        raise ValueError("calibration requires exclusively validation split rows")
    if not isinstance(bins, int) or bins < 1 or any(not 0 <= t <= 1 for t in thresholds):
        raise ValueError("invalid bins or thresholds")
    scores = []
    for row in rows:
        score = row.get("scores", {}).get(label)
        truth = row.get("final_reviewed_labels")
        if row.get("reviewer_approved") is not True or not row.get("reviewer_id") or not isinstance(truth, list) or score is None or not isinstance(score, (float, int)) or not 0 <= score <= 1:
            raise ValueError("reviewer approval, valid labels and scores are required")
        scores.append((float(score), int(label in truth)))
    brier = sum((p - y) ** 2 for p, y in scores) / len(scores)
    ece = 0.0
    for index in range(bins):
        bucket = [(p, y) for p, y in scores if min(int(p * bins), bins - 1) == index]
        if bucket:
            ece += len(bucket) / len(scores) * abs(sum(p for p, _ in bucket) / len(bucket) - sum(y for _, y in bucket) / len(bucket))
    curve = []
    for threshold in thresholds:
        tp = sum(p >= threshold and y == 1 for p, y in scores)
        fp = sum(p >= threshold and y == 0 for p, y in scores)
        fn = sum(p < threshold and y == 1 for p, y in scores)
        curve.append({"threshold": threshold, "precision": tp / (tp + fp) if tp + fp else None, "recall": tp / (tp + fn) if tp + fn else None, "positive_rate": (tp + fp) / len(scores)})
    return {"records": len(scores), "label": label, "brier": brier, "ece": ece, "bins": bins, "thresholds": curve, "warning": "Validation-only descriptive analysis; raw scores are not assumed calibrated. No production settings changed."}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("dataset", type=Path)
    parser.add_argument("--label", required=True)
    parser.add_argument("--thresholds", default="0.25,0.5,0.75")
    parser.add_argument("--output", type=Path)
    args = parser.parse_args()
    rows = [json.loads(line) for line in args.dataset.read_text(encoding="utf-8").splitlines() if line.strip()]
    result = calibration(rows, args.label, [float(t) for t in args.thresholds.split(",")])
    output = json.dumps(result, indent=2)
    if args.output:
        args.output.write_text(output + "\n", encoding="utf-8")
    print(output)


if __name__ == "__main__":
    main()
