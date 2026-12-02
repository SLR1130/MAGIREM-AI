# MAGIREM evaluation report

Status: readiness_only

CSV uses dotted field paths matching the full JSON; no source text is exported.

## Dataset description

```json
{
  "status": "pending"
}
```

## Dataset validation

```json
{
  "status": "pending"
}
```

## Research methodology

```json
{
  "description": "Independent human review; split-validated native, shared and canonical label evaluation. Validation-only descriptive calibration; no operational threshold changes.",
  "coverage": "Fraction of selected rows with usable scope annotations; calibration coverage is fraction with usable scores and annotations.",
  "confidence": "Scores are model outputs, not demonstrated probabilities of correctness."
}
```

## Model specifications

```json
{
  "six_class": "local MAGIREM deployable DistilRoBERTa six-class checkpoint",
  "goemotions": "SamLowe roberta-base-go_emotions INT8 ONNX",
  "goemotions_revision": "90ee0c1c4796d370e68968687b8ba51fc11224f4",
  "fusion": "existing fuse_emotions; operational flags required",
  "taxonomy_version": "1.0.0"
}
```

## Annotation agreement

```json
{
  "status": "pending"
}
```

## Confidence calibration (validation only)

```json
{
  "status": "pending",
  "reason": "No independently reviewed validation data supplied."
}
```

## Interpretation and limitations

Measured values describe only the reviewed sample and declared label scope; they do not establish clinical validity or improvement without an appropriate study design.

- No scientific performance claims without independently reviewed, institutionally approved data.
- Raw score calibration must use validation data only.
- English-trained GoEmotions is experimental for Filipino and Taglish.
- Reviewer approval fields are assertions and require independent provenance verification.
- Unsupported predictions are grouped and counted as false positives.
