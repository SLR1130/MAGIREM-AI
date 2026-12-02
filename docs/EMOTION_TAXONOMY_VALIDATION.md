# Taxonomy scientific audit

The complete 35-entry operational codebook, sources, statuses, colors, language limits and canonical mappings are in `config/emotion_taxonomy.json` under `emotions` and `registry`. `goemotions.labels` and `canonical_map` record the 28 dataset labels and explicit mappings. These MAGIREM operational categories are researcher-defined; derived labels are not trained classifier heads. The original model labels are sadness, joy, anxiety, anger, neutral and grief. See `EXPERT_ANNOTATION_GUIDE.md` for distinctions and review rules.

Mappings are approximate computational choices, not proof of psychological equivalence. English-trained GoEmotions output for Filipino and Taglish is experimental; contextual, cultural, indirect and code-switched expressions require independent review. Operational definitions and language support remain hypotheses pending institutionally approved validation. Nervousness and other unmapped labels remain separate extended cues.
