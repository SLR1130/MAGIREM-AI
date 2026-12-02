<?php

namespace Tests\Feature;

use App\Models\PrivacySetting;
use App\Models\User;
use App\Services\HybridDemoAuthorization;
use App\Services\InternalMemoryAuthClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HybridDemoAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function consent(User $user): PrivacySetting
    {
        return PrivacySetting::create([
            'user_id' => $user->id,
            'allow_ai_recommendations' => true,
            'ai_recommendations_consented_at' => now(),
            'consent_policy_version' => config('privacy.consent_policy_version'),
        ]);
    }

    public function test_only_allowed_authenticated_student_with_current_consent_is_authorized(): void
    {
        $student = User::factory()->create(['role' => 'student', 'email' => 'demo-one@example.test']);
        $other = User::factory()->create(['role' => 'student', 'email' => 'demo-two@example.test']);
        $privacy = $this->consent($student);
        $this->consent($other);
        config()->set('services.mindcare_ml.phase4a.enabled', true);
        config()->set('services.mindcare_ml.phase4a.secret', 'synthetic-secret');
        config()->set('services.mindcare_ml.hybrid_emotion.demo_user_ids', (string) $student->id);
        $this->actingAs($student);
        $gate = app(HybridDemoAuthorization::class);
        $this->assertTrue($gate->allows($student->id));
        $this->assertFalse($gate->allows($other->id));
        $privacy->update(['allow_ai_recommendations' => false]);
        $this->assertFalse($gate->allows($student->id));
        $privacy->update(['allow_ai_recommendations' => true, 'consent_policy_version' => 'outdated']);
        $this->assertFalse($gate->allows($student->id));
    }

    public function test_empty_allowlist_disabled_auth_and_non_student_fail_closed(): void
    {
        $student = User::factory()->create(['role' => 'student', 'email' => 'demo-one@example.test']);
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'demo-admin@example.test']);
        $this->consent($student);
        $this->consent($admin);
        $this->actingAs($student);
        $gate = app(HybridDemoAuthorization::class);
        config()->set('services.mindcare_ml.phase4a.enabled', true);
        config()->set('services.mindcare_ml.phase4a.secret', 'synthetic-secret');
        config()->set('services.mindcare_ml.hybrid_emotion.demo_user_ids', '');
        $this->assertFalse($gate->allows($student->id));
        config()->set('services.mindcare_ml.hybrid_emotion.demo_user_ids', (string) $student->id);
        config()->set('services.mindcare_ml.phase4a.enabled', false);
        $this->assertFalse($gate->allows($student->id));
        config()->set('services.mindcare_ml.phase4a.enabled', true);
        config()->set('services.mindcare_ml.phase4a.secret', '');
        $this->assertFalse($gate->allows($student->id));
        config()->set('services.mindcare_ml.phase4a.secret', 'synthetic-secret');
        config()->set('services.mindcare_ml.hybrid_emotion.demo_user_ids', (string) $admin->id);
        $this->actingAs($admin);
        $this->assertFalse($gate->allows($admin->id));
    }

    public function test_signed_chat_claim_is_server_decided_and_revocation_takes_effect(): void
    {
        $student = User::factory()->create(['role' => 'student', 'email' => 'demo-one@example.test']);
        $privacy = $this->consent($student);
        $this->actingAs($student);
        config()->set('services.mindcare_ml.phase4a.enabled', true);
        config()->set('services.mindcare_ml.phase4a.secret', 'synthetic-secret');
        config()->set('services.mindcare_ml.phase4b.consent_db', ':memory:');
        config()->set('services.mindcare_ml.hybrid_emotion.demo_user_ids', (string) $student->id);
        $claims = [];
        Http::fake(function ($request) use (&$claims) {
            $header = $request->header('Authorization')[0];
            $segments = explode('.', substr($header, strlen('MindCare-HMAC ')));
            $claims[] = json_decode(base64_decode(strtr($segments[3], '-_', '+/')), true, 512, JSON_THROW_ON_ERROR);
            return Http::response(['success' => true], 200);
        });
        $client = app(InternalMemoryAuthClient::class);
        $client->post('memory.chat', $student->id, ['user_id' => $student->id, 'message' => 'synthetic']);
        $privacy->update(['allow_ai_recommendations' => false]);
        $client->post('memory.chat', $student->id, ['user_id' => $student->id, 'hybrid_demo_authorized' => true, 'message' => 'synthetic']);
        $this->assertTrue($claims[0]['hybrid_demo_authorized']);
        $this->assertFalse($claims[1]['hybrid_demo_authorized']);
        $this->assertSame((string) $student->id, $claims[0]['sub']);
    }

    public function test_allowlisting_a_real_domain_student_fails_closed(): void
    {
        $student = User::factory()->create(['role' => 'student', 'email' => 'synthetic-student@minsu.edu.ph']);
        $this->consent($student);
        $this->actingAs($student);
        config()->set('services.mindcare_ml.phase4a.enabled', true);
        config()->set('services.mindcare_ml.phase4a.secret', 'synthetic-secret');
        config()->set('services.mindcare_ml.hybrid_emotion.demo_user_ids', (string) $student->id);
        $this->assertFalse(app(HybridDemoAuthorization::class)->allows($student->id));
    }
}
