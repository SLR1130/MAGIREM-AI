<?php

namespace Tests\Feature;

use App\Models\EmotionalEntry;
use App\Models\PrivacySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEmotionAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_reports_show_category_aggregates_only_for_current_analytics_consent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $consentingStudent = User::factory()->create(['role' => 'student']);
        $privateStudent = User::factory()->create(['role' => 'student']);

        $this->grantAnalyticsConsent($consentingStudent);

        EmotionalEntry::create([
            'user_id' => $consentingStudent->id,
            'entry_text' => 'synthetic consenting entry',
            'detected_emotion' => 'joy',
            'confidence_score' => 80,
            'detailed_emotion_key' => 'happiness_joy',
            'emotion_category_key' => 'positive_wellbeing',
            'emotion_classification_source' => 'trained_model',
            'emotion_taxonomy_version' => '1.0.0',
        ]);
        EmotionalEntry::create([
            'user_id' => $privateStudent->id,
            'entry_text' => 'synthetic private entry',
            'detected_emotion' => 'sadness',
            'confidence_score' => 90,
            'detailed_emotion_key' => 'sadness',
            'emotion_category_key' => 'sadness_disconnection',
            'emotion_classification_source' => 'trained_model',
            'emotion_taxonomy_version' => '1.0.0',
        ]);

        config()->set('privacy.analytics_min_group_size', 1);

        $this->actingAs($admin)
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Positive &amp; Well-being', false)
            ->assertSee('1 of 1 consented entries have taxonomy metadata', false)
            ->assertSee('Denominator: consenting classified messages', false);
    }

    public function test_small_consenting_groups_are_suppressed_from_category_counts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $this->grantAnalyticsConsent($student);

        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'synthetic small group entry',
            'detected_emotion' => 'joy',
            'confidence_score' => 80,
            'detailed_emotion_key' => 'happiness_joy',
            'emotion_category_key' => 'positive_wellbeing',
        ]);

        config()->set('privacy.analytics_min_group_size', 2);

        $this->actingAs($admin)
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Suppressed for privacy', false)
            ->assertSee('Categories with fewer than 2 consenting students are suppressed.', false);
    }

    public function test_gemma_shadow_records_stay_out_of_admin_until_explicit_gate(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $this->grantAnalyticsConsent($student);

        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'synthetic trained entry',
            'detected_emotion' => 'joy',
            'confidence_score' => 80,
            'detailed_emotion_key' => 'happiness_joy',
            'emotion_category_key' => 'positive_wellbeing',
            'emotion_classification_source' => 'trained_model',
        ]);
        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'synthetic shadow entry',
            'detected_emotion' => 'joy',
            'confidence_score' => 80,
            'detailed_emotion_key' => 'excitement',
            'emotion_category_key' => 'positive_wellbeing',
            'emotion_classification_source' => 'gemma_shadow',
            'detailed_emotion_status' => 'clear',
        ]);

        config()->set('privacy.analytics_min_group_size', 1);
        config()->set('services.mindcare_ml.detailed_emotion_shadow.admin_enabled', false);
        $this->actingAs($admin)
            ->get(route('admin.reports'))
            ->assertSee('1 of 1 consented entries have taxonomy metadata', false);

        config()->set('services.mindcare_ml.detailed_emotion_shadow.admin_enabled', true);
        $this->actingAs($admin)
            ->get(route('admin.reports'))
            ->assertSee('2 of 2 consented entries have taxonomy metadata', false);
    }

    public function test_goemotions_metrics_use_consent_and_label_occurrences(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $this->grantAnalyticsConsent($student);

        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'synthetic GoEmotions entry',
            'detected_emotion' => 'sadness',
            'emotion_classification_source' => 'hybrid',
            'goemotions_status' => 'ok',
            'goemotions_labels' => ['sadness', 'nervousness'],
            'goemotions_scores' => ['sadness' => 0.81, 'nervousness' => 0.72],
            'goemotions_inference_ms' => 14.5,
            'emotion_uncertainty' => 0.34,
            'hybrid_emotion_source' => 'hybrid',
            'hybrid_emotion_disagreement' => true,
        ]);

        config()->set('privacy.analytics_min_group_size', 1);

        $this->actingAs($admin)
            ->get(route('admin.reports', ['source' => 'goemotions']))
            ->assertOk()
            ->assertSee('GoEmotions secondary cues', false)
            ->assertSee('GoEmotions top-label mix', false)
            // The header counts classified messages; the label list below
            // now separately reports only threshold-selected secondary cues.
            ->assertSee('1 analyzed', false)
            ->assertSee('nervousness', false)
            ->assertSee('Secondary GoEmotions cue occurrence', false)
            ->assertSee('Average inference: 14.50 ms', false)
            ->assertSee('1 entry in this report carries an uncertainty marker. The estimates are not calibrated.', false)
            ->assertSee('Model disagreement: 1', false);
    }

    public function test_hybrid_source_filter_shows_only_records_where_the_primary_changed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $this->grantAnalyticsConsent($student);

        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'synthetic primary override record',
            'detected_emotion' => 'sadness',
            'confidence_score' => 62,
            'detailed_emotion_key' => 'sadness',
            'emotion_category_key' => 'sadness_disconnection',
            'emotion_classification_source' => 'hybrid',
            'goemotions_status' => 'ok',
            'goemotions_labels' => ['sadness'],
            'hybrid_emotion_primary' => 'sadness',
            'hybrid_emotion_source' => 'hybrid',
            'hybrid_emotion_disagreement' => true,
        ]);
        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'synthetic same-label agreement record',
            'detected_emotion' => 'joy',
            'confidence_score' => 82,
            'detailed_emotion_key' => 'happiness_joy',
            'emotion_category_key' => 'positive_wellbeing',
            'emotion_classification_source' => 'trained_model',
            'goemotions_status' => 'ok',
            'goemotions_labels' => ['joy'],
            'hybrid_emotion_primary' => 'happiness_joy',
            'hybrid_emotion_source' => 'hybrid',
            'hybrid_emotion_disagreement' => false,
        ]);

        config()->set('privacy.analytics_min_group_size', 1);

        $this->actingAs($admin)
            ->get(route('admin.reports', ['source' => 'hybrid']))
            ->assertOk()
            ->assertSee('1 of 1 consented entries have taxonomy metadata', false)
            ->assertSee('Primary changes: 1 · Base pipeline retained: 0', false);
    }

    public function test_admin_dashboard_separates_primary_overrides_from_base_pipeline_outputs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $this->grantAnalyticsConsent($student);

        foreach ([
            ['sadness', 'sadness', 'hybrid', 0.3],
            ['joy', 'happiness_joy', 'trained_model', null],
        ] as [$emotion, $primary, $source, $uncertainty]) {
            EmotionalEntry::create([
                'user_id' => $student->id,
                'entry_text' => 'synthetic dashboard classifier record',
                'detected_emotion' => $emotion,
                'confidence_score' => 70,
                'detailed_emotion_key' => $emotion === 'joy' ? 'happiness_joy' : $emotion,
                'emotion_category_key' => $emotion === 'joy' ? 'positive_wellbeing' : 'sadness_disconnection',
                'emotion_classification_source' => $source,
                'goemotions_status' => 'ok',
                'goemotions_labels' => [$emotion],
                'hybrid_emotion_primary' => $primary,
                'emotion_uncertainty' => $uncertainty,
            ]);
        }

        config()->set('privacy.analytics_min_group_size', 1);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Primary emotion outputs', false)
            ->assertSee('Uncertainty marker: 1 entry.', false)
            ->assertSee('GoEmotions changed the primary on 1 of 2 messages; the base pipeline remained primary on 1.', false);
    }

    public function test_admin_dashboard_suppresses_model_contribution_for_small_groups(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $this->grantAnalyticsConsent($student);

        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'synthetic small-group classifier record',
            'detected_emotion' => 'sadness',
            'confidence_score' => 70,
            'detailed_emotion_key' => 'sadness',
            'emotion_category_key' => 'sadness_disconnection',
            'emotion_classification_source' => 'hybrid',
            'goemotions_status' => 'ok',
            'goemotions_labels' => ['sadness'],
            'hybrid_emotion_primary' => 'sadness',
            'emotion_uncertainty' => 0.3,
        ]);
        config()->set('privacy.analytics_min_group_size', 2);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Model-contribution counts are hidden until at least 2 consenting students are represented.', false)
            ->assertSee('Uncertainty-marker count is hidden for a small group.', false)
            ->assertDontSee('GoEmotions changed the primary on', false);
    }

    public function test_native_distribution_and_language_filters_use_only_stored_compatibility(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $students = User::factory()->count(3)->create(['role' => 'student']);
        foreach ($students as $student) {
            $this->grantAnalyticsConsent($student);
        }
        foreach ([
            ['admiration', 'english', 'english'],
            ['gratitude', 'taglish', 'experimental_non_english'],
            ['pride', null, null],
        ] as $index => [$label, $language, $compatibility]) {
            EmotionalEntry::create([
                'user_id' => $students[$index]->id,
                'entry_text' => 'synthetic native label '.$index,
                'detected_emotion' => 'joy',
                'goemotions_status' => 'ok',
                'goemotions_labels' => [$label],
                'goemotions_input_language' => $language,
                'goemotions_language_compatibility' => $compatibility,
                'base_emotion_label' => 'joy',
            ]);
        }
        config()->set('privacy.analytics_min_group_size', 1);

        $all = $this->actingAs($admin)->get(route('admin.reports'))->assertOk();
        $all->assertSee('All 28 native GoEmotions labels', false)
            ->assertSee('Original six-class primary predictions', false)
            ->assertSee('Historical unknown', false);
        $english = $this->actingAs($admin)->get(route('admin.reports', ['go_language' => 'english']))->assertOk();
        $english->assertSee('1 analyzed', false)->assertSee('admiration', false);
        $experimental = $this->actingAs($admin)->get(route('admin.reports', ['go_compatibility' => 'experimental_non_english']))->assertOk();
        $experimental->assertSee('1 analyzed', false)->assertSee('gratitude', false);
        $historical = $this->actingAs($admin)->get(route('admin.reports', ['go_compatibility' => 'unknown']))->assertOk();
        $historical->assertSee('1 analyzed', false)->assertSee('pride', false);
    }

    public function test_rare_failure_disagreement_and_override_counts_stay_suppressed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $students = User::factory()->count(5)->create(['role' => 'student']);
        foreach ($students as $index => $student) {
            $this->grantAnalyticsConsent($student);
            EmotionalEntry::create([
                'user_id' => $student->id,
                'entry_text' => 'synthetic privacy segment '.$index,
                'detected_emotion' => 'joy',
                'confidence_score' => 70,
                'detailed_emotion_key' => 'happiness_joy',
                'emotion_category_key' => 'positive_wellbeing',
                'emotion_classification_source' => $index === 0 ? 'hybrid' : 'trained_model',
                'goemotions_status' => 'ok',
                'goemotions_labels' => ['joy'],
                'goemotions_inference_ms' => $index === 0 ? 15.0 : null,
                'hybrid_emotion_primary' => 'happiness_joy',
                'hybrid_emotion_disagreement' => $index === 0,
            ]);
        }
        EmotionalEntry::create([
            'user_id' => $students[0]->id,
            'entry_text' => 'synthetic single-student model failure',
            'detected_emotion' => 'neutral',
            'goemotions_status' => 'error',
        ]);
        config()->set('privacy.analytics_min_group_size', 5);

        $this->actingAs($admin)->get(route('admin.reports'))->assertOk()
            ->assertSee('Failures: Suppressed', false)
            ->assertSee('Model disagreement: Suppressed', false)
            ->assertSee('Average inference: Suppressed', false)
            ->assertDontSee('Primary changes: 1', false);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('GoEmotions changed the primary on 1', false);
    }

    private function grantAnalyticsConsent(User $student): void
    {
        PrivacySetting::getOrCreateForUser($student->id)->update([
            'share_analytics' => true,
            'share_emotion_data' => true,
            'analytics_consented_at' => now(),
            'consent_policy_version' => config('privacy.consent_policy_version'),
        ]);
    }
}
