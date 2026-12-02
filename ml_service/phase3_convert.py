"""Convert independently completed Phase 3 sheets to reviewed evaluator JSONL.

All candidate rows must be reviewed; this tool never uses generation metadata.
Approval fields are human assertions and are not proof of authorization.
"""
import argparse
import csv
import json
from pathlib import Path

from phase3_dataset import quality
from scientific_dataset import ROOT, validate

KEYS = {x['key'] for x in json.loads((ROOT / 'config/emotion_taxonomy.json').read_text(encoding='utf-8'))['emotions']}


def read_csv(path):
    with Path(path).open(encoding='utf-8-sig', newline='') as handle:
        return list(csv.DictReader(handle))


def keyed(rows, name):
    result = {}
    for row in rows:
        key = (row.get('sample_id') or '').strip()
        if not key or key in result:
            raise ValueError(f'{name}: missing or duplicate sample ID')
        result[key] = row
    return result


def labels(primary, secondary, name):
    primary = (primary or '').strip()
    parts = [x.strip() for x in (secondary or '').split(';') if x.strip()]
    values = [primary] + parts
    if not primary or any(x not in KEYS for x in values) or len(values) != len(set(values)):
        raise ValueError(f'{name}: missing, invalid or duplicate emotion label')
    if 'neutral' in values and len(values) > 1:
        raise ValueError(f'{name}: neutral cannot be combined with emotions')
    return values


def convert(candidates, reviewer_sheets, adjudications):
    if len(reviewer_sheets) < 2:
        raise ValueError('At least two independent reviewer sheets are required')
    if quality(candidates)['issues']:
        raise ValueError('Candidate quality checks failed')
    source = keyed(candidates, 'candidates')
    final = keyed(adjudications, 'adjudication')
    reviews = [keyed(sheet, 'reviewer sheet') for sheet in reviewer_sheets]
    if not source or set(final) != set(source) or any(set(sheet) != set(source) for sheet in reviews):
        raise ValueError('Candidate, reviewer and adjudication sample IDs must match exactly')
    rows, identities = [], []
    for sheet in reviews:
        ids = {str(r.get('annotator_id') or '').strip() for r in sheet.values()}
        if len(ids) != 1 or '' in ids:
            raise ValueError('Each sheet must have one nonempty reviewer identity')
        identities.append(ids.pop())
    if len(set(identities)) != len(identities):
        raise ValueError('Reviewer identities must be independent and distinct')
    for ident, item in source.items():
        annotations = []
        for sheet, reviewer_id in zip(reviews, identities):
            row = sheet[ident]
            for field in ('text', 'language', 'data_origin', 'authorization_reference', 'split'):
                if (row.get(field) or '') != (item.get(field) or ''):
                    raise ValueError(f'{ident}: reviewer field {field} changed')
            if (row.get('review_status') or '').strip().lower() != 'completed':
                raise ValueError(f'{ident}: incomplete annotation')
            if (row.get('ambiguity_indicator') or '').strip().lower() not in {'yes', 'no'}:
                raise ValueError(f'{ident}: ambiguity must be yes or no')
            if (row.get('flag') or '').strip().lower() not in {'', 'no'}:
                raise ValueError(f'{ident}: flagged sample requires separate review')
            selected = labels(row.get('primary_emotion'), row.get('secondary_emotions'), ident)
            if not (row.get('annotation_confidence') or '').strip():
                raise ValueError(f'{ident}: annotation confidence required')
            annotations.append({'annotator_id': reviewer_id, 'origin': 'human', 'primary': selected[0], 'labels': selected,
                                'confidence': row['annotation_confidence'], 'ambiguous': row['ambiguity_indicator'].strip().lower() == 'yes', 'notes': row.get('reviewer_notes', '')})
        decision = final[ident]
        if (decision.get('review_status') or '').strip().lower() != 'approved' or not (decision.get('adjudicator_id') or '').strip():
            raise ValueError(f'{ident}: adjudicator approval required')
        if (decision.get('disagreement_resolved') or '').strip().lower() != 'yes':
            raise ValueError(f'{ident}: unresolved review or disagreement')
        resolved = labels(decision.get('final_primary'), decision.get('final_secondary'), ident)
        if len({tuple(sorted(a['labels'])) for a in annotations}) > 1 and not (decision.get('adjudication_notes') or '').strip():
            raise ValueError(f'{ident}: disagreement requires adjudication rationale')
        rows.append({'sample_id': ident, 'text': item['text'], 'language': item['language'], 'split': item['split'], 'group_id': item['group_id'],
                     'data_origin': item['data_origin'], 'authorization_reference': item.get('authorization_reference', ''),
                     'annotations': annotations, 'final_reviewed_labels': resolved, 'reviewer_approved': True,
                     'reviewer_id': decision['adjudicator_id'].strip(), 'adjudication_notes': decision.get('adjudication_notes', '')})
    result = validate(rows, KEYS)
    if not result['valid']:
        raise ValueError('Evaluator schema validation failed: ' + ', '.join(x['issue'] if 'issue' in x else x['code'] for x in result['issues']))
    return rows


def main():
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument('--candidates', type=Path, required=True)
    p.add_argument('--reviewers', type=Path, nargs='+', required=True)
    p.add_argument('--adjudication', type=Path, required=True)
    p.add_argument('--output', type=Path, required=True)
    a = p.parse_args()
    result = convert(read_csv(a.candidates), [read_csv(path) for path in a.reviewers], read_csv(a.adjudication))
    with a.output.open('x', encoding='utf-8') as handle:
        for row in result:
            handle.write(json.dumps(row, ensure_ascii=False) + '\n')
    print(f'Exported {len(result)} reviewed records; verify institutional authorization and evaluator --synthetic usage independently.')


if __name__ == '__main__':
    main()
