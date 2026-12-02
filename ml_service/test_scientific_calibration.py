import unittest
from scientific_calibration import calibration


class CalibrationTests(unittest.TestCase):
    def test_scores_and_validation_boundary(self):
        rows = [{"split": "validation", "reviewer_approved": True, "reviewer_id": "r", "final_reviewed_labels": ["joy"], "scores": {"joy": 0.8}}, {"split": "validation", "reviewer_approved": True, "reviewer_id": "r", "final_reviewed_labels": ["neutral"], "scores": {"joy": 0.2}}]
        result = calibration(rows, "joy", [0.5], bins=2)
        self.assertAlmostEqual(result["brier"], 0.04)
        self.assertAlmostEqual(result["ece"], 0.2)
        self.assertEqual(result["thresholds"][0]["precision"], 1)
        rows[0]["split"] = "test"
        with self.assertRaises(ValueError):
            calibration(rows, "joy", [0.5])


if __name__ == "__main__":
    unittest.main()
