<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PrivacyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAiSetupGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_student_gets_clear_ai_setup_steps_and_chat_is_disabled_until_opt_in(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($student)->get(route('student.ai-chat'));

        $response->assertOk()
            ->assertSee('viewport-fit=cover', false)
            ->assertSee('id="chatConsentGuide"', false)
            ->assertSee('Turn on MAGI AI to start chatting')
            ->assertSee('Open Settings and choose Privacy & AI')
            ->assertSee('Turn on AI Recommendations, then save your settings')
            ->assertSee(route('student.settings') . '#privacy', false)
            ->assertSee('id="chatInput"', false)
            ->assertSee('aiConsentRequired = true', false);

        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*\bid="sendButton")(?=[^>]*\bdisabled\b)[^>]*>/i', $response->getContent());
    }

    public function test_consented_student_can_chat_without_the_setup_guide_blocking_composer(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        app(PrivacyService::class)->updateSettings($student->id, [
            'allow_ai_recommendations' => true,
            'consent_policy_version' => config('privacy.consent_policy_version'),
        ]);

        $response = $this->actingAs($student)->get(route('student.ai-chat'));

        $response->assertOk()
            ->assertSee('window.visualViewport', false)
            ->assertSee('safe-area-inset-bottom', false)
            ->assertSee('aiConsentRequired = false', false);

        $this->assertMatchesRegularExpression('/<aside\b(?=[^>]*\bid="chatConsentGuide")(?=[^>]*\bhidden\b)[^>]*>/i', $response->getContent());

        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*\bid="sendButton")[^>]*>/i', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/<button\b(?=[^>]*\bid="sendButton")(?=[^>]*\bdisabled\b)[^>]*>/i', $response->getContent());
    }

    public function test_settings_explains_how_to_enable_magi_without_showing_fake_disabled_actions(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->get(route('student.settings'))
            ->assertOk()
            ->assertSee('Privacy & AI')
            ->assertSee('MAGI chat is currently off')
            ->assertSee('Off · turn on and save to use AI chat')
            ->assertSee('Save Privacy Settings')
            ->assertDontSee('Delete All Data')
            ->assertDontSee('Download My Data');
    }
}
