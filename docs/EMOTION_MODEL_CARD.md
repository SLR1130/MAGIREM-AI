# Emotion model card

See `HYBRID_AI_FINAL.md` for architecture, model versions, ONNX checksum, benchmarks and operational limitations. The six-class DistilRoBERTa remains primary; the English-trained GoEmotions INT8 ONNX model supplies auxiliary multilabel signals. Predictions are uncertain indicators, not diagnoses. Filipino and Taglish GoEmotions predictions are experimental and cannot override the primary multilingual path. Local-only assets and disabled-by-default flags are required for reproducibility. No independent MAGIREM accuracy or F1 score is currently established.
