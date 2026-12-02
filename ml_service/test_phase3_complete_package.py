"""Structural QA of synthetic candidate files; not evidence of emotion accuracy."""
import csv
import json
import unittest
from collections import Counter, defaultdict
from pathlib import Path

P = Path(__file__).resolve().parents[1] / 'research/phase3'

def read(name):
    with (P / name).open(encoding='utf-8-sig', newline='') as h:
        return list(csv.DictReader(h))

class CompletePackageTests(unittest.TestCase):
    def test_complete_distribution_and_family_splits(self):
        rows = read('candidate_expressions.csv')
        meta = {r['sample_id']:r['intended_sampling_category'] for r in read('generation_metadata.csv')}
        registry = json.loads((P.parents[1] / 'config/emotion_taxonomy.json').read_text(encoding='utf-8'))
        self.assertEqual(set(meta.values()), {e['key'] for e in registry['emotions']})
        self.assertEqual(len(rows), 630)
        self.assertEqual(len({r['text'].casefold().strip() for r in rows}), 630)
        counts = Counter((meta[r['sample_id']],r['language']) for r in rows)
        self.assertEqual(len(counts), 105)
        self.assertEqual(set(counts.values()), {6})
        groups = defaultdict(set)
        for row in rows:
            groups[row['group_id']].add(row['split'])
        self.assertTrue(all(len(v) == 1 for v in groups.values()))
        for category in set(meta.values()):
            selected = [r for r in rows if meta[r['sample_id']] == category]
            self.assertEqual(Counter(r['split'] for r in selected), {'validation':6,'test':12})

    def test_all_reviewers_blinded_blank_complete_and_consistent(self):
        candidates = {r['sample_id']:r for r in read('candidate_expressions.csv')}
        public = {'sample_id','text','language','data_origin','authorization_reference','split'}
        for name in ['annotation_template.csv','annotation_reviewer_1.csv','annotation_reviewer_2.csv','annotation_reviewer_3.csv']:
            rows = read(name)
            self.assertEqual(len(rows), 630)
            self.assertEqual({r['sample_id'] for r in rows},set(candidates))
            for row in rows:
                self.assertNotIn('intended_sampling_category',row)
                for key,value in row.items():
                    self.assertEqual(value, candidates[row['sample_id']][key] if key in public else '')
        decisions = read('adjudication_template.csv')
        self.assertEqual(len(decisions), 630)
        self.assertEqual({r['sample_id'] for r in decisions},set(candidates))
        self.assertTrue(all(not value for row in decisions for key,value in row.items() if key != 'sample_id'))

if __name__ == '__main__':
    unittest.main()
