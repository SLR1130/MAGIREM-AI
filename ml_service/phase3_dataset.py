"""Prepare blinded reviewer sheets and check candidate leakage; never assign labels."""
import argparse
import csv
import difflib
import json
import random
import re
from collections import Counter
from pathlib import Path

REVIEW_FIELDS = ['sample_id', 'text', 'language', 'data_origin', 'authorization_reference', 'split', 'annotator_id', 'primary_emotion', 'secondary_emotions', 'annotation_confidence', 'ambiguity_indicator', 'reviewer_notes', 'flag', 'review_status']


def quality(rows, similarity=0.90):
    issues = []
    seen, groups = {}, {}
    for i, row in enumerate(rows):
        ident = row.get('sample_id', '')
        if not ident or ident in seen:
            issues.append({'sample_id': ident, 'issue': 'missing_or_duplicate_id'})
        seen[ident] = True
        if row.get('language') not in {'english', 'filipino', 'taglish'}:
            issues.append({'sample_id': ident, 'issue': 'invalid_language'})
        if row.get('split') not in {'train', 'validation', 'test'}:
            issues.append({'sample_id': ident, 'issue': 'invalid_split'})
        if row.get('data_origin') not in {'synthetic_ai_generated', 'authentic_authorized'}:
            issues.append({'sample_id': ident, 'issue': 'invalid_or_missing_provenance'})
        if row.get('data_origin') == 'authentic_authorized' and not row.get('authorization_reference', '').strip():
            issues.append({'sample_id': ident, 'issue': 'missing_authorization_reference'})
        group = row.get('group_id', '').strip()
        if not group:
            issues.append({'sample_id': ident, 'issue': 'missing_group_id'})
        elif group in groups and groups[group] != row.get('split'):
            issues.append({'sample_id': ident, 'issue': 'group_split_leakage'})
        groups[group] = row.get('split')
        text = re.sub(r'\s+', ' ', row.get('text', '').strip().casefold())
        if not text:
            issues.append({'sample_id': ident, 'issue': 'missing_text'})
            continue
        for previous in rows[:i]:
            other = re.sub(r'\s+', ' ', previous.get('text', '').strip().casefold())
            if other and (text == other or difflib.SequenceMatcher(None, text, other).ratio() >= similarity):
                issues.append({'sample_id': ident, 'other_sample_id': previous.get('sample_id'), 'issue': 'duplicate' if text == other else 'near_duplicate', 'cross_split': row.get('split') != previous.get('split')})
    return {'records': len(rows), 'language_counts': dict(Counter(r.get('language') for r in rows)), 'split_counts': dict(Counter(r.get('split') for r in rows)), 'issues': issues, 'note': 'Similarity checks are heuristic; human review must detect translations, paraphrases and inaccessible training-data leakage.'}


def write_reviewers(rows, directory, seed=20261126):
    directory = Path(directory)
    ordered = list(rows)
    random.Random(seed).shuffle(ordered)
    for filename in ['annotation_template.csv', 'annotation_reviewer_1.csv', 'annotation_reviewer_2.csv', 'annotation_reviewer_3.csv']:
        path = directory / filename
        if path.exists():
            raise FileExistsError(f'Refusing to overwrite existing reviewer work: {path}')
    for filename in ['annotation_template.csv', 'annotation_reviewer_1.csv', 'annotation_reviewer_2.csv', 'annotation_reviewer_3.csv']:
        with (directory / filename).open('x', encoding='utf-8-sig', newline='') as handle:
            writer = csv.DictWriter(handle, fieldnames=REVIEW_FIELDS, extrasaction='ignore')
            writer.writeheader()
            for row in ordered:
                writer.writerow({k: row.get(k, '') if k in {'sample_id', 'text', 'language', 'data_origin', 'authorization_reference', 'split'} else '' for k in REVIEW_FIELDS})


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('candidates', type=Path)
    parser.add_argument('--create-reviewers', action='store_true')
    parser.add_argument('--seed', type=int, default=20261126)
    args = parser.parse_args()
    with args.candidates.open(encoding='utf-8-sig', newline='') as handle:
        rows = list(csv.DictReader(handle))
    result = quality(rows)
    print(json.dumps(result, indent=2, ensure_ascii=False))
    if args.create_reviewers:
        if result['issues']:
            raise SystemExit('Resolve candidate QC findings before creating reviewer files')
        write_reviewers(rows, args.candidates.parent, args.seed)
    return 1 if result['issues'] else 0


if __name__ == '__main__':
    raise SystemExit(main())
