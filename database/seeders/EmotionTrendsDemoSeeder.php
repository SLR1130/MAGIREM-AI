<?php

namespace Database\Seeders;

use App\Models\EmotionalEntry;
use App\Models\PrivacyConsentEvent;
use App\Models\PrivacySetting;
use App\Models\User;
use App\Services\EmotionTaxonomy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EmotionTrendsDemoSeeder extends Seeder
{
    public const EMOTIONS = [
        ['key' => 'happiness_joy', 'label' => 'joy', 'counts' => [6, 7, 8, 6, 7]],
        ['key' => 'sadness', 'label' => 'sadness', 'counts' => [5, 6, 8, 5, 7]],
        ['key' => 'anxiety', 'label' => 'anxiety', 'counts' => [7, 5, 6, 8, 5]],
        ['key' => 'anger', 'label' => 'anger', 'counts' => [5, 8, 6, 7, 5]],
        ['key' => 'fear', 'label' => 'fear', 'counts' => [6, 5, 7, 5, 8]],
        ['key' => 'stress', 'label' => 'stress', 'counts' => [8, 6, 5, 7, 6]],
        ['key' => 'frustration', 'label' => 'frustration', 'counts' => [5, 7, 6, 5, 8]],
        ['key' => 'neutral', 'label' => 'neutral', 'counts' => [7, 5, 8, 6, 5]],
        ['key' => 'hope_optimism', 'label' => 'hope', 'counts' => [6, 8, 5, 7, 6]],
        ['key' => 'gratitude', 'label' => 'gratitude', 'counts' => [5, 6, 7, 5, 8]],
    ];
    public const UNAVAILABLE_INTERVAL_AGE_DAYS = 48;

    public function run(): void
    {
        if (! config('privacy.emotional_analytics_demo.enabled')) {
            throw new \LogicException('Enable the isolated emotional analytics demo before seeding its fixture.');
        }

        $connection = DB::connection('emotion_demo');
        if ($connection->getDriverName() !== 'sqlite') {
            throw new \LogicException('The emotional analytics demo must use its isolated SQLite connection.');
        }
        if (! Schema::connection('emotion_demo')->hasTable('users')
            || ! Schema::connection('emotion_demo')->hasTable('privacy_settings')
            || ! Schema::connection('emotion_demo')->hasTable('privacy_consent_events')
            || ! Schema::connection('emotion_demo')->hasTable('emotional_entries')) {
            throw new \LogicException('Run the existing migrations on the isolated demo database before seeding.');
        }
        if ($connection->table('users')->exists()
            || $connection->table('privacy_settings')->exists()
            || $connection->table('privacy_consent_events')->exists()
            || $connection->table('emotional_entries')->exists()) {
            throw new \LogicException('The isolated emotional analytics demo database must be empty before seeding.');
        }

        $taxonomy = app(EmotionTaxonomy::class);
        foreach (self::EMOTIONS as $emotion) {
            if ($taxonomy->definitionFor($emotion['key']) === null) {
                throw new \LogicException('The demo fixture references an emotion outside the active taxonomy.');
            }
        }

        $consentedAt = now()->subDays(90);
        $students = [];
        for ($index = 1; $index <= 10; $index++) {
            $student = new User();
            $student->setConnection('emotion_demo');
            $student->forceFill([
                'name' => sprintf('Demo Student %02d', $index),
                'email' => sprintf('demo-student-%02d@example.test', $index),
                'password' => Hash::make(Str::random(48)),
                'role' => 'student',
                'status' => 'approved',
                'is_active' => true,
                'email_verified_at' => $consentedAt,
                'created_at' => $consentedAt->copy()->subDays(5),
                'updated_at' => $consentedAt,
            ]);
            $student->save();
            $students[] = $student;

            $setting = new PrivacySetting();
            $setting->setConnection('emotion_demo');
            $setting->forceFill([
                'user_id' => $student->id,
                'share_analytics' => true,
                'allow_ai_recommendations' => true,
                'share_emotion_data' => true,
                'analytics_consented_at' => $consentedAt,
                'ai_recommendations_consented_at' => $consentedAt,
                'share_emotion_data_consented_at' => $consentedAt,
                'consent_policy_version' => config('privacy.consent_policy_version'),
                'consent_source' => 'synthetic_demo_fixture',
                'created_at' => $consentedAt,
                'updated_at' => $consentedAt,
            ]);
            $setting->save();

            foreach (['share_analytics', 'allow_ai_recommendations', 'share_emotion_data'] as $permission) {
                $event = new PrivacyConsentEvent();
                $event->setConnection('emotion_demo');
                $event->forceFill([
                    'user_id' => $student->id,
                    'permission' => $permission,
                    'granted' => true,
                    'policy_version' => config('privacy.consent_policy_version'),
                    'source' => 'synthetic_demo_fixture',
                    'recorded_at' => $consentedAt,
                ]);
                $event->save();
            }
        }

        $intervalAges = [41, 34, 27, 20, 13];
        foreach (self::EMOTIONS as $emotionIndex => $emotion) {
            foreach ($intervalAges as $intervalIndex => $ageInDays) {
                $count = $emotion['counts'][$intervalIndex];
                $this->createClassifiedEntries(
                    $students,
                    $emotion,
                    $emotionIndex,
                    $intervalIndex,
                    $count,
                    now()->startOfDay()->subDays($ageInDays)->setTime(12, 0),
                    $taxonomy
                );
            }
        }

        $this->createUnavailableInterval(
            $students,
            now()->startOfDay()->subDays(self::UNAVAILABLE_INTERVAL_AGE_DAYS)->setTime(12, 0)
        );

        foreach (self::EMOTIONS as $emotionIndex => $emotion) {
            for ($day = 0; $day < 7; $day++) {
                $dailyCount = [5, 6, 7, 5, 8, 6, 7][($day + $emotionIndex) % 7];
                $this->createClassifiedEntries(
                    $students,
                    $emotion,
                    $emotionIndex,
                    5,
                    $dailyCount,
                    now()->startOfDay()->subDays(6 - $day)->setTime(12, 0),
                    $taxonomy
                );
            }
        }
    }

    private function createClassifiedEntries(
        array $students,
        array $emotion,
        int $emotionIndex,
        int $intervalIndex,
        int $count,
        \Illuminate\Support\Carbon $createdAt,
        EmotionTaxonomy $taxonomy
    ): void {
        for ($contributor = 0; $contributor < $count; $contributor++) {
            $student = $students[($emotionIndex + $intervalIndex + $contributor) % count($students)];
            $entry = new EmotionalEntry();
            $entry->setConnection('emotion_demo');
            $entry->forceFill([
                'user_id' => $student->id,
                'entry_text' => 'Synthetic demonstration entry; not an actual student record.',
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

    private function createUnavailableInterval(array $students, \Illuminate\Support\Carbon $createdAt): void
    {
        foreach (array_slice($students, 0, 5) as $student) {
            $entry = new EmotionalEntry();
            $entry->setConnection('emotion_demo');
            $entry->forceFill([
                'user_id' => $student->id,
                'entry_text' => 'Synthetic demonstration record with unavailable classification.',
                'detected_emotion' => 'synthetic_unavailable',
                'emotion_classification_source' => 'synthetic_demo_fixture',
                'emotion_evidence_source' => 'synthetic_demo_fixture',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $entry->save();
        }
    }
}
