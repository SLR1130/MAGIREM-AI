<?php

namespace Tests\Feature;

use App\Models\EmotionalEntry;
use App\Models\User;
use App\Models\WellbeingProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentInsightsDataAccuracyTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_student_insights_do_not_show_fabricated_baselines(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($student)->get(route('student.insights'));

        $response->assertOk()
            ->assertSee('Total Conversations')
            ->assertSee('Not enough data')
            ->assertSee('No labels recorded today')
            ->assertSee('0 conversations');

        $this->assertSame(0, EmotionalEntry::where('user_id', $student->id)->count());
    }

    public function test_empty_student_insights_hide_a_zero_evidence_wellbeing_baseline(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        WellbeingProgress::create([
            'user_id' => $student->id,
            'date' => today(),
            'emotional_stability' => 50,
            'stress_level' => 50,
            'wellbeing_score' => 50,
            'entries_count' => 0,
            'counselor_interactions' => 0,
        ]);

        $this->actingAs($student)->get(route('student.insights'))->assertOk()
            ->assertSee('No labels recorded today')
            ->assertDontSee('Latest signal')
            ->assertDontSee('50/100');
    }

    public function test_unlabeled_entries_do_not_create_a_blank_emotion_label(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        EmotionalEntry::create(['user_id' => $student->id, 'entry_text' => 'An unlabeled entry', 'detected_emotion' => null]);

        $this->actingAs($student)->get(route('student.insights'))->assertOk()
            ->assertSee('1 entry')
            ->assertSee('No labels recorded today')
            ->assertDontSee('class="mi-label-item"', false);
    }

    public function test_goemotions_cues_are_described_as_experimental_and_scoped_to_the_student(): void
    {
        $student = User::factory()->create(['role' => 'student', 'email' => 'insights-demo@example.test']);
        $otherStudent = User::factory()->create(['role' => 'student']);

        config()->set('services.mindcare_ml.phase4a.enabled', true);
        config()->set('services.mindcare_ml.phase4a.secret', 'synthetic-secret');
        config()->set('services.mindcare_ml.hybrid_emotion.demo_user_ids', (string) $student->id);
        \App\Models\PrivacySetting::create([
            'user_id' => $student->id,
            'allow_ai_recommendations' => true,
            'ai_recommendations_consented_at' => now(),
            'consent_policy_version' => config('privacy.consent_policy_version'),
        ]);

        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'Synthetic cue entry',
            'detected_emotion' => 'sadness',
            'goemotions_status' => 'ok',
            'goemotions_labels' => ['sadness', 'nervousness'],
        ]);
        EmotionalEntry::create([
            'user_id' => $otherStudent->id,
            'entry_text' => 'Another synthetic cue entry',
            'detected_emotion' => 'joy',
            'goemotions_status' => 'ok',
            'goemotions_labels' => ['joy'],
        ]);

        $this->actingAs($student)->get(route('student.insights'))->assertOk()
            ->assertSee('GoEmotions cues', false)
            ->assertSee('1 entry checked')
            ->assertSee('Filipino and Taglish results are experimental, not diagnoses.')
            ->assertSee('Nervousness')
            ->assertDontSee('Happiness / Joy');
    }

    public function test_historical_hybrid_cues_are_hidden_without_demo_access_or_current_consent(): void
    {
        $student = User::factory()->create(['role' => 'student', 'email' => 'insights-demo@example.test']);
        $privacy = \App\Models\PrivacySetting::create([
            'user_id' => $student->id,
            'allow_ai_recommendations' => true,
            'ai_recommendations_consented_at' => now(),
            'consent_policy_version' => config('privacy.consent_policy_version'),
        ]);
        EmotionalEntry::create([
            'user_id' => $student->id, 'entry_text' => 'Synthetic historical cue',
            'detected_emotion' => 'neutral', 'goemotions_status' => 'ok', 'goemotions_labels' => ['curiosity'],
        ]);
        config()->set('services.mindcare_ml.phase4a.enabled', true);
        config()->set('services.mindcare_ml.phase4a.secret', 'synthetic-secret');
        config()->set('services.mindcare_ml.hybrid_emotion.demo_user_ids', '');
        $this->actingAs($student)->get(route('student.insights'))->assertOk()->assertDontSee('GoEmotions cues', false);
        config()->set('services.mindcare_ml.hybrid_emotion.demo_user_ids', (string) $student->id);
        $this->get(route('student.insights'))->assertOk()->assertSee('GoEmotions cues', false);
        $privacy->update(['allow_ai_recommendations' => false]);
        $this->get(route('student.insights'))->assertOk()->assertDontSee('GoEmotions cues', false);
        $this->assertDatabaseHas('emotional_entries', ['user_id' => $student->id, 'goemotions_status' => 'ok']);
    }

    public function test_my_entries_reads_consolidated_emotional_entry_scores_and_isolates_ownership(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);

        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'My private reflection',
            'detected_emotion' => 'neutral',
            'weighted_score' => 0.4,
            'ai_response' => 'A supportive response',
        ]);
        EmotionalEntry::create([
            'user_id' => $otherStudent->id,
            'entry_text' => 'Another student private reflection',
            'detected_emotion' => 'sadness',
            'weighted_score' => -0.4,
        ]);

        $response = $this->actingAs($student)->get(route('student.entries'));

        $response->assertOk()
            ->assertSee('My private reflection')
            ->assertSee('Score: 0.4')
            ->assertSee('<details class="ai-response-section">', false)
            ->assertSee('A supportive response')
            ->assertDontSee('Another student private reflection');
    }

    public function test_my_entries_archive_has_single_accessible_pagination_controls_per_position(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        foreach (range(1, 11) as $number) {
            EmotionalEntry::create([
                'user_id' => $student->id,
                'entry_text' => "Private saved entry {$number}",
                'detected_emotion' => 'neutral',
                'ai_response' => 'A supportive response.',
            ]);
        }

        $response = $this->actingAs($student)->get(route('student.entries', ['page' => 2]));
        $response->assertOk()
            ->assertSee('My Entries')
            ->assertSee('Your private history of saved reflections and MAGI conversations.')
            ->assertSee('aria-current="page" aria-label="Page 2"', false);

        $html = (string) $response->getContent();
        $this->assertSame(2, substr_count($html, 'aria-label="Saved entries pagination"'));
        $this->assertSame(2, substr_count($html, 'aria-label="Go to previous page"'));
        $this->assertSame(0, substr_count($html, 'aria-label="Go to next page"'));
        $this->assertSame(2, substr_count($html, 'aria-label="No next page"'));
        $this->assertSame(2, substr_count($html, 'class="pagination-wrapper"'));
        $this->assertStringNotContainsString('Â«', $html);
        $this->assertStringNotContainsString('Â»', $html);
    }

    public function test_my_entries_escapes_stored_ai_response_markup(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'A private test entry',
            'detected_emotion' => 'neutral',
            'ai_response' => '<script>alert("stored markup")</script>',
        ]);

        $response = $this->actingAs($student)->get(route('student.entries'));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;stored markup&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("stored markup")</script>', false);
    }
}
