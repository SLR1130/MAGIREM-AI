"""Lazy, local GoEmotions multilabel inference.

The classifier is opt-in. It never sends message text outside the local ML
process and returns independent sigmoid scores for the 28 official labels.
"""

from __future__ import annotations

import json
import hashlib
import os
import time
from pathlib import Path
from threading import Lock
from typing import Any, Dict, Optional


_CLASSIFIER = None
_CLASSIFIER_LOCK = Lock()


def _truthy(name: str, default: str = "false") -> bool:
    return os.getenv(name, default).strip().lower() in {"1", "true", "yes", "on"}


def _bounded_float(name: str, default: float) -> float:
    try:
        value = float(os.getenv(name, str(default)))
    except (TypeError, ValueError):
        return default
    return max(0.0, min(1.0, value))


def _bounded_int(name: str, default: int, lower: int, upper: int) -> int:
    try:
        value = int(os.getenv(name, str(default)))
    except (TypeError, ValueError):
        value = default
    return max(lower, min(upper, value))


def _select_labels(
    scores: Dict[str, float],
    thresholds: Dict[str, float],
    default_threshold: float,
    max_labels: int,
) -> list[str]:
    """Return only labels that pass their configured score threshold.

    A multilabel model may have no supported positive label for an input. In
    that case it must return an empty set rather than turning the largest
    below-threshold score into a categorical prediction.
    """
    ranked = sorted(scores, key=lambda label: float(scores[label]), reverse=True)
    selected = [
        label for label in ranked
        if float(scores[label]) >= thresholds.get(label, default_threshold)
    ]
    return selected[:max_labels]


def _load_mapping() -> Dict[str, Any]:
    path = Path(__file__).resolve().parents[1] / "config" / "emotion_taxonomy.json"
    with path.open("r", encoding="utf-8") as handle:
        data = json.load(handle)
    data = data.get("goemotions") or {}
    labels = data.get("labels")
    if not isinstance(labels, list) or len(labels) != 28 or len(set(labels)) != 28:
        raise ValueError("GoEmotions mapping must contain 28 unique labels")
    return data


class GoEmotionsClassifier:
    """Load the transformer once and perform CPU/GPU-safe multilabel inference."""

    def __init__(self, model_name: Optional[str] = None):
        self.mapping = _load_mapping()
        self.model_name = model_name or os.getenv("GOEMOTIONS_MODEL", self.mapping["model"])
        self.threshold = _bounded_float("GOEMOTIONS_THRESHOLD", 0.5)
        self.max_labels = _bounded_int("GOEMOTIONS_MAX_LABELS", 5, 1, 28)
        self._tokenizer = None
        self._model = None
        self._torch = None
        self._labels = list(self.mapping["labels"])

    def _load(self) -> None:
        if self._model is not None:
            return
        from transformers import AutoModelForSequenceClassification, AutoTokenizer
        import torch

        tokenizer = AutoTokenizer.from_pretrained(self.model_name, local_files_only=_truthy("GOEMOTIONS_LOCAL_FILES_ONLY"))
        model = AutoModelForSequenceClassification.from_pretrained(
            self.model_name,
            local_files_only=_truthy("GOEMOTIONS_LOCAL_FILES_ONLY"),
        )
        id2label = getattr(model.config, "id2label", {}) or {}
        configured = [str(id2label.get(index, id2label.get(str(index), ""))).strip().lower() for index in range(len(id2label))]
        expected = set(self._labels)
        if set(configured) != expected:
            raise ValueError("GoEmotions model labels do not match the verified 28-label mapping")
        if getattr(model.config, "problem_type", None) not in {None, "multi_label_classification"}:
            raise ValueError("GoEmotions model is not configured for multilabel classification")

        device = os.getenv("GOEMOTIONS_DEVICE", "auto").strip().lower()
        if device == "auto":
            device = "cuda" if torch.cuda.is_available() else "cpu"
        if device not in {"cpu", "cuda"} or device == "cuda" and not torch.cuda.is_available():
            device = "cpu"
        model.to(device)
        model.eval()
        self._tokenizer = tokenizer
        self._model = model
        self._torch = torch
        self._device = device
        self._labels = configured

    def predict(self, text: str, language: str = "english") -> Dict[str, Any]:
        started = time.perf_counter()
        if not isinstance(text, str) or not text.strip():
            return self._empty("empty_message", started, language)
        try:
            self._load()
            encoded = self._tokenizer(
                text[:12000],
                return_tensors="pt",
                truncation=True,
                max_length=512,
            )
            encoded = {key: value.to(self._device) for key, value in encoded.items()}
            with self._torch.inference_mode():
                logits = self._model(**encoded).logits[0]
                scores = self._torch.sigmoid(logits).detach().cpu().tolist()
            raw_score_map = {label: float(score) for label, score in zip(self._labels, scores)}
            score_map = {label: round(score, 6) for label, score in raw_score_map.items()}
            thresholds = self._thresholds()
            selected = _select_labels(raw_score_map, thresholds, self.threshold, self.max_labels)
            return {
                "enabled": True,
                "status": "ok",
                "model": self.model_name,
                "model_version": self.mapping["version"],
                "language": language or "unknown",
                "language_compatibility": "english" if str(language).lower() == "english" else "experimental_non_english",
                "threshold": self.threshold,
                "labels": selected,
                "primary": selected[0] if selected else None,
                "scores": score_map,
                "inference_time_ms": round((time.perf_counter() - started) * 1000, 2),
            }
        except Exception as exc:
            return self._empty(type(exc).__name__, started, language)

    def _thresholds(self) -> Dict[str, float]:
        raw = os.getenv("GOEMOTIONS_THRESHOLDS_JSON", "").strip()
        if not raw:
            return {}
        try:
            parsed = json.loads(raw)
        except json.JSONDecodeError:
            return {}
        if not isinstance(parsed, dict):
            return {}
        thresholds = {}
        for key, value in parsed.items():
            if key not in self._labels:
                continue
            try:
                thresholds[str(key)] = max(0.0, min(1.0, float(value)))
            except (TypeError, ValueError):
                continue
        return thresholds

    def _empty(self, error: str, started: float, language: str) -> Dict[str, Any]:
        return {
            "enabled": True,
            "status": "unavailable" if error != "empty_message" else "empty",
            "error": error,
            "model": self.model_name,
            "model_version": self.mapping["version"],
            "language": language or "unknown",
            "language_compatibility": "english" if str(language).lower() == "english" else "experimental_non_english",
            "labels": [],
            "primary": None,
            "scores": {},
            "inference_time_ms": round((time.perf_counter() - started) * 1000, 2),
        }


