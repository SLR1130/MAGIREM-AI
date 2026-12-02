import unittest

from scientific_dataset import agreement, kappa, nominal_alpha, validate


class ScientificDatasetTests(unittest.TestCase):
    def row(self):
        return {"sample_id": "synthetic-1", "text": "Example", "language": "english", "split": "validation", "group_id": "g1", "final_reviewed_labels": ["sadness"], "reviewer_approved": True, "reviewer_id": "reviewer", "annotations": [{"annotator_id": "a", "origin": "human", "primary": "sadness", "labels": ["sadness"]}, {"annotator_id": "b", "origin": "human", "primary": "neutral", "labels": ["neutral"]}]}

    def test_validation_and_leakage(self):
        row = self.row()
        self.assertTrue(validate([row], {"sadness", "neutral"})["valid"])
        other = dict(row, sample_id="synthetic-2", split="test")
        codes = {i["code"] for i in validate([row, other], {"sadness", "neutral"})["issues"]}
        self.assertIn("cross_split_text_leakage", codes)
        self.assertIn("cross_split_group_leakage", codes)

    def test_rejects_ai_and_neutral_combination(self):
        row = self.row()
        row["final_reviewed_labels"] = ["neutral", "sadness"]
        row["annotations"][0]["origin"] = "ai"
        codes = {i["code"] for i in validate([row], {"sadness", "neutral"})["issues"]}
        self.assertIn("incomplete_or_nonhuman_annotation", codes)
        self.assertIn("neutral_with_other_labels", codes)

    def test_agreement_and_degenerate_cases(self):
        self.assertEqual(kappa([(0, 0), (1, 1)]), 1)
        self.assertEqual(nominal_alpha([[0, 0], [1, 1]]), 1)
        self.assertIsNone(kappa([(1, 1)]))
        self.assertEqual(agreement([self.row()], {"sadness", "neutral"})["disagreement_sample_ids"], ["synthetic-1"])


if __name__ == "__main__":
    unittest.main()
