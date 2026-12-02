<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ChatHistoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoEmotionsHybridPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_goemotions_metadata_is_additive_and_bounded(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $registeredLabels = config('emotion_taxonomy.goemotions.labels');
        $fullRawScoreVector = array_fill_keys($registeredLabels, 0.01);
        $fullRawScoreVector['sadness'] = 0.81;
        $fullRawScoreVector['nervousness'] = 0.74;
        $fullRawScoreVector['ignored'] = 9;

        $entry = app(ChatHistoryService::class)->storeMessage(
            $student->id,
            'Synthetic local emotion test.',
            'Synthetic supportive response.',
            [
                'emotion' => 'sadness',
                // Flask's /analyze endpoint returns confidence as a percent.
                'confidence' => 62,
                'method' => 'hybrid',
                'goemotions' => [
                    'status' => 'ok',
                    'model_version' => 'test-model',
                    'language' => 'english',
                    'language_compatibility' => 'english',
                    'labels' => ['sadness', 'nervousness', 'sadness'],
                    // All raw scores arrive, but persistence retains only scores
                    // for labels accepted by the active threshold/max-label policy.
                    'scores' => $fullRawScoreVector,
                    'inference_time_ms' => 12.5,
                ],
                'hybrid_emotion' => [
                    'primary' => 'sadness',
                    'primary_source' => 'hybrid',
                    'secondary' => ['goemotions:nervousness', 'goemotions:nervousness'],
                    'disagreement' => true,
                    'base' => ['label' => 'joy', 'source' => 'ml_server_trained'],
                ],
            ]
        );

        $this->assertSame(['sadness', 'nervousness'], $entry->fresh()->goemotions_labels);
        $this->assertSame(
            array_intersect_key($fullRawScoreVector, array_flip(['sadness', 'nervousness'])),
            $entry->fresh()->goemotions_scores
        );
        $this->assertCount(28, $registeredLabels);
        $this->assertCount(28, array_filter($fullRawScoreVector, static fn ($score, $label): bool => in_array($label, $registeredLabels, true), ARRAY_FILTER_USE_BOTH));
        $this->assertArrayNotHasKey('ignored', $entry->fresh()->goemotions_scores);
        $this->assertSame('test-model', $entry->goemotions_model_version);
        $this->assertSame('english', $entry->goemotions_input_language);
        $this->assertSame('english', $entry->goemotions_language_compatibility);
        $this->assertSame('joy', $entry->base_emotion_label);
        $this->assertSame('ml_server_trained', $entry->base_emotion_source);
        $this->assertSame('hybrid', $entry->hybrid_emotion_source);
        $this->assertTrue($entry->hybrid_emotion_disagreement);
        $this->assertSame(['goemotions:nervousness'], $entry->hybrid_emotion_secondary);
        $this->assertSame('sadness', $entry->detected_emotion);
        $this->assertSame('62.00', (string) $entry->fresh()->confidence_score);
    }

    public function test_legacy_records_remain_unknown_without_inferred_language(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $entry = app(ChatHistoryService::class)->storeMessage(
            $student->id, 'Synthetic legacy message.', 'Synthetic reply.',
            ['emotion' => 'neutral', 'goemotions' => ['status' => 'ok', 'labels' => ['neutral'], 'scores' => ['neutral' => 0.7]]]
        );

        $this->assertNull($entry->fresh()->goemotions_input_language);
        $this->assertNull($entry->fresh()->goemotions_language_compatibility);
        $this->assertNull($entry->fresh()->base_emotion_label);
    }

    public function test_taglish_language_is_persisted_as_experimental_without_raw_score_vector(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $entry = app(ChatHistoryService::class)->storeMessage(
            $student->id, 'Synthetic Taglish message.', 'Synthetic reply.',
            ['emotion' => 'joy', 'goemotions' => [
                'status' => 'ok', 'language' => 'taglish', 'language_compatibility' => 'experimental_non_english',
                'labels' => ['gratitude'], 'scores' => ['gratitude' => 0.8, 'sadness' => 0.1],
            ]]
        );

        $this->assertSame('taglish', $entry->fresh()->goemotions_input_language);
        $this->assertSame('experimental_non_english', $entry->fresh()->goemotions_language_compatibility);
        $this->assertSame(['gratitude' => 0.8], $entry->fresh()->goemotions_scores);
    }
}
