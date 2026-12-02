"""Offline comparative evaluation; scientific results require reviewed local JSONL."""
from __future__ import annotations

import argparse
import csv
import json
import os
import statistics
import time
from collections import Counter
from pathlib import Path

from evaluate_hybrid_emotions import multilabel_metrics
from scientific_dataset import validate, agreement
from scientific_calibration import calibration
from hybrid_emotion_fusion import fuse_emotions, _base_canonical

ROOT = Path(__file__).resolve().parents[1]
TAXONOMY = json.loads((ROOT / 'config/emotion_taxonomy.json').read_text(encoding='utf-8'))
CANONICAL = sorted(e['key'] for e in TAXONOMY['emotions'])
GO = TAXONOMY['goemotions']
BASE = ['sadness', 'joy', 'anxiety', 'anger', 'neutral', 'grief']
SHARED = sorted(set(filter(None, GO['canonical_map'].values())) & {_base_canonical(x) for x in BASE})


def infer(rows):
    from trained_emotion_classifier import get_classifier
    from goemotions_classifier import classify_goemotions
    if os.getenv('GOEMOTIONS_BACKEND') != 'onnx' or os.getenv('GOEMOTIONS_LOCAL_FILES_ONLY', '').lower() != 'true' or os.getenv('GOEMOTIONS_ENABLED', '').lower() != 'true':
        raise ValueError('Set GOEMOTIONS_ENABLED=true, GOEMOTIONS_BACKEND=onnx and GOEMOTIONS_LOCAL_FILES_ONLY=true with local asset paths')
    if os.getenv('HYBRID_EMOTION_FUSION_ENABLED', '').lower() != 'true':
        raise ValueError('Set HYBRID_EMOTION_FUSION_ENABLED=true for production-equivalent fusion')
    model = get_classifier()
    if not model.enabled:
        raise RuntimeError('Six-class model unavailable')
    predictions = []
    for row in rows:
        started = time.perf_counter()
        base = model.predict(row['text'])
        if not base:
            raise RuntimeError('Six-class inference failed; refusing to score a fallback as a model prediction')
        go = classify_goemotions(row['text'], row['language'])
        if go.get('status') != 'ok':
            raise RuntimeError('GoEmotions inference unavailable; refusing to score missing predictions')
        hybrid = fuse_emotions(base, go, language=row['language'])
        predictions.append({'base': base, 'go': go, 'hybrid': hybrid, 'latency_ms': (time.perf_counter()-started)*1000})
    return predictions


def scope_metrics(rows, predicted, labels, field):
    eligible = [(row, pred) for row, pred in zip(rows, predicted) if isinstance(row.get(field), list) and row[field]]
    if not eligible:
        return {'status': 'not_available', 'reason': 'missing_scope_labels', 'coverage': 0}
    unknown_truth = Counter(x for row, _ in eligible for x in row[field] if x not in labels)
    unsupported = Counter(x for _, pred in eligible for x in pred if x not in labels)
    # Keep unknown predictions as an explicit extra class: false positives are never dropped.
    universe = list(labels) + (['__unsupported_prediction__'] if unsupported else [])
    if unknown_truth:
        return {'status': 'not_available', 'reason': 'truth_outside_scope', 'unsupported_truth': dict(unknown_truth), 'unsupported_predictions': dict(unsupported), 'coverage': 0}
    preds = [[x if x in labels else '__unsupported_prediction__' for x in pred] for _, pred in eligible]
    result = multilabel_metrics([r for r, _ in eligible], preds, universe, truth_field=field)
    result.update({'coverage': len(eligible)/len(rows) if rows else 0, 'unsupported_predictions': dict(unsupported)})
    return result