class GoEmotionsOnnxClassifier:
    """Run the official INT8 ONNX export without replacing the base model."""

    def __init__(self, model_path: str, tokenizer_path: Optional[str] = None):
        self.mapping = _load_mapping()
        self.model_path = str(Path(model_path).expanduser())
        self.tokenizer_path = tokenizer_path or os.getenv("GOEMOTIONS_TOKENIZER_PATH")
        self.threshold = _bounded_float("GOEMOTIONS_THRESHOLD", 0.5)
        self.max_labels = _bounded_int("GOEMOTIONS_MAX_LABELS", 5, 1, 28)
        self._tokenizer = None
        self._session = None
        self._labels = list(self.mapping["labels"])
        self._load_lock = Lock()

    def _load(self) -> None:
        if self._session is not None:
            return
        with self._load_lock:
            if self._session is None:
                self._load_once()

    def _load_once(self) -> None:
        import numpy as np
        import onnxruntime as ort
        from transformers import AutoTokenizer

        model_file = Path(self.model_path)
        if not model_file.is_file():
            raise FileNotFoundError("GoEmotions ONNX weights are missing")
        expected_digest = os.getenv('GOEMOTIONS_EXPECTED_SHA256', '').strip().lower()
        if expected_digest:
            with model_file.open('rb') as handle:
                actual_digest = hashlib.file_digest(handle, 'sha256').hexdigest()
            if actual_digest != expected_digest:
                raise ValueError('GoEmotions ONNX checksum mismatch')
        config_path = model_file.with_name("config.json")
        if not config_path.is_file():
            raise FileNotFoundError("GoEmotions ONNX config is missing")
        config = json.loads(config_path.read_text(encoding="utf-8"))
        id2label = config.get("id2label") or {}
        configured = [str(id2label.get(str(index), id2label.get(index, ""))).strip().lower() for index in range(len(id2label))]
        if set(configured) != set(self._labels) or len(configured) != 28:
            raise ValueError("GoEmotions ONNX labels do not match the verified 28-label mapping")
        if config.get("problem_type") not in {None, "multi_label_classification"}:
            raise ValueError("GoEmotions ONNX model is not configured for multilabel classification")

        tokenizer_source = self.tokenizer_path or str(model_file.parent)
        tokenizer = AutoTokenizer.from_pretrained(
            tokenizer_source,
            local_files_only=_truthy("GOEMOTIONS_LOCAL_FILES_ONLY"),
        )
        providers = ["CPUExecutionProvider"]
        options = ort.SessionOptions()
        options.intra_op_num_threads = _bounded_int('GOEMOTIONS_INTRA_OP_THREADS', 0, 0, 128)
        options.inter_op_num_threads = _bounded_int('GOEMOTIONS_INTER_OP_THREADS', 0, 0, 128)
        session = ort.InferenceSession(str(model_file), sess_options=options, providers=providers)
        self._tokenizer = tokenizer
        self._numpy = np
        self._labels = configured
        # Publish the ready session only after all dependent state is initialized.
        self._session = session

    def predict(self, text: str, language: str = "english") -> Dict[str, Any]:
        started = time.perf_counter()
        if not isinstance(text, str) or not text.strip():
            return {
                "enabled": True,
                "status": "empty",
                "model": self.model_path,
                "model_version": self.mapping["version"],
                "language": language or "unknown",
                "language_compatibility": "english" if str(language).lower() == "english" else "experimental_non_english",
                "labels": [],
                "primary": None,
                "scores": {},
                "inference_time_ms": round((time.perf_counter() - started) * 1000, 2),
            }
        try:
            self._load()
            encoded = self._tokenizer(text[:12000], return_tensors="np", truncation=True, max_length=512)
            input_names = {item.name for item in self._session.get_inputs()}
            feed = {key: value.astype("int64") for key, value in encoded.items() if key in input_names}
            outputs = self._session.run(None, feed)
            logits = outputs[0][0]
            scores_array = 1.0 / (1.0 + self._numpy.exp(-logits))
            raw_score_map = {label: float(score) for label, score in zip(self._labels, scores_array)}
            score_map = {label: round(score, 6) for label, score in raw_score_map.items()}
            thresholds = self._thresholds()
            selected = _select_labels(raw_score_map, thresholds, self.threshold, self.max_labels)
            return {
                "enabled": True,
                "status": "ok",
                "model": self.model_path,
                "model_version": self.mapping["version"],
                "language": language or "unknown",
                "language_compatibility": "english" if str(language).lower() == "english" else "experimental_non_english",
                "threshold": self.threshold,
                "max_labels": self.max_labels,
                "labels": selected,
                "primary": selected[0] if selected else None,
                "scores": score_map,
                "inference_time_ms": round((time.perf_counter() - started) * 1000, 2),
            }
        except Exception as exc:
            return {
                "enabled": True,
                "status": "unavailable",
                "error": type(exc).__name__,
                "model": self.model_path,
                "model_version": self.mapping["version"],
                "language": language or "unknown",
                "language_compatibility": "english" if str(language).lower() == "english" else "experimental_non_english",
                "labels": [],
                "primary": None,
                "scores": {},
                "inference_time_ms": round((time.perf_counter() - started) * 1000, 2),
            }

    def _thresholds(self) -> Dict[str, float]:
        raw = os.getenv("GOEMOTIONS_THRESHOLDS_JSON", "").strip()
        if not raw:
            return {}
        try:
            parsed = json.loads(raw)
        except json.JSONDecodeError:
            return {}
        if not isinstance(parsed, dict):
            return {}
        return {
            str(key): max(0.0, min(1.0, float(value)))
            for key, value in parsed.items()
            if key in self._labels and _is_number(value)
        }


