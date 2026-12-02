import os
import unittest
from unittest.mock import patch

import goemotions_classifier as classifier
from hybrid_emotion_fusion import fuse_emotions
from emotion_taxonomy import load_taxonomy, response_metadata


class FakeClassifier:
    def predict(self, text, language):
        return {
            "enabled": True,
            "status": "ok",
            "model_version": "test-model",
            "language": language,
            "language_compatibility": "english",
            "labels": ["sadness", "nervousness", "sadness"],
            "primary": "sadness",
            "scores": {"sadness": 0.81, "nervousness": 0.74},
            "inference_time_ms": 1.2,
        }


class GoEmotionsTests(unittest.TestCase):
    def tearDown(self):
        classifier.reset_classifier_for_tests()

    def test_mapping_has_all_official_labels(self):
        mapping = classifier._load_mapping()
        self.assertEqual(len(mapping["labels"]), 28)
        self.assertEqual(len(set(mapping["labels"])), 28)
        self.assertIn("nervousness", mapping["labels"])

    def test_taxonomy_registry_covers_all_emotions_with_provenance(self):
        taxonomy = load_taxonomy()
        registry = taxonomy.get("registry") or {}
        self.assertEqual(len(taxonomy["emotions"]), 35)
        self.assertEqual(set(registry), {item["key"] for item in taxonomy["emotions"]})
        metadata = response_metadata("joy")
        self.assertEqual(metadata["key"], "happiness_joy")
        self.assertIn(metadata["classification_status"], {"direct", "mapped", "derived"})
        self.assertRegex(metadata["chart_color"], r"^#[0-9A-Fa-f]{6}$")

    def test_disabled_mode_is_non_blocking(self):
        with patch.dict(os.environ, {"GOEMOTIONS_ENABLED": "false", "GOEMOTIONS_SHADOW_MODE": "false"}, clear=False):
            result = classifier.classify_goemotions("I feel sad")
        self.assertEqual(result["status"], "disabled")
        self.assertEqual(result["labels"], [])

    def test_enabled_mode_returns_independent_multilabel_scores(self):
        classifier._CLASSIFIER = FakeClassifier()
        with patch.dict(os.environ, {"GOEMOTIONS_ENABLED": "true", "GOEMOTIONS_SHADOW_MODE": "false"}, clear=False):
            result = classifier.classify_goemotions("I feel sad and nervous")
        self.assertEqual(result["status"], "ok")
        self.assertEqual(result["labels"], ["sadness", "nervousness"])
        self.assertGreater(result["scores"]["nervousness"], 0.7)

    def test_below_threshold_scores_do_not_force_a_label(self):
        selected = classifier._select_labels(
            {"neutral": 0.4999998, "joy": 0.42}, {}, 0.5, 5
        )
        self.assertEqual(selected, [])

    def test_label_selection_uses_raw_scores_and_per_label_thresholds(self):
        selected = classifier._select_labels(
            {"neutral": 0.4999998, "joy": 0.51, "sadness": 0.8},
            {"sadness": 0.85},
            0.5,
            5,
        )
        self.assertEqual(selected, ["joy"])

    def test_fusion_keeps_nervousness_extended_and_does_not_average_scores(self):
        with patch.dict(os.environ, {"HYBRID_EMOTION_FUSION_ENABLED": "true"}, clear=False):
            result = fuse_emotions(
                {"emotion": "anxiety", "confidence": 0.42, "source": "trained_model"},
                {
                    "status": "ok",
                    "labels": ["nervousness", "fear"],
                    "scores": {"nervousness": 0.82, "fear": 0.73},
                    "primary": "nervousness",
                    "model_version": "test-model",
                },
                language="english",
            )
        self.assertEqual(result["response_emotion"], "anxiety")
        self.assertIn("goemotions:nervousness", result["extended_labels"])
        self.assertTrue(result["disagreement"])
        self.assertEqual(result["base"]["confidence"], 0.42)

    def test_agreement_is_not_reported_as_a_goemotions_primary_override(self):
        with patch.dict(os.environ, {"HYBRID_EMOTION_FUSION_ENABLED": "true"}, clear=False):
            result = fuse_emotions(
                {"emotion": "joy", "confidence": 0.83, "source": "trained_model"},
                {
                    "status": "ok",
                    "labels": ["joy"],
                    "scores": {"joy": 0.91},
                    "primary": "joy",
                    "language_compatibility": "english",
                },
                language="english",
            )
        self.assertEqual(result["primary"], "happiness_joy")
        self.assertFalse(result["override_applied"])
        self.assertEqual(result["reason"], "base_and_goemotions_agree")
        self.assertEqual(result["primary_source"], "existing_classifier")

    def test_secondary_cues_exclude_the_final_primary_not_the_first_label(self):
        with patch.dict(os.environ, {
            "HYBRID_EMOTION_FUSION_ENABLED": "true",
            "HYBRID_GOEMOTIONS_OVERRIDE_THRESHOLD": "0.7",
            "HYBRID_BASE_UNCERTAIN_THRESHOLD": "0.5",
        }, clear=False):
            result = fuse_emotions(
                {"emotion": "neutral", "confidence": 0.83, "source": "trained_model"},
                {
                    "status": "ok",
                    "labels": ["joy", "neutral", "curiosity"],
                    "scores": {"joy": 0.91, "neutral": 0.84, "curiosity": 0.72},
                    "primary": "joy",
                },
                language="english",
            )

        self.assertEqual(result["primary"], "neutral")
        self.assertEqual(result["secondary"], ["happiness_joy", "curiosity"])

    def test_overridden_primary_is_not_repeated_as_a_secondary_cue(self):
        with patch.dict(os.environ, {
            "HYBRID_EMOTION_FUSION_ENABLED": "true",
            "HYBRID_GOEMOTIONS_OVERRIDE_THRESHOLD": "0.7",
            "HYBRID_BASE_UNCERTAIN_THRESHOLD": "0.5",
        }, clear=False):
            result = fuse_emotions(
                {"emotion": "joy", "confidence": 0.2, "source": "trained_model_low_confidence"},
                {
                    "status": "ok",
                    "labels": ["sadness", "curiosity"],
                    "scores": {"sadness": 0.81, "curiosity": 0.73},
                    "primary": "sadness",
                    "language_compatibility": "english",
                },
                language="english",
            )

        self.assertEqual(result["primary"], "sadness")
        self.assertTrue(result["override_applied"])
        self.assertEqual(result["secondary"], ["happiness_joy", "curiosity"])

    def test_empty_thresholded_goemotions_result_adds_no_secondary_cue(self):
        with patch.dict(os.environ, {"HYBRID_EMOTION_FUSION_ENABLED": "true"}, clear=False):
            result = fuse_emotions(
                {"emotion": "anxiety", "confidence": 0.71, "source": "trained_model"},
                {
                    "status": "ok",
                    "labels": [],
                    "scores": {"joy": 0.31, "sadness": 0.48},
                    "primary": None,
                },
                language="taglish",
            )
        self.assertEqual(result["primary"], "anxiety")
        self.assertEqual(result["secondary"], [])
        self.assertEqual(result["goemotions"]["labels"], [])

    def test_non_english_signal_never_overrides_base_classifier(self):
        with patch.dict(os.environ, {"HYBRID_EMOTION_FUSION_ENABLED": "true"}, clear=False):
            result = fuse_emotions(
                {"emotion": "anxiety", "confidence": 0.42, "source": "trained_model"},
                {
                    "status": "ok",
                    "labels": ["sadness"],
                    "scores": {"sadness": 0.98},
                    "primary": "sadness",
                    "model_version": "test-model",
                },
                language="taglish",
            )
        self.assertFalse(result["override_applied"])
        self.assertEqual(result["response_emotion"], "anxiety")

    def test_experimental_go_language_blocks_override_even_if_detector_says_english(self):
        with patch.dict(os.environ, {"HYBRID_EMOTION_FUSION_ENABLED": "true"}, clear=False):
            result = fuse_emotions(
                {"emotion": "joy", "confidence": 0.42, "source": "trained_model_low_confidence"},
                {
                    "status": "ok",
                    "labels": ["neutral"],
                    "scores": {"neutral": 0.91},
                    "primary": "neutral",
                    "language_compatibility": "experimental_non_english",
                },
                # Simulates the observed mixed-language detector miss.
                language="english",
            )

        self.assertFalse(result["override_applied"])
        self.assertEqual(result["primary"], "happiness_joy")
        self.assertEqual(result["reason"], "experimental_non_english_goemotions_cue_retained")
        self.assertIn("neutral", result["secondary"])


if __name__ == "__main__":
    unittest.main()
