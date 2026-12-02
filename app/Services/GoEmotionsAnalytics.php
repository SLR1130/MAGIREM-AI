<?php

namespace App\Services;

use Illuminate\Support\Collection;

class GoEmotionsAnalytics
{
    /** Aggregate accepted labels only, once per message and label. */
    public function summarize(Collection $rows, int $minimum): array
    {
        $minimum = max(5, $minimum);
        $labels = (array) config('emotion_taxonomy.goemotions.labels', []);
        $six = ['sadness', 'joy', 'anxiety', 'anger', 'neutral', 'grief'];
        $accepted = $rows->filter(fn ($row) => $row->goemotions_status === 'ok');
        $observations = ['native' => [], 'top' => [], 'secondary' => [], 'base' => [], 'evidence_sources' => []];
        foreach ($accepted as $row) {
            $evidenceSource = (string) ($row->emotion_evidence_source ?? '');
            if (! in_array($evidenceSource, ['ai_estimated', 'uncertain', 'student_confirmed', 'student_reported', 'student_uncertain'], true)) {
                $uncertainty = $row->emotion_uncertainty ?? null;
                $evidenceSource = ($uncertainty !== null && (float) $uncertainty >= 0.45)
                    ? 'uncertain'
                    : 'ai_estimated';
            }
            $observations['evidence_sources'][$evidenceSource][] = $row->user_id;
            $entryLabels = array_values(array_unique(array_intersect(
                array_filter((array) $row->goemotions_labels, 'is_string'), $labels
            )));
            foreach ($entryLabels as $label) {
                $observations['native'][$label][] = $row->user_id;
            }
            if (isset($entryLabels[0])) {
                $observations['top'][$entryLabels[0]][] = $row->user_id;
            }
            foreach (array_slice($entryLabels, 1) as $label) {
                $observations['secondary'][$label][] = $row->user_id;
            }
            if (in_array($row->base_emotion_label ?? null, $six, true)
                && in_array($row->base_emotion_source ?? null, ['ml_server_trained', 'trained_model'], true)) {
                $observations['base'][$row->base_emotion_label][] = $row->user_id;
            }
        }

        $distribution = function (array $keys, array $observed, bool $mutuallyExclusive = false) use ($accepted, $minimum): Collection {
            $items = collect($keys)->map(function (string $label) use ($observed, $accepted, $minimum): array {
                $users = $observed[$label] ?? [];
                $count = count($users);
                $visible = $count === 0 || count(array_unique($users)) >= $minimum;
                return [
                    'label' => $label,
                    'count' => $visible ? $count : null,
                    'suppressed' => ! $visible,
                    'percentage' => $visible && $accepted->isNotEmpty()
                        ? round(100 * $count / $accepted->count(), 1) : null,
                ];
            });
            if ($mutuallyExclusive) {
                $items = $this->suppressComplementaryCell($items);
                if ($items->contains(fn (array $item) => $item['suppressed'])) {
                    $items = $items->map(function (array $item): array {
                        $item['percentage'] = null;
                        return $item;
                    });
                }
            }

            return $items;
        };

        $segment = function (string $field, array $keys) use ($accepted, $minimum): Collection {
            $items = collect($keys)->map(function (string $key) use ($accepted, $field, $minimum): array {
                $matching = $accepted->filter(function ($row) use ($field, $key): bool {
                    $value = $row->{$field} ?? null;
                    return $key === 'unknown' ? $value === null || $value === 'unknown' : $value === $key;
                });
                $count = $matching->count();
                $visible = $count === 0 || $matching->pluck('user_id')->filter()->unique()->count() >= $minimum;
                return ['key' => $key, 'count' => $visible ? $count : null, 'suppressed' => ! $visible];
            });
            return $this->suppressComplementaryCell($items);
        };

        $overrideRows = $accepted->filter(fn ($row) => ($row->emotion_classification_source ?? null) === 'hybrid');
        $overrideVisible = $overrideRows->isEmpty() || $overrideRows->pluck('user_id')->filter()->unique()->count() >= $minimum;

        $evidenceSources = collect([
            'ai_estimated',
            'uncertain',
            'student_confirmed',
            'student_reported',
            'student_uncertain',
        ])->map(function (string $key) use ($observations, $accepted, $minimum): array {
            $users = $observations['evidence_sources'][$key] ?? [];
            $count = count($users);
            $visible = $count === 0 || count(array_unique(array_filter($users))) >= $minimum;

            return [
                'key' => $key,
                'count' => $visible ? $count : null,
                'suppressed' => ! $visible,
                'percentage' => $visible && $accepted->isNotEmpty()
                    ? round(100 * $count / $accepted->count(), 1)
                    : null,
            ];
        });
        $evidenceSources = $this->suppressComplementaryCell($evidenceSources)->map(function (array $item): array {
            if ($item['suppressed']) {
                $item['percentage'] = null;
            }
            return $item;
        });

        return [
            'analyzed' => $accepted->isEmpty() || $accepted->pluck('user_id')->filter()->unique()->count() >= $minimum
                ? $accepted->count() : null,
            'native' => $distribution($labels, $observations['native']),
            'top' => $distribution($labels, $observations['top'], true),
            'secondary' => $distribution($labels, $observations['secondary']),
            'base' => $distribution($six, $observations['base'], true),
            'base_recorded' => $this->baseRecordedCount($accepted, $six, $minimum),
            'compatibility' => $segment('goemotions_language_compatibility', ['english', 'experimental_non_english', 'unknown']),
            'language' => $segment('goemotions_input_language', ['english', 'filipino', 'taglish', 'unknown']),
            'evidence_sources' => $evidenceSources,
            'override_count' => $overrideVisible ? $overrideRows->count() : null,
            'override_suppressed' => ! $overrideVisible,
        ];
    }

    private function baseRecordedCount(Collection $accepted, array $six, int $minimum): ?int
    {
        $recorded = $accepted->filter(fn ($row) => in_array($row->base_emotion_label ?? null, $six, true)
            && in_array($row->base_emotion_source ?? null, ['ml_server_trained', 'trained_model'], true));
        if ($recorded->isNotEmpty() && $recorded->pluck('user_id')->filter()->unique()->count() < $minimum) {
            return null;
        }

        return $recorded->count();
    }

    private function suppressComplementaryCell(Collection $items): Collection
    {
        $suppressed = $items->filter(fn (array $item) => $item['suppressed'] && $item['count'] !== 0);
        if ($suppressed->count() !== 1) {
            return $items;
        }

        $key = $items
            ->filter(fn (array $item) => ! $item['suppressed'] && (int) $item['count'] > 0)
            ->sortBy('count')->keys()->first();
        if ($key === null) {
            return $items;
        }

        return $items->map(function (array $item, $itemKey) use ($key): array {
            if ($itemKey === $key) {
                $item['count'] = null;
                $item['percentage'] = null;
                $item['suppressed'] = true;
            }
            return $item;
        });
    }
}