def _is_number(value: Any) -> bool:
    try:
        float(value)
        return True
    except (TypeError, ValueError):
        return False


def classify_goemotions(text: str, language: str = "english") -> Dict[str, Any]:
    """Return a stable result even when optional ML dependencies are absent."""
    enabled = _truthy("GOEMOTIONS_ENABLED") or _truthy("GOEMOTIONS_SHADOW_MODE")
    if not enabled:
        return {
            "enabled": False,
            "status": "disabled",
            "model_version": "goemotions-1.0.0",
            "labels": [],
            "scores": {},
            "primary": None,
            "inference_time_ms": 0.0,
        }
    global _CLASSIFIER
    try:
        if _CLASSIFIER is None:
            with _CLASSIFIER_LOCK:
                if _CLASSIFIER is None:
                    backend = os.getenv("GOEMOTIONS_BACKEND", "transformers").strip().lower()
                    if backend == "onnx":
                        model_path = os.getenv("GOEMOTIONS_ONNX_MODEL_PATH", "").strip()
                        if not model_path:
                            raise ValueError("GOEMOTIONS_ONNX_MODEL_PATH is required for the ONNX backend")
                        _CLASSIFIER = GoEmotionsOnnxClassifier(model_path)
                    else:
                        _CLASSIFIER = GoEmotionsClassifier()
    except Exception as exc:
        return {
            "enabled": True,
            "status": "unavailable",
            "error": type(exc).__name__,
            "model_version": "goemotions-1.0.0",
            "labels": [],
            "scores": {},
            "primary": None,
            "inference_time_ms": 0.0,
        }
    result = _CLASSIFIER.predict(text, language)
    if not isinstance(result, dict):
        return {
            "enabled": True,
            "status": "unavailable",
            "error": "invalid_classifier_result",
            "labels": [],
            "scores": {},
            "primary": None,
            "model_version": "goemotions-1.0.0",
        }
    seen = set()
    labels = []
    for label in result.get("labels") or []:
        if isinstance(label, str) and label not in seen:
            seen.add(label)
            labels.append(label)
    result["labels"] = labels
    result["primary"] = labels[0] if labels else None
    return result


def reset_classifier_for_tests() -> None:
    global _CLASSIFIER
    with _CLASSIFIER_LOCK:
        _CLASSIFIER = None