def evaluate(rows, predictions):
    if len(rows) != len(predictions):
        raise ValueError('Prediction/row length mismatch')
    results = {}
    for language in ['combined', 'english', 'filipino', 'taglish']:
        indexes = [i for i, row in enumerate(rows) if language == 'combined' or row['language'] == language]
        subset = [rows[i] for i in indexes]
        outputs = [predictions[i] for i in indexes]
        if not subset:
            results[language] = {'records': 0, 'status': 'not_available'}
            continue
        base = [[_base_canonical(p['base']['emotion']) or '__unsupported_base__'] for p in outputs]
        go = [[GO['canonical_map'].get(x) or 'goemotions:'+x for x in p['go']['labels']] for p in outputs]
        hybrid = [list(dict.fromkeys([p['hybrid']['primary']] + p['hybrid']['canonical_labels'] + p['hybrid']['extended_labels'])) for p in outputs]
        native_base = [[p['base']['emotion']] for p in outputs]
        native_go = [p['go']['labels'] for p in outputs]
        shared_rows = [dict(row, shared_labels=row.get('shared_labels')) for row in subset]
        results[language] = {
            'records': len(subset),
            'native_six_class': scope_metrics(subset, native_base, BASE, 'six_class_labels'),
            'native_goemotions': scope_metrics(subset, native_go, GO['labels'], 'goemotions_labels'),
            'canonical': {name: scope_metrics(subset, pred, CANONICAL, 'final_reviewed_labels') for name, pred in [('six_class',base),('goemotions',go),('hybrid',hybrid)]},
            'shared': {name: scope_metrics(shared_rows, pred, SHARED, 'shared_labels') for name, pred in [('six_class',base),('goemotions',go),('hybrid',hybrid)]},
            'shared_labels': SHARED,
            'disagreements': sum(bool(p['hybrid']['disagreement']) for p in outputs),
            'low_confidence_base_below_0_5': sum(p['base']['confidence'] < .5 for p in outputs),
            'fallbacks': sum(p['go']['status'] != 'ok' for p in outputs),
            'mean_inference_ms': statistics.mean(p['latency_ms'] for p in outputs),
            'limitations': ['GoEmotions is English-trained; non-English output is experimental.', 'Native labels require separate independent human annotations.', 'Unsupported predictions are counted as false positives, not silently discarded.']}
    return results


def calibrate_validation(rows, predictions, minimum=20):
    if len(rows) != len(predictions) or any(r.get('split') != 'validation' for r in rows):
        raise ValueError('Calibration requires paired validation rows only')
    report = {'status': 'pending' if not rows else 'available_with_pending_slices', 'minimum_samples': minimum,
              'method': 'One-vs-rest Brier and equal-width ECE on raw native scores; thresholds are descriptive only.',
              'hybrid': {'status': 'pending', 'reason': 'Fusion does not expose a comparable calibrated probability; base and GoEmotions scores are not combined.'}, 'languages': {}}
    for language in ('combined', 'english', 'filipino', 'taglish'):
        indexes = [i for i, row in enumerate(rows) if language == 'combined' or row['language'] == language]
        section = {}
        for name, labels, field, score_field in (('six_class', BASE, 'six_class_labels', 'probabilities'), ('goemotions', GO['labels'], 'goemotions_labels', 'scores')):
            model = 'base' if name == 'six_class' else 'go'
            eligible = [i for i in indexes if isinstance(rows[i].get(field), list) and rows[i][field]
                        and set(rows[i][field]) <= set(labels) and isinstance(predictions[i][model].get(score_field), dict)]
            model_report = {'records': len(eligible), 'total': len(indexes), 'coverage': len(eligible)/len(indexes) if indexes else None, 'labels': {}}
            for label in labels:
                usable = [i for i in eligible if isinstance(predictions[i][model][score_field].get(label), (int, float)) and 0 <= predictions[i][model][score_field][label] <= 1]
                positives = sum(label in rows[i][field] for i in usable)
                if len(usable) < minimum or not positives or positives == len(usable):
                    model_report['labels'][label] = {'status': 'pending', 'records': len(usable), 'positive_support': positives, 'coverage': len(usable)/len(indexes) if indexes else None, 'reason': 'insufficient samples or class variation'}
                    continue
                inputs = [dict(rows[i], final_reviewed_labels=rows[i][field], scores=predictions[i][model][score_field]) for i in usable]
                result = calibration(inputs, label, [0.25, 0.5, 0.75])
                result.update({'status': 'ok', 'positive_support': positives, 'coverage': len(usable)/len(indexes)})
                model_report['labels'][label] = result
            section[name] = model_report
        report['languages'][language] = section
    return report


def flatten(value, path=''):
    if isinstance(value, dict):
        for key, child in value.items():
            yield from flatten(child, f'{path}.{key}' if path else str(key))
    elif isinstance(value, list):
        for index, child in enumerate(value):
            yield from flatten(child, f'{path}[{index}]')
    else:
        yield path, value


