import tempfile
import unittest
from pathlib import Path
from evaluate_three_models import evaluate, export, scope_metrics, calibrate_validation


class ComparativeTests(unittest.TestCase):
    def test_unsupported_prediction_is_counted(self):
        result = scope_metrics([{'labels':['sadness']}], [['sadness','goemotions:nervousness']], ['sadness'], 'labels')
        self.assertEqual(result['per_label']['__unsupported_prediction__']['fp'], 1)
        self.assertEqual(result['coverage'], 1)

    def test_language_scopes_and_exports(self):
        row = {'language':'filipino','final_reviewed_labels':['sadness']}
        pred = {'base':{'emotion':'sadness','confidence':.8}, 'go':{'labels':['nervousness'],'status':'ok'}, 'hybrid':{'primary':'sadness','canonical_labels':['sadness'],'extended_labels':['goemotions:nervousness'],'disagreement':True}, 'latency_ms':1}
        result = evaluate([row], [pred])
        self.assertEqual(result['filipino']['canonical']['hybrid']['per_label']['__unsupported_prediction__']['fp'], 1)
        self.assertEqual(result['english']['status'], 'not_available')
        with tempfile.TemporaryDirectory() as folder:
            prefix = Path(folder)/'report'
            export({'status':'synthetic_functional_test','limitations':[], 'results':result}, prefix)
            for suffix in ('.json','.csv','.md'):
                self.assertTrue(prefix.with_suffix(suffix).exists())

    def test_calibration_uses_validation_only_and_language_coverage(self):
        rows = [{'split':'validation','language':'english','reviewer_approved':True,'reviewer_id':'r', 'six_class_labels':[label]} for label in ('sadness','joy')]
        predictions = [{'base':{'probabilities':{'sadness': score}}, 'go':{'scores':{}}} for score in (.8,.2)]
        result = calibrate_validation(rows, predictions, minimum=2)
        metric = result['languages']['english']['six_class']['labels']['sadness']
        self.assertEqual(metric['status'], 'ok')
        self.assertAlmostEqual(metric['brier'], .04)
        self.assertEqual(metric['coverage'], 1)
        self.assertEqual(result['hybrid']['status'], 'pending')
        rows[0]['split'] = 'test'
        with self.assertRaises(ValueError):
            calibrate_validation(rows, predictions, minimum=2)

    def test_calibration_missing_annotations_pending(self):
        result = calibrate_validation([{'split':'validation','language':'taglish'}], [{'base':{}, 'go':{}}], minimum=1)
        self.assertEqual(result['languages']['taglish']['six_class']['coverage'], 0)
        self.assertEqual(result['languages']['taglish']['six_class']['labels']['joy']['status'], 'pending')


if __name__ == '__main__':
    unittest.main()
