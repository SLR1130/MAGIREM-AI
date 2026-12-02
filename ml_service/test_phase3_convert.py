import unittest
from copy import deepcopy
from phase3_convert import convert, read_csv
from scientific_dataset import validate
from phase3_convert import KEYS


class ConversionTests(unittest.TestCase):
    def setUp(self):
        self.c = {'sample_id':'qa', 'text':'A synthetic sample.', 'language':'english', 'split':'test', 'group_id':'g1', 'data_origin':'synthetic_ai_generated', 'authorization_reference':'not_applicable'}
        common = dict(self.c, review_status='completed', primary_emotion='sadness', secondary_emotions='', annotation_confidence='medium', ambiguity_indicator='no', flag='', reviewer_notes='')
        self.a = dict(common, annotator_id='synthetic-r1')
        self.b = dict(common, annotator_id='synthetic-r2')
        self.d = {'sample_id':'qa','adjudicator_id':'synthetic-adj','review_status':'approved','disagreement_resolved':'yes','final_primary':'sadness','final_secondary':'','adjudication_notes':''}

    def test_success_and_schema(self):
        rows = convert([self.c], [[self.a], [self.b]], [self.d])
        self.assertTrue(validate(rows, KEYS)['valid'])
        self.assertEqual(len(rows[0]['annotations']), 2)
        self.assertEqual(rows[0]['data_origin'], 'synthetic_ai_generated')

    def test_incomplete_invalid_duplicate_disagreement_and_tampering(self):
        for change in ('blank', 'invalid', 'duplicate', 'unresolved', 'tampered'):
            c, a, b, d = map(deepcopy, (self.c, self.a, self.b, self.d))
            if change == 'blank': a['review_status'] = ''
            if change == 'invalid': a['primary_emotion'] = 'invented'
            if change == 'unresolved': b['primary_emotion'] = 'joy'
            if change == 'tampered': b['text'] = 'different'
            candidates = [c, c] if change == 'duplicate' else [c]
            with self.subTest(change=change), self.assertRaises(ValueError):
                convert(candidates, [[a], [b]], [d])

    def test_blank_pilot_sheets_are_rejected(self):
        from pathlib import Path
        root = Path(__file__).resolve().parents[1] / 'research' / 'phase3'
        with self.assertRaises(ValueError):
            convert(read_csv(root / 'candidate_expressions.csv'),
                    [read_csv(root / 'annotation_reviewer_1.csv'), read_csv(root / 'annotation_reviewer_2.csv')],
                    read_csv(root / 'adjudication_template.csv'))


if __name__ == '__main__':
    unittest.main()
