import unittest

from evaluate_hybrid_emotions import multilabel_metrics


class HybridEvaluationTests(unittest.TestCase):
    def test_multilabel_metrics_are_bounded_and_per_label(self):
        rows = [
            {"labels": ["sadness"]},
            {"labels": ["joy", "gratitude"]},
        ]
        result = multilabel_metrics(rows, [["sadness"], ["joy"]], ["sadness", "joy", "gratitude"])
        self.assertEqual(result["status"], "ok")
        self.assertEqual(result["records"], 2)
        self.assertIn("gratitude", result["per_label"])
        self.assertGreaterEqual(result["hamming_loss"], 0.0)
        self.assertLessEqual(result["hamming_loss"], 1.0)

    def test_empty_evaluation_is_not_reported_as_zero_accuracy(self):
        result = multilabel_metrics([], [], ["sadness"])
        self.assertEqual(result["status"], "not_available")
        self.assertNotIn("micro_f1", result)

    def test_exact_weighted_confusion_and_unknown_labels(self):
        result = multilabel_metrics([{"labels": ["a"]}, {"labels": ["b"]}], [["a"], ["a"]], ["a", "b"])
        self.assertEqual(result["exact_match_ratio"], 0.5)
        self.assertEqual(result["per_label"]["a"]["fp"], 1)
        self.assertEqual(result["per_label"]["b"]["tn"], 1)
        self.assertAlmostEqual(result["weighted_f1"], 0.333333)
        with self.assertRaises(ValueError):
            multilabel_metrics([{"labels": ["a"]}], [["unknown"]], ["a"])


if __name__ == "__main__":
    unittest.main()
