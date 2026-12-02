<?php

namespace Tests\Unit\Services;

use App\Services\GoEmotionsAnalytics;
use Tests\TestCase;

class GoEmotionsAnalyticsTest extends TestCase
{
    public function test_all_official_labels_are_present_without_duplicate_message_counts(): void
    {
        $rows = collect();
        for ($student = 1; $student <= 5; $student++) {
            $rows->push((object) [
                'user_id' => $student,
                'goemotions_status' => 'ok',
                'goemotions_labels' => ['admiration', 'admiration', 'gratitude'],
                'goemotions_input_language' => 'english',
                'goemotions_language_compatibility' => 'english',
                'base_emotion_label' => 'joy',
                'base_emotion_source' => 'ml_server_trained',
                'emotion_classification_source' => 'trained_model',
            ]);
        }
        $summary = app(GoEmotionsAnalytics::class)->summarize($rows, 5);

        $this->assertCount(28, $summary['native']);
        $this->assertSame(5, $summary['native']->firstWhere('label', 'admiration')['count']);
        $this->assertSame(5, $summary['secondary']->firstWhere('label', 'gratitude')['count']);
        $this->assertSame(0, $summary['native']->firstWhere('label', 'grief')['count']);
        $this->assertSame(5, $summary['base']->firstWhere('label', 'joy')['count']);
        $this->assertSame(5, $summary['compatibility']->firstWhere('key', 'english')['count']);
    }

    public function test_small_language_segments_and_historical_unknown_are_not_exposed(): void
    {
        $rows = collect([
            (object) [
                'user_id' => 1, 'goemotions_status' => 'ok', 'goemotions_labels' => ['relief'],
                'goemotions_input_language' => 'taglish',
                'goemotions_language_compatibility' => 'experimental_non_english',
                'base_emotion_label' => null, 'base_emotion_source' => null, 'emotion_classification_source' => 'hybrid',
            ],
            (object) [
                'user_id' => 2, 'goemotions_status' => 'ok', 'goemotions_labels' => ['pride'],
                'goemotions_input_language' => null,
                'goemotions_language_compatibility' => null,
                'base_emotion_label' => null, 'base_emotion_source' => null, 'emotion_classification_source' => 'trained_model',
            ],
        ]);
        $summary = app(GoEmotionsAnalytics::class)->summarize($rows, 5);

        $this->assertNull($summary['native']->firstWhere('label', 'relief')['count']);
        $this->assertNull($summary['compatibility']->firstWhere('key', 'unknown')['count']);
        $this->assertNull($summary['language']->firstWhere('key', 'taglish')['count']);
        $this->assertNull($summary['override_count']);
        $this->assertTrue($summary['override_suppressed']);
        $this->assertSame(0, $summary['base_recorded']);
    }
}
