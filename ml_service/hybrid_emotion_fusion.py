"""Conservative fusion of the existing six-class output and GoEmotions."""

from __future__ import annotations

import json
import os
from pathlib import Path
from typing import Any, Dict, Optional


_MAPPING = None


def _mapping() -> Dict[str, Any]:
    global _MAPPING
    if _MAPPING is None:
        path = Path(__file__).resolve().parents[1] / "config" / "emotion_taxonomy.json"
        with path.open("r", encoding="utf-8") as handle:
            _MAPPING = json.load(handle).get("goemotions") or {}
    return _MAPPING


def _enabled(name: str) -> bool:
    return os.getenv(name, "false").strip().lower() in {"1", "true", "yes", "on"}


def _extended(label: str) -> str:
    return f"goemotions:{label}"


def _base_canonical(label: Optional[str]) -> Optional[str]:
    aliases = {
        "happy": "happiness_joy", "happiness": "happiness_joy", "joy": "happiness_joy",
        "sad": "sadness", "sadness": "sadness", "anxious": "anxiety", "anxiety": "anxiety",
        "angry": "anger", "anger": "anger", "neutral": "neutral", "grief": "grief",
    }
    return aliases.get(str(label or "").strip().lower())


def fuse_emotions(
    base_result: Optional[Dict[str, Any]],
    go_result: Optional[Dict[str, Any]],
    *,
    language: str = "english",
) -> Dict[str, Any]:
    """Keep incompatible confidence scales separate and expose provenance."""
    base_result = base_result or {}
    go_result = go_result or {}
    base_label = str(base_result.get("emotion") or "neutral").lower()
    base_confidence = float(base_result.get("confidence") or 0.0)
    if base_confidence > 1:
        base_confidence /= 100.0
    base_canonical = _base_canonical(base_label) or "neutral"
    go_labels = [str(item) for item in (go_result.get("labels") or []) if isinstance(item, str)]
    go_scores = go_result.get("scores") or {}
    go_map = _mapping().get("canonical_map", {})
    go_primary = go_labels[0] if go_labels else None
    go_primary_score = float(go_scores.get(go_primary, 0.0) or 0.0) if go_primary else 0.0
    threshold = float(os.getenv("HYBRID_GOEMOTIONS_OVERRIDE_THRESHOLD", "0.70"))
    base_threshold = float(os.getenv("HYBRID_BASE_UNCERTAIN_THRESHOLD", "0.50"))
    english_language_hint = str(language or "").strip().lower() == "english"
    # The input language detector can miss mixed-language student text. The
    # classifier's own compatibility result is therefore a separate, fail-closed
    # requirement for primary overrides; exploratory GoEmotions cues may still
    # be retained as secondary evidence below.
    goemotions_english_compatible = str(go_result.get("language_compatibility") or "").strip().lower() == "english"

    canonical_labels = []
    extended_labels = []
    for label in go_labels:
        mapped = go_map.get(label)
        value = mapped if mapped else _extended(label)
        if value not in canonical_labels and value not in extended_labels:
            (canonical_labels if mapped else extended_labels).append(value)
    if base_canonical not in canonical_labels and base_canonical != "neutral":
        canonical_labels.insert(0, base_canonical)

    override = False
    primary = base_canonical
    reason = "base_classifier_authoritative"
    mapped_primary = go_map.get(go_primary) if go_primary else None
    overrideable = {"happiness_joy", "sadness", "anxiety", "anger", "grief", "neutral"}
    if (_enabled("HYBRID_EMOTION_FUSION_ENABLED") and english_language_hint
            and goemotions_english_compatible and go_primary_score >= threshold):
        if base_confidence < base_threshold and mapped_primary in overrideable:
            primary = mapped_primary
            override = True
            reason = "goemotions_resolved_low_confidence_base"
        elif mapped_primary == base_canonical:
            reason = "base_and_goemotions_agree"
        elif mapped_primary:
            reason = "model_disagreement_base_retained"
    elif (
        _enabled("HYBRID_EMOTION_FUSION_ENABLED")
        and go_result.get("language_compatibility") == "experimental_non_english"
        and go_primary_score >= threshold
        and mapped_primary in overrideable
    ):
        reason = "experimental_non_english_goemotions_cue_retained"

    disagreement = bool(go_primary and (mapped_primary is None or mapped_primary != base_canonical))
    response_emotion = {
        "happiness_joy": "joy",
        "sadness": "sadness",
        "anxiety": "anxiety",
        "anger": "anger",
        "grief": "grief",
        "neutral": "neutral",
    }.get(primary, base_label)
    return {
        "enabled": _enabled("GOEMOTIONS_ENABLED") or _enabled("GOEMOTIONS_SHADOW_MODE"),
        "fusion_enabled": _enabled("HYBRID_EMOTION_FUSION_ENABLED"),
        "primary": primary,
        "response_emotion": response_emotion,
        # A matching GoEmotions candidate is useful agreement evidence, but
        # the final primary still came from the base classifier unless the
        # explicit override above actually changed it.
        "primary_source": "hybrid" if override else "existing_classifier",
        # Secondary means every canonical cue except the final primary. The
        # first GoEmotions label is not necessarily the primary: the base
        # classifier can remain primary, or fusion can select a mapped label
        # later in the canonical list. Exclude by identity, not list position.
        "secondary": [label for label in canonical_labels if label != primary] + extended_labels,
        "canonical_labels": canonical_labels,
        "extended_labels": extended_labels,
        "base": {
            "label": base_label,
            "canonical": base_canonical,
            "confidence": round(max(0.0, min(1.0, base_confidence)), 6),
            "source": base_result.get("source") or base_result.get("method"),
        },
        "goemotions": {
            "primary": go_primary,
            "labels": go_labels,
            "scores": go_scores,
            "model_version": go_result.get("model_version"),
            "inference_time_ms": go_result.get("inference_time_ms"),
            "status": go_result.get("status"),
            "language_compatibility": go_result.get("language_compatibility"),
        },
        "disagreement": disagreement,
        "override_applied": override,
        "reason": reason,
    }
