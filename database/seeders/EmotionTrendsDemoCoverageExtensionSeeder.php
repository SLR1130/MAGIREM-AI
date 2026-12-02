<?php

namespace Database\Seeders;

use App\Models\EmotionalEntry;
use App\Models\User;
use App\Services\EmotionTaxonomy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmotionTrendsDemoCoverageExtensionSeeder extends Seeder
{
    private const MARKER = 'Synthetic demo weekly coverage extension; not an actual student record.';

    public function run(): void
    {
        if (! config('privacy.emotional_analytics_demo.enabled')) {
            throw new \LogicException('Enable the isolated emotional analytics demo before extending its fixture.');
        }

        $connection = DB::connection('emotion_demo');
        $schema = Schema::connection('emotion_demo');
        if ($connection->getDriverName() !== 'sqlite'
            || ! $schema->hasTable('users')
            || ! $schema->hasTable('emotional_entries')) {
            throw new \LogicException('The isolated emotional analytics demo schema is not available.');
        }

        $students = User::on('emotion_demo')
            ->where('role', 'student')
            ->where('email', 'like', 'demo-student-%@example.test')
            ->orderBy('id')
            ->get();
        if ($students->count() !== 10) {
            throw new \LogicException('The demo extension requires the ten existing fictitious fixture accounts.');
        }

        $taxonomy = app(EmotionTaxonomy::class);
        foreach (EmotionTrendsDemoSeeder::EMOTIONS as $emotion) {
            if ($taxonomy->definitionFor($emotion['key']) === null) {
                throw new \LogicException('The demo extension references an emotion outside the active taxonomy.');
            }
        }

        $weeklyStart = now()->startOfDay()->subDays(27);
        $weeklyEnd = $weeklyStart->copy()->addDays(6)->endOfDay();
        $unavailableStart = now()->startOfDay()->subDays(EmotionTrendsDemoSeeder::UNAVAILABLE_INTERVAL_AGE_DAYS);
        $unavailableEnd = $unavailableStart->copy()->addDays(6)->endOfDay();
        $emotionKeys = array_column(EmotionTrendsDemoSeeder::EMOTIONS, 'key');

        $completeWeeklySeries = collect($emotionKeys)->every(function (string $key) use ($weeklyStart, $weeklyEnd): bool {
            return EmotionalEntry::on('emotion_demo')
                ->where('detailed_emotion_key', $key)
                ->whereBetween('created_at', [$weeklyStart, $weeklyEnd])
                ->distinct('user_id')
                ->count('user_id') >= max(5, (int) config('privacy.analytics_min_group_size', 5));
        });
        $hasUnavailableInterval = EmotionalEntry::on('emotion_demo')
            ->whereNull('detailed_emotion_key')
            ->where('detected_emotion', 'synthetic_unavailable')
            ->whereBetween('created_at', [$unavailableStart, $unavailableEnd])
            ->distinct('user_id')
            ->count('user_id') >= 5;

        if ($completeWeeklySeries && $hasUnavailableInterval) {
            return;
        }
        if (EmotionalEntry::on('emotion_demo')->where('entry_text', self::MARKER)->exists()) {
            throw new \LogicException('The demo coverage extension is partially present and requires review.');
        }

        $hasPartialClassifiedWeek = EmotionalEntry::on('emotion_demo')
            ->whereIn('detailed_emotion_key', $emotionKeys)
            ->whereBetween('created_at', [$weeklyStart, $weeklyEnd])
            ->exists();
        if ($hasPartialClassifiedWeek) {
            throw new \LogicException('The target demo week already contains partial data and will not be overwritten.');
        }

        $connection->transaction(function () use (
            $students,
            $taxonomy,
            $weeklyStart,
            $unavailableStart
        ): void {
            foreach (EmotionTrendsDemoSeeder::EMOTIONS as $emotionIndex => $emotion) {
                $createdAt = $weeklyStart->copy()->setTime(12, 0);
                foreach (range(0, $emotion['counts'][2] - 1) as $contributor) {
                    $student = $students[($emotionIndex + 2 + $contributor) % $students->count()];
                    $entry = new EmotionalEntry();
                    $entry->setConnection('emotion_demo');
                    $entry->forceFill([
                        'user_id' => $student->id,
                        'entry_text' => self::MARKER,
                        'detected_emotion' => $emotion['label'],
                        'detailed_emotion_key' => $emotion['key'],
                        'emotion_category_key' => $taxonomy->definitionFor($emotion['key'])['category_key'],
                        'emotion_classification_source' => 'synthetic_demo_fixture',
                        'emotion_evidence_source' => 'synthetic_demo_fixture',
                        'emotion_taxonomy_version' => $taxonomy->version(),
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                    $entry->save();
                }
            }

            foreach ($students->take(5) as $student) {
                $entry = new EmotionalEntry();
                $entry->setConnection('emotion_demo');
                $entry->forceFill([
                    'user_id' => $student->id,
                    'entry_text' => self::MARKER,
                    'detected_emotion' => 'synthetic_unavailable',
                    'emotion_classification_source' => 'synthetic_demo_fixture',
                    'emotion_evidence_source' => 'synthetic_demo_fixture',
                    'created_at' => $unavailableStart->copy()->setTime(12, 0),
                    'updated_at' => $unavailableStart->copy()->setTime(12, 0),
                ]);
                $entry->save();
            }
        });
    }
}