def export(report, prefix):
    prefix.parent.mkdir(parents=True, exist_ok=True)
    prefix.with_suffix('.json').write_text(json.dumps(report, ensure_ascii=False, indent=2)+'\n', encoding='utf-8')
    with prefix.with_suffix('.csv').open('w', encoding='utf-8', newline='') as handle:
        writer = csv.writer(handle)
        writer.writerow(['report_field','value'])
        writer.writerows(flatten(report))
    lines = ['# MAGIREM evaluation report', '', f"Status: {report['status']}", '', 'CSV uses dotted field paths matching the full JSON; no source text is exported.', '']
    for title, key in [('Dataset description', 'dataset'), ('Dataset validation', 'validation'), ('Research methodology', 'methodology'), ('Model specifications', 'model_configuration'), ('Annotation agreement', 'agreement'), ('Confidence calibration (validation only)', 'calibration')]:
        lines.extend([f'## {title}', '', '```json', json.dumps(report.get(key, {'status':'pending'}), ensure_ascii=False, indent=2), '```', ''])
    for language, data in report.get('results', {}).items():
        lines.append(f"## {language}: {data.get('records', 0)} samples")
        for scope in ('canonical', 'shared'):
            for name, metrics in data.get(scope, {}).items():
                lines.extend([f'### {scope} / {name}', '```json', json.dumps(metrics, ensure_ascii=False, indent=2), '```'])
        for name in ('native_six_class', 'native_goemotions'):
            lines.extend([f'### {name}', '```json', json.dumps(data.get(name, {'status':'not_available'}), ensure_ascii=False, indent=2), '```'])
        lines.append(f"Disagreements: {data.get('disagreements', 'not available')}; mean total inference ms: {data.get('mean_inference_ms', 'not available')}")
        lines.append('')
    lines.extend(['## Interpretation and limitations', '', 'Measured values describe only the reviewed sample and declared label scope; they do not establish clinical validity or improvement without an appropriate study design.', ''])
    lines.extend('- '+x for x in report['limitations'])
    prefix.with_suffix('.md').write_text('\n'.join(lines)+'\n', encoding='utf-8')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--dataset', type=Path)
    parser.add_argument('--split', choices=['validation','test'], default='test')
    parser.add_argument('--synthetic', action='store_true', help='Label functional-test output as synthetic, never scientific evidence')
    parser.add_argument('--output-prefix', type=Path, required=True)
    args = parser.parse_args()
    report = {'status':'readiness_only', 'dataset': {'status':'pending'}, 'validation': {'status':'pending'}, 'agreement': {'status':'pending'}, 'calibration': {'status':'pending', 'reason':'No independently reviewed validation data supplied.'}, 'methodology': {'description':'Independent human review; split-validated native, shared and canonical label evaluation. Validation-only descriptive calibration; no operational threshold changes.', 'coverage':'Fraction of selected rows with usable scope annotations; calibration coverage is fraction with usable scores and annotations.', 'confidence':'Scores are model outputs, not demonstrated probabilities of correctness.'}, 'limitations':['No scientific performance claims without independently reviewed, institutionally approved data.', 'Raw score calibration must use validation data only.', 'English-trained GoEmotions is experimental for Filipino and Taglish.', 'Reviewer approval fields are assertions and require independent provenance verification.', 'Unsupported predictions are grouped and counted as false positives.'], 'model_configuration':{'six_class':'local MAGIREM deployable DistilRoBERTa six-class checkpoint', 'goemotions':'SamLowe roberta-base-go_emotions INT8 ONNX', 'goemotions_revision':GO['onnx_revision'], 'fusion':'existing fuse_emotions; operational flags required', 'taxonomy_version':TAXONOMY['version']}}
    if args.dataset:
        rows = [json.loads(line) for line in args.dataset.read_text(encoding='utf-8').splitlines() if line.strip()]
        report['validation'] = validate(rows, set(CANONICAL))
        if not report['validation']['valid']:
            export(report, args.output_prefix)
            raise SystemExit('Dataset failed validation; readiness report written')
        selected = [r for r in rows if r['split'] == args.split]
        if not selected:
            raise SystemExit('No rows in selected split')
        report['agreement'] = agreement(selected, set(CANONICAL))
        predictions = infer(selected)
        report['results'] = evaluate(selected, predictions)
        report['dataset'] = {'records':len(selected), 'split':args.split, 'languages':dict(Counter(r['language'] for r in selected)), 'canonical_label_occurrences':dict(Counter(label for row in selected for label in set(row['final_reviewed_labels']))), 'validation_records':sum(r['split'] == 'validation' for r in rows), 'sampling_description':'Not supplied; document provenance and sampling separately.'}
        validation_rows = [r for r in rows if r['split'] == 'validation']
        validation_predictions = predictions if args.split == 'validation' else infer(validation_rows) if validation_rows else []
        report['calibration'] = calibrate_validation(validation_rows, validation_predictions)
        report['status'] = 'synthetic_functional_test_not_scientific' if args.synthetic else 'reviewed_data_evaluation'
        if args.synthetic:
            report['limitations'].insert(0, 'Synthetic functional test only; annotations are not human research evidence.')
    export(report, args.output_prefix)
    print('Wrote JSON, CSV and Markdown reports to', args.output_prefix.parent)


if __name__ == '__main__':
    main()
