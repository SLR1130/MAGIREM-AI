<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensitiveResponseCachingTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_home_and_insights_are_not_storable(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        foreach (['/', '/student/insights'] as $path) {
            $response = $this->actingAs($student)->get($path)->assertOk();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $response->assertHeader('Pragma', 'no-cache');
        }
    }

    public function test_login_response_does_not_cache_session_csrf_state(): void
    {
        $response = $this->get('/login')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
