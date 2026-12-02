<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class UnifiedEmotionAnalytics
{
    public function __construct(private EmotionTaxonomy $taxonomy)
    {
    }

    public function catalog(): array
    {
        $catalog = [];

        foreach ($this->taxonomy->emotions() as $emotion) {
            $catalog[] = [
                'key' => $emotion['key'],
                'label' => $emotion['label'],
                'display_name' => $emotion['display_name'] ?? $emotion['label'],
                'category_key' => $emotion['category_key'] ?? null,
                'chart_color' => $emotion['chart_color'] ?? '#4B7E8F',
                'level' => 'emotion',
            ];
        }

        $categoryColors = [];
        foreach ($this->taxonomy->emotions() as $emotion) {
            $categoryKey = $emotion['category_key'] ?? null;
            if (is_string($categoryKey) && ! isset($categoryColors[$categoryKey])) {
                $categoryColors[$categoryKey] = $emotion['chart_color'] ?? '#4B7E8F';
            }
        }

        foreach ($this->taxonomy->categories() as $category) {
            $key = (string) ($category['key'] ?? '');
            if ($key === '' || $key === 'neutral') {
                continue;
            }

            $catalog[] = [
                'key' => 'category:'.$key,
                'label' => $category['label'].' (category-level)',
                'display_name' => $category['label'].' (category-level)',
                'category_key' => $key,
                'chart_color' => $categoryColors[$key] ?? '#4B7E8F',
                'level' => 'category',
            ];
        }

        $nativeLabels = array_values(array_filter(
            (array) config('emotion_taxonomy.goemotions.labels', []),
            'is_string'
        ));
        $nativeMap = (array) config('emotion_taxonomy.goemotions.canonical_map', []);
        $nativeColors = ['#236B55', '#4B7E8F', '#A65D68', '#8A6A2B', '#6C7FA3', '#728C62'];

        foreach ($nativeLabels as $index => $label) {
            $canonicalKey = $nativeMap[$label] ?? null;
            if (is_string($canonicalKey) && $this->taxonomy->definitionFor($canonicalKey) !== null) {
                continue;
            }

            $catalog[] = [
                'key' => $this->nativeOnlyKey($label),
                'label' => ucfirst(str_replace('_', ' ', $label)).' (GoEmotions)',
                'display_name' => ucfirst(str_replace('_', ' ', $label)).' (GoEmotions)',
                'category_key' => 'native_goemotions',
                'chart_color' => $nativeColors[$index % count($nativeColors)],
                'level' => 'native_only',
            ];
        }

        return $catalog;
    }

    public function selectPrimary(object $row): ?array
    {
        $source = strtolower(trim((string) ($row->emotion_classification_source ?? '')));
        $status = strtolower(trim((string) ($row->detailed_emotion_status ?? '')));
        $detected = strtolower(trim((string) ($row->detected_emotion ?? '')));
        $goStatus = strtolower(trim((string) ($row->goemotions_status ?? '')));

        if ($source === 'hierarchy_abstained' || $detected === 'uncertain') {
            return null;
        }

        if ($source === 'gemma_shadow') {
            if (! config('services.mindcare_ml.detailed_emotion_shadow.admin_enabled', false)
                || in_array($status, ['uncertain', 'abstained'], true)) {
                return null;
            }

            return $this->resolveLabel(
                (string) ($row->detailed_emotion_key ?? ''),
                $source,
                'detailed_emotion_key'
            );
        }

        if ($source === 'goemotions_native' && $goStatus !== 'ok') {
            return null;
        }
        if ($source === 'goemotions_native' && $this->acceptedNativeLabels($row->goemotions_labels ?? null) === []) {
            return null;
        }

        if ($source === 'hybrid') {
            $hybridPrimary = $this->resolveLabel(
                (string) ($row->hybrid_emotion_primary ?? ''),
                'hybrid',
                'hybrid_emotion_primary'
            );
            if ($hybridPrimary !== null) {
                return $hybridPrimary;
            }
        }

        if (! in_array($status, ['uncertain', 'abstained'], true)) {
            $detailed = $this->resolveLabel(
                (string) ($row->detailed_emotion_key ?? ''),
                $source !== '' ? $source : 'canonical_registry',
                'detailed_emotion_key'
            );
            if ($detailed !== null) {
                return $detailed;
            }
        }

        if ($detected !== '' && ($detected !== 'neutral' || $source !== '')) {
            $resolved = $this->resolveLabel(
                $detected,
                $source !== '' ? $source : 'legacy_detected_emotion',
                'detected_emotion'
            );
            if ($resolved !== null) {
                return $resolved;
            }
        }

        $baseSource = strtolower(trim((string) ($row->base_emotion_source ?? '')));
        $baseLabel = strtolower(trim((string) ($row->base_emotion_label ?? '')));
        if (in_array($baseSource, ['ml_server_trained', 'trained_model'], true)
            && in_array($baseLabel, ['sadness', 'joy', 'anxiety', 'anger', 'neutral', 'grief'], true)) {
            $base = $this->resolveLabel($baseLabel, 'six_class:'.$baseSource, 'base_emotion_label');
            if ($base !== null) {
                return $base;
            }
        }

        $categoryKey = strtolower(trim((string) ($row->emotion_category_key ?? '')));
        if ($categoryKey !== '') {
            if ($categoryKey === 'neutral' && $this->taxonomy->definitionFor('neutral') !== null) {
                return $this->resolveLabel('neutral', 'canonical_category', 'emotion_category_key');
            }

            $category = collect($this->taxonomy->categories())->firstWhere('key', $categoryKey);
            if (is_array($category)) {
                return [
                    'key' => 'category:'.$categoryKey,
                    'source' => 'canonical_category',
                    'original_label' => $categoryKey,
                    'evidence_field' => 'emotion_category_key',
                ];
            }
        }

        if ($goStatus === 'ok') {
            $native = $this->acceptedNativeLabels($row->goemotions_labels ?? null);
            if (isset($native[0])) {
                return $this->resolveLabel($native[0], 'goemotions_native', 'goemotions_labels');
            }
        }

        return null;
    }

    public function summarize(
        Collection $sourceRows,
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd,
        int $period,
        int $minimum
    ): array {
        $minimum = max(5, $minimum);
        $periodStart = Carbon::instance($periodStart)->startOfDay();
        $periodEnd = Carbon::instance($periodEnd)->endOfDay();
        $catalog = collect($this->catalog());
        $catalogByKey = $catalog->keyBy('key');
        $granularityDays = $period === 7 ? 1 : 7;
        $granularity = $granularityDays === 1 ? 'Daily' : 'Weekly';

        $entries = $sourceRows->map(function (object $row) use ($periodStart, $periodEnd): ?array {
            $createdAt = $row->created_at ?? null;
            if (! $createdAt instanceof CarbonInterface) {
                $createdAt = is_string($createdAt) ? Carbon::parse($createdAt) : null;
            }
            if (! $createdAt || $createdAt->lt($periodStart) || $createdAt->gt($periodEnd)) {
                return null;
            }

            return [
                'user_id' => $row->user_id ?? null,
                'created_at' => Carbon::instance($createdAt),
                'classification' => $this->selectPrimary($row),
                'abstained' => $this->isAbstention($row),
            ];
        })->filter()->values();

        $classified = $entries->filter(fn (array $entry): bool => $entry['classification'] !== null)->values();
        $emptyState = $this->emptyClassificationState($entries);
        $distribution = $catalog->map(function (array $item) use ($classified, $entries, $minimum, $emptyState): array {
            $matching = $classified->filter(fn (array $entry): bool => $entry['classification']['key'] === $item['key']);
            $count = $matching->count();
            $participants = $matching->pluck('user_id')->filter()->unique()->count();
            $state = $count > 0
                ? ($participants >= $minimum ? 'count' : 'withheld')
                : ($classified->isEmpty() && $entries->isNotEmpty() ? $emptyState : 'zero');

            return array_merge($item, [
                'count' => in_array($state, ['count', 'zero'], true) ? $count : null,
                'state' => $state,
                'suppressed' => $state === 'withheld',
                'raw_count' => $count,
            ]);
        })->values();

        $buckets = [];
        $cursor = $periodStart->copy();
        while ($cursor->lte($periodEnd)) {
            $bucketStart = $cursor->copy();
            $bucketEnd = $bucketStart->copy()->addDays($granularityDays - 1)->endOfDay();
            if ($bucketEnd->gt($periodEnd)) {
                $bucketEnd = $periodEnd->copy();
            }
            $buckets[] = [
                'start' => $bucketStart,
                'end' => $bucketEnd,
                'label' => $granularityDays === 1
                    ? $bucketStart->format('M j')
                    : $bucketStart->format('M j').'–'.$bucketEnd->format('M j'),
            ];
            $cursor = $bucketEnd->copy()->startOfDay()->addDay();
        }

        $pointsByKey = [];
        foreach ($catalog as $item) {
            $pointsByKey[$item['key']] = [];
        }

        foreach ($buckets as $bucket) {
            $bucketRows = $entries->filter(fn (array $entry): bool => $entry['created_at']->gte($bucket['start'])
                && $entry['created_at']->lte($bucket['end']));
            $bucketClassified = $bucketRows->filter(fn (array $entry): bool => $entry['classification'] !== null);

            foreach ($catalog as $item) {
                $matching = $bucketClassified->filter(
                    fn (array $entry): bool => $entry['classification']['key'] === $item['key']
                );
                $count = $matching->count();
                $participants = $matching->pluck('user_id')->filter()->unique()->count();
                $state = $bucketClassified->isEmpty()
                    ? ($bucketRows->isEmpty() ? 'zero' : $this->emptyClassificationState($bucketRows))
                    : ($count === 0
                        ? 'zero'
                        : ($participants >= $minimum ? 'count' : 'withheld'));

                $pointsByKey[$item['key']][] = [
                    'value' => in_array($state, ['count', 'zero'], true) ? $count : null,
                    'state' => $state,
                    'raw_count' => $count,
                ];
            }
        }

        foreach ($pointsByKey as $key => $points) {
            $hiddenPositivePoints = collect($points)->filter(
                fn (array $point): bool => $point['raw_count'] > 0 && $point['state'] === 'withheld'
            );
            if ($hiddenPositivePoints->count() !== 1) {
                continue;
            }

            $complementaryIndex = collect($points)
                ->filter(fn (array $point): bool => $point['state'] === 'count' && $point['raw_count'] > 0)
                ->sortBy('raw_count')
                ->keys()
                ->first();

            if ($complementaryIndex !== null) {
                $pointsByKey[$key][$complementaryIndex]['value'] = null;
                $pointsByKey[$key][$complementaryIndex]['state'] = 'withheld';
            } elseif (($distribution->firstWhere('key', $key)['state'] ?? null) === 'count') {
                $distribution = $distribution->map(function (array $item) use ($key): array {
                    if ($item['key'] === $key) {
                        $item['count'] = null;
                        $item['state'] = 'withheld';
                        $item['suppressed'] = true;
                    }

                    return $item;
                });
            }
        }

        $distribution = $this->suppressComplementary($distribution);
        foreach ($distribution->filter(fn (array $item): bool => $item['state'] === 'withheld')->pluck('key') as $key) {
            $points = collect($pointsByKey[$key] ?? []);
            if ($points->contains(fn (array $point): bool => $point['raw_count'] > 0 && $point['state'] === 'withheld')) {
                continue;
            }

            $complementaryIndex = $points
                ->filter(fn (array $point): bool => $point['state'] === 'count' && $point['raw_count'] > 0)
                ->sortBy('raw_count')
                ->keys()
                ->first();
            if ($complementaryIndex !== null) {
                $pointsByKey[$key][$complementaryIndex]['value'] = null;
                $pointsByKey[$key][$complementaryIndex]['state'] = 'withheld';
            }
        }

        foreach ($buckets as $bucketIndex => $bucket) {
            $hiddenKeys = [];
            $visibleKeys = [];
            foreach ($pointsByKey as $key => $points) {
                $point = $points[$bucketIndex] ?? null;
                if ($point === null) {
                    continue;
                }
                if ($point['raw_count'] > 0 && $point['state'] === 'withheld') {
                    $hiddenKeys[] = $key;
                } elseif ($point['state'] === 'count' && $point['raw_count'] > 0) {
                    $visibleKeys[] = $key;
                }
            }
            if (count($hiddenKeys) !== 1 || $visibleKeys === []) {
                continue;
            }

            $complementaryKey = collect($visibleKeys)
                ->sortBy(fn (string $key): int => (int) ($pointsByKey[$key][$bucketIndex]['raw_count'] ?? 0))
                ->first();
            $pointsByKey[$complementaryKey][$bucketIndex]['value'] = null;
            $pointsByKey[$complementaryKey][$bucketIndex]['state'] = 'withheld';
        }

        $trends = collect();
        $trendStates = collect();
        foreach ($catalog as $item) {
            $points = collect($pointsByKey[$item['key']] ?? []);
            $trends->put($item['key'], $points->pluck('value')->values());
            $trendStates->put($item['key'], $points->pluck('state')->values());
        }

        $distribution = $distribution
            ->map(function (array $item): array {
                unset($item['raw_count']);
                return $item;
            })
            ->sortBy([
                ['state', 'asc'],
                ['count', 'desc'],
                ['display_name', 'asc'],
            ])
            ->values();

        $compactDistribution = $distribution
            ->filter(fn (array $item): bool => $item['state'] === 'count' && $item['count'] > 0)
            ->take(8)
            ->values();
        $defaultKeys = $distribution
            ->filter(fn (array $item): bool => $item['state'] === 'count' && $item['count'] > 0)
            ->take(3)
            ->pluck('key')
            ->values();

        $selectedPoints = $defaultKeys->flatMap(fn (string $key) => $pointsByKey[$key] ?? []);
        $chartVisible = $selectedPoints->contains(
            fn (array $point): bool => $point['state'] === 'count' && $point['value'] > 0
        );
        $selectedStates = $selectedPoints->pluck('state');
        $trendHasWithheld = $selectedStates->contains('withheld');
        $trendHasUnavailable = $selectedStates->contains('unavailable');
        $trendHasAbstained = $selectedStates->contains('abstained');
        $hasWithheld = $distribution->contains(fn (array $item): bool => $item['state'] === 'withheld');
        $hasPositive = $distribution->contains(fn (array $item): bool => $item['state'] === 'count' && $item['count'] > 0);
        $dataState = $entries->isEmpty()
            ? 'zero'
            : ($classified->isEmpty()
                ? $emptyState
                : (! $hasPositive ? 'withheld' : ($hasWithheld ? 'partial' : 'available')));

        $initialMessage = $this->initialMessage(
            $dataState,
            $chartVisible,
            $hasPositive,
            $hasWithheld,
            $trendHasWithheld,
            $trendHasUnavailable,
            $trendHasAbstained,
            $granularity
        );

        return [
            'unified_catalog' => $catalog,
            'unified_distribution' => $distribution,
            'unified_distribution_compact' => $compactDistribution,
            'unified_distribution_empty_state' => $hasPositive ? null : $dataState,
            'unified_trends' => $trends,
            'unified_trend_states' => $trendStates,
            'unified_dates' => collect($buckets)->pluck('label')->values(),
            'unified_default_keys' => $defaultKeys,
            'unified_period' => (string) $period,
            'unified_granularity' => $granularity,
            'unified_data_state' => $dataState,
            'unified_chart_initial_visible' => $chartVisible,
            'unified_chart_initial_message' => $initialMessage,
        ];
    }

    private function resolveLabel(string $label, string $source, string $evidenceField): ?array
    {
        $original = trim($label);
        $normalized = strtolower($original);
        if ($normalized === '') {
            return null;
        }

        $nativeLabel = str_starts_with($normalized, 'goemotions:')
            ? substr($normalized, strlen('goemotions:'))
            : null;
        if ($nativeLabel !== null) {
            $normalized = $nativeLabel;
        }

        $definition = $this->taxonomy->definitionFor($normalized);
        if ($definition === null) {
            $mapped = $this->taxonomy->map($normalized);
            $definition = $mapped !== null
                ? $this->taxonomy->definitionFor((string) ($mapped['key'] ?? ''))
                : null;
        }
        if ($definition !== null) {
            return [
                'key' => $definition['key'],
                'source' => $source,
                'original_label' => $original,
                'evidence_field' => $evidenceField,
            ];
        }

        $nativeLabels = array_values(array_filter(
            (array) config('emotion_taxonomy.goemotions.labels', []),
            'is_string'
        ));
        if (in_array($normalized, $nativeLabels, true)) {
            $canonicalKey = (string) (((array) config('emotion_taxonomy.goemotions.canonical_map', []))[$normalized] ?? '');
            if ($canonicalKey !== '' && $this->taxonomy->definitionFor($canonicalKey) !== null) {
                return [
                    'key' => $canonicalKey,
                    'source' => $source,
                    'original_label' => $original,
                    'evidence_field' => $evidenceField,
                ];
            }

            return [
                'key' => $this->nativeOnlyKey($normalized),
                'source' => $source,
                'original_label' => $original,
                'evidence_field' => $evidenceField,
            ];
        }

        return null;
    }

    private function acceptedNativeLabels(mixed $labels): array
    {
        if (is_string($labels)) {
            $labels = json_decode($labels, true);
        }
        if (! is_array($labels)) {
            return [];
        }

        $nativeLabels = array_values(array_filter(
            (array) config('emotion_taxonomy.goemotions.labels', []),
            'is_string'
        ));

        return array_values(array_unique(array_filter(
            array_map(static fn ($label): string => is_string($label) ? strtolower(trim($label)) : '', $labels),
            static fn (string $label): bool => in_array($label, $nativeLabels, true)
        )));
    }

    private function nativeOnlyKey(string $label): string
    {
        return 'goemotions:'.$label;
    }

    private function isAbstention(object $row): bool
    {
        $source = strtolower(trim((string) ($row->emotion_classification_source ?? '')));
        $detected = strtolower(trim((string) ($row->detected_emotion ?? '')));
        if ($source === 'hierarchy_abstained' || $detected === 'uncertain') {
            return true;
        }

        return strtolower(trim((string) ($row->goemotions_status ?? ''))) === 'ok'
            && $this->acceptedNativeLabels($row->goemotions_labels ?? null) === [];
    }

    private function emptyClassificationState(Collection $entries): string
    {
        if ($entries->isEmpty()) {
            return 'zero';
        }

        return $entries->every(fn (array $entry): bool => $entry['abstained'])
            ? 'abstained'
            : 'unavailable';
    }

    private function suppressComplementary(Collection $items): Collection
    {
        $hidden = $items->filter(
            fn (array $item): bool => $item['state'] === 'withheld' && (int) ($item['raw_count'] ?? 0) > 0
        );
        if ($hidden->count() !== 1) {
            return $items;
        }

        $complementary = $items
            ->filter(fn (array $item): bool => $item['state'] === 'count'
                && (int) ($item['raw_count'] ?? 0) > 0)
            ->sortBy('raw_count')
            ->keys()
            ->first();
        if ($complementary === null) {
            return $items;
        }

        return $items->map(function (array $item, int $index) use ($complementary): array {
            if ($index === $complementary) {
                $item['count'] = null;
                $item['state'] = 'withheld';
                $item['suppressed'] = true;
            }

            return $item;
        });
    }

    private function initialMessage(
        string $dataState,
        bool $chartVisible,
        bool $hasPositive,
        bool $hasWithheld,
        bool $trendHasWithheld,
        bool $trendHasUnavailable,
        bool $trendHasAbstained,
        string $granularity
    ): string {
        if ($chartVisible) {
            $messages = [];
            if ($trendHasWithheld || $hasWithheld) {
                $messages[] = 'Some emotion values are withheld to protect privacy.';
            }
            if ($trendHasUnavailable) {
                $messages[] = 'Some intervals have unavailable classification data.';
            }
            if ($trendHasAbstained) {
                $messages[] = 'Some classifications completed without an accepted label.';
            }

            return implode(' ', $messages);
        }
        if ($dataState === 'zero') {
            return 'No consent-eligible emotional classifications are available for this period.';
        }
        if ($dataState === 'abstained') {
            return 'Classification completed without an accepted label; no Neutral value is inferred.';
        }
        if ($dataState === 'unavailable') {
            return 'Stored classification output is unavailable for this period.';
        }
        if ($hasPositive && $trendHasWithheld && $trendHasUnavailable) {
            return 'The distribution is available; some '.$granularity.' trend intervals are withheld for privacy or classification data is unavailable.';
        }
        if ($hasPositive && $trendHasWithheld) {
            return 'The distribution is available, but one or more '.$granularity.' trend intervals are withheld for privacy.';
        }
        if ($hasPositive && $trendHasUnavailable) {
            return 'The distribution is available, but one or more '.$granularity.' trend intervals have unavailable classification data.';
        }
        if ($hasPositive && $trendHasAbstained) {
            return 'Classifications completed without accepted labels for some '.$granularity.' trend intervals.';
        }
        if ($hasPositive && $hasWithheld) {
            return 'Some distribution values are withheld to protect privacy.';
        }

        return 'No '.$granularity.' trend value meets the privacy threshold.';
    }
}
