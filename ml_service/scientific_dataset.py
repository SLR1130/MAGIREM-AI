"""Local, text-free validation and agreement summaries for reviewed JSONL data."""
from __future__ import annotations

import argparse
import hashlib
import json
from collections import Counter, defaultdict
from itertools import combinations
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
LANGUAGES = {"english", "filipino", "taglish"}
SPLITS = {"train", "validation", "test"}


def validate(rows, keys):
    issues = []
    seen_ids, texts, groups = set(), {}, {}
    counts = Counter()
    for index, row in enumerate(rows, 1):
        ident = row.get("sample_id")
        if not ident or ident in seen_ids:
            issues.append((index, "missing_or_duplicate_sample_id"))
        seen_ids.add(ident)
        text = row.get("text")
        if not isinstance(text, str) or not text.strip():
            issues.append((index, "missing_text"))
        else:
            digest = hashlib.sha256(" ".join(text.casefold().split()).encode()).hexdigest()
            if digest in texts:
                issues.append((index, "duplicate_text"))
                if texts[digest] != row.get("split"):
                    issues.append((index, "cross_split_text_leakage"))
            texts[digest] = row.get("split")
        split = row.get("split")
        if split not in SPLITS:
            issues.append((index, "invalid_split"))
        group = row.get("group_id")
        if group:
            if group in groups and groups[group] != split:
                issues.append((index, "cross_split_group_leakage"))
            groups[group] = split
        if row.get("language") not in LANGUAGES:
            issues.append((index, "invalid_language"))
        labels = row.get("final_reviewed_labels")
        if not isinstance(labels, list) or not labels:
            issues.append((index, "missing_reviewed_labels"))
        else:
            if any(label not in keys for label in labels):
                issues.append((index, "invalid_label"))
            if "neutral" in labels and len(set(labels)) > 1:
                issues.append((index, "neutral_with_other_labels"))
            counts.update(set(labels) & keys)
        if row.get("reviewer_approved") is not True or not row.get("reviewer_id"):
            issues.append((index, "missing_reviewer_approval"))
        annotations = row.get("annotations")
        if not isinstance(annotations, list) or not annotations:
            issues.append((index, "missing_annotations"))
        else:
            annotators = set()
            for item in annotations:
                if not isinstance(item, dict) or not item.get("annotator_id") or item.get("origin") != "human" or not isinstance(item.get("labels"), list) or not item["labels"] or any(label not in keys for label in item["labels"]):
                    issues.append((index, "incomplete_or_nonhuman_annotation"))
                    continue
                if item["annotator_id"] in annotators:
                    issues.append((index, "duplicate_annotator"))
                annotators.add(item["annotator_id"])
                if "neutral" in item["labels"] and len(set(item["labels"])) > 1:
                    issues.append((index, "annotation_neutral_with_other_labels"))
    return {"records": len(rows), "valid": bool(rows) and not issues, "issues": [{"row": i, "code": code} for i, code in issues], "label_counts": dict(counts), "class_imbalance_note": "Inspect prevalence and rare labels before interpreting scores; no universal cutoff is imposed."}


def kappa(pairs):
    if not pairs:
        return None
    n = len(pairs)
    a, b = Counter(x for x, _ in pairs), Counter(y for _, y in pairs)
    observed = sum(x == y for x, y in pairs) / n
    expected = sum(a[x] * b[x] for x in set(a) | set(b)) / (n * n)
    return (observed - expected) / (1 - expected) if expected < 1 else None


def nominal_alpha(units):
    # Krippendorff nominal alpha: unit-normalized coincidence counts.
    coincidence = Counter()
    for values in units:
        n = len(values)
        if n < 2:
            continue
        for i, a in enumerate(values):
            for j, b in enumerate(values):
                if i != j:
                    coincidence[(a, b)] += 1 / (n - 1)
    total = sum(coincidence.values())
    if total <= 1:
        return None
    margins = Counter()
    for (a, _), count in coincidence.items():
        margins[a] += count
    observed = sum(count for (a, b), count in coincidence.items() if a != b) / total
    expected = sum(a_count * b_count for a, a_count in margins.items() for b, b_count in margins.items() if a != b) / (total * (total - 1))
    return 1 - observed / expected if expected else None


def agreement(rows, keys):
    primary_units, label_units = [], defaultdict(list)
    pairs, label_pairs, disagreements = defaultdict(list), defaultdict(lambda: defaultdict(list)), []
    for row in rows:
        annotations = sorted((a for a in row.get("annotations", []) if a.get("origin") == "human" and a.get("annotator_id")), key=lambda a: a["annotator_id"])
        if len(annotations) < 2:
            continue
        primary = [a.get("primary") for a in annotations if a.get("primary") in keys]
        if len(primary) >= 2:
            primary_units.append(primary)
            if len(annotations) == 2 and len(primary) == 2:
                pairs[tuple(a["annotator_id"] for a in annotations)].append(tuple(primary))
        if len({tuple(sorted(a.get("labels", []))) for a in annotations}) > 1:
            disagreements.append(row.get("sample_id"))
        for key in sorted(keys):
            values = [key in a.get("labels", []) for a in annotations]
            label_units[key].append(values)
            if len(values) == 2:
                label_pairs[key][tuple(a["annotator_id"] for a in annotations)].append(tuple(values))
    pair_results = [{"annotators": list(pair), "units": len(values), "kappa": kappa(values)} for pair, values in sorted(pairs.items())]
    return {"primary_pairwise_kappa": pair_results, "primary_alpha": nominal_alpha(primary_units), "per_emotion": {key: {"pairwise_kappa": [{"annotators": list(pair), "units": len(values), "kappa": kappa(values)} for pair, values in sorted(label_pairs[key].items())], "alpha": nominal_alpha(label_units[key])} for key in sorted(keys)}, "disagreement_sample_ids": disagreements, "note": "Null means insufficient variation or data; missing primary labels are excluded, not guessed."}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("dataset", type=Path)
    parser.add_argument("--output", type=Path)
    args = parser.parse_args()
    keys = {e["key"] for e in json.loads((ROOT / "config/emotion_taxonomy.json").read_text(encoding="utf-8"))["emotions"]}
    rows = [json.loads(line) for line in args.dataset.read_text(encoding="utf-8").splitlines() if line.strip()]
    result = {"validation": validate(rows, keys), "agreement": agreement(rows, keys)}
    output = json.dumps(result, indent=2, ensure_ascii=False)
    if args.output:
        args.output.write_text(output + "\n", encoding="utf-8")
    print(output)
    return 0 if result["validation"]["valid"] else 1


if __name__ == "__main__":
    raise SystemExit(main())
