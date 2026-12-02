import tempfile
import unittest
from pathlib import Path
from phase3_dataset import quality, write_reviewers


class Phase3DatasetTests(unittest.TestCase):
    def row(self, ident='1', text='a sample', split='validation'):
        return {'sample_id': ident, 'text': text, 'language':'english', 'data_origin':'synthetic_ai_generated', 'group_id':ident, 'split':split, 'intended_sampling_category':'sadness'}

    def test_duplicate_and_leakage(self):
        rows = [self.row(), self.row('2', 'a sample', 'test')]
        issues = quality(rows)['issues']
        self.assertTrue(any(i['issue'] == 'duplicate' and i['cross_split'] for i in issues))

    def test_consent_and_blinding_and_overwrite(self):
        row = self.row()
        row['data_origin'] = 'authentic_authorized'
        self.assertTrue(any(i['issue'] == 'missing_authorization_reference' for i in quality([row])['issues']))
        with tempfile.TemporaryDirectory() as tmp:
            write_reviewers([row], Path(tmp))
            content = (Path(tmp) / 'annotation_reviewer_1.csv').read_text(encoding='utf-8-sig')
            self.assertNotIn('intended_sampling_category', content)
            self.assertNotIn('sadness', content)
            with self.assertRaises(FileExistsError):
                write_reviewers([row], Path(tmp))

    def test_seeded_order_reproducible(self):
        rows = [self.row(str(i), f'unique sample {i}') for i in range(10)]
        with tempfile.TemporaryDirectory() as one, tempfile.TemporaryDirectory() as two:
            write_reviewers(rows, Path(one), seed=21)
            write_reviewers(rows, Path(two), seed=21)
            self.assertEqual((Path(one) / 'annotation_reviewer_1.csv').read_bytes(), (Path(two) / 'annotation_reviewer_1.csv').read_bytes())


if __name__ == '__main__':
    unittest.main()
