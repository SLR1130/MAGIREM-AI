<?php

namespace App\Services;

class AuthoritativeEmotionService
{
    private const CANONICAL = [
        'sad' => 'sadness', 'down' => 'sadness', 'sadness' => 'sadness',
        'happy' => 'joy', 'happiness' => 'joy', 'joy' => 'joy',
        'anxious' => 'anxiety', 'anxiety' => 'anxiety',
        'angry' => 'anger', 'anger' => 'anger', 'neutral' => 'neutral', 'grief' => 'grief',
    ];
    /**
     * Resolve the user-visible emotion after Flask confidence routing.
     * Laravel's preliminary result remains available as a separate safety signal.
     */
    public function resolve(array $preliminary, array $aiResponse): array
    {
        $analysis = is_array($aiResponse['analysis'] ?? null)
            ? $aiResponse['analysis']
            : [];
        // Top-level fields are emitted after the unified response pass and
        // therefore represent the final routed result.  Nested analysis may be
        // an earlier snapshot from before contextual arbitration.
        $method = strtolower((string) ($aiResponse['emotion_source'] ?? $analysis['method'] ?? $preliminary['method'] ?? ''));
        // The Flask response contains a nested analysis snapshot and a
        // top-level hybrid result.  The latter is the post-generation result:
        // unified Gemini candidates may update arbitration after the initial
        // analysis snapshot was built.  Prefer it when present so a stale
        // nested value cannot overwrite the final authenticated result.
        $hybrid = is_array($aiResponse['hybrid_emotion'] ?? null)
            ? $aiResponse['hybrid_emotion']
            : (is_array($analysis['hybrid_emotion'] ?? null) ? $analysis['hybrid_emotion'] : []);

        $hierarchical = ($hybrid['policy'] ?? null) === 'hierarchical_v1';
        $abstained = $hierarchical && ($hybrid['primary_source'] ?? null) === 'hierarchy_abstained'
            && ($hybrid['response_emotion'] ?? null) === 'uncertain';
        $emotion = $abstained ? 'uncertain' : $this->firstEmotion([
            $hybrid['response_emotion'] ?? null,
            $hybrid['primary'] ?? null,
            $analysis['emotion'] ?? null,
            $aiResponse['emotion'] ?? null,
            $preliminary['emotion'] ?? null,
        ]);

        $confidence = $abstained ? 0.0 : ($aiResponse['confidence']
            ?? $analysis['confidence']
            ?? $preliminary['confidence']
            ?? 0.5);

        $confidence = (float) $confidence;
        if ($confidence > 1.0) {
            $confidence /= 100.0;
        }

        return [
            'emotion' => $emotion,
            'confidence' => max(0.0, min(1.0, $confidence)),
            // Keep the numeric signal for internal evaluation, but expose its
            // provenance and meaning separately from the user-facing label.
            'confidence_type' => (string) ($aiResponse['confidence_type']
                ?? $analysis['confidence_type']
                ?? (str_contains($method, 'trained') ? 'model_softmax_max' : 'legacy_unknown')),
            'confidence_is_calibrated' => (bool) ($aiResponse['confidence_is_calibrated']
                ?? $analysis['confidence_is_calibrated'] ?? false),
            'uncertain' => $abstained || (bool) ($aiResponse['uncertain']
                ?? $analysis['uncertain'] ?? !str_contains($method, 'trained')),
            // Flask currently does not return a routed intensity. Retain the
            // preliminary numeric signal without treating it as a final label.
            'intensity' => max(0.0, min(1.0, (float) ($preliminary['intensity'] ?? 0.5))),
            'source' => (string) (
                $aiResponse['emotion_source']
                ?? $analysis['method']
                ?? $preliminary['method']
                ?? 'laravel_preliminary'
            ),
            'preliminary_emotion' => $this->firstEmotion([$preliminary['emotion'] ?? null]),
            'preliminary_confidence' => $this->normalizeConfidence($preliminary['confidence'] ?? 0.5),
        ];
    }

    private function firstEmotion(array $candidates): string
    {
        $expandedLabels = $this->expandedLabels();
        foreach ($candidates as $candidate) {
            if (!is_string($candidate)) {
                continue;
            }

            $candidate = strtolower(trim($candidate));
            if (isset(self::CANONICAL[$candidate])) {
                return self::CANONICAL[$candidate];
            }

            // Preserve an accepted expanded label from the hybrid response.
            // Only labels present in the authoritative registry are allowed;
            // arbitrary model text must still fall through to neutral.
            if (in_array($candidate, $expandedLabels, true)) {
                return $candidate;
            }
        }

        return 'neutral';
    }

    /**
     * Read the shared registry when the Laravel container is available.
     * Unit tests instantiate this value object without bootstrapping Laravel,
     * so configuration lookup must fail closed rather than throwing.
     */
    private function expandedLabels(): array
    {
        if (! function_exists('config')) {
            return [];
        }

        try {
            $canonical = array_values(array_filter(array_map(
                static fn ($emotion): ?string => is_array($emotion) && is_string($emotion['key'] ?? null)
                    ? strtolower(trim($emotion['key'])) : null,
                (array) config('emotion_taxonomy.emotions', [])
            )));
            $native = array_values(array_filter(array_map(
                static fn ($label): ?string => is_string($label) ? strtolower(trim($label)) : null,
                (array) config('emotion_taxonomy.goemotions.labels', [])
            )));

            return array_values(array_unique(array_merge($canonical, $native)));
        } catch (\Throwable) {
            return [];
        }
    }

    private function normalizeConfidence(mixed $confidence): float
    {
        $confidence = (float) $confidence;
        if ($confidence > 1.0) {
            $confidence /= 100.0;
        }

        return max(0.0, min(1.0, $confidence));
    }
}
