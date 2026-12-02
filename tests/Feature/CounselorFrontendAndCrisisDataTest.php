<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\CounselorAlert;
use App\Models\CounselorMessage;
use App\Models\CrisisAlert;
use App\Models\User;
use App\Services\PrivacyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CounselorFrontendAndCrisisDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_messages_workspace_has_no_legacy_student_id_panel(): void
    {
        [$counselor, $student] = $this->assignedStudent();

        $response = $this->actingAs($counselor)->get(route('counselor.messages'));
        $html = $response->getContent();

        $response->assertOk()
            ->assertSee('Messages')
            ->assertSee('Student #' . $student->student_id)
            ->assertSee('data-has-selection="0"', false)
            ->assertSee('id="inputArea"', false)
            ->assertSee('id="readOnlyNotice"', false)
            ->assertSee('id="mcStartVideoCall"', false)
            ->assertSee('id="studentConversations"', false)
            ->assertSee('id="studentList"', false)
            ->assertSee('id="backToConversations"', false)
            ->assertSee('aria-controls="studentConversations"', false)
            ->assertSee('overflow-y:auto;', false)
            ->assertDontSee('conversation-backdrop')
            ->assertDontSee('mobile-conversations-open')
            ->assertSee('counselor-chat.js?v=', false)
            ->assertDontSee('sidebarStudentId')
            ->assertDontSee('Student ID:');

        $this->assertMatchesRegularExpression('/\\.chat-container\\[data-has-selection="0"\\]\\s+\\.chat-panel\\s*\\{\\s*display:none;/s', $html);
        $this->assertMatchesRegularExpression('/\\.chat-container\\[data-has-selection="1"\\]\\s+\\.sidebar-left\\s*\\{\\s*display:none;/s', $html);

        foreach (['studentConversations', 'studentList', 'chatPanel', 'messagesArea', 'messageForm', 'inputArea', 'readOnlyNotice'] as $id) {
            $this->assertSame(1, substr_count($html, 'id="' . $id . '"'), "Expected one #{$id} in the workspace.");
        }

        preg_match('/<div(?=[^>]*id="readOnlyNotice")([^>]*)>/', $html, $noticeMatch);
        $this->assertNotEmpty($noticeMatch);
        $this->assertStringNotContainsString('display:flex', $noticeMatch[0]);
        $this->assertMatchesRegularExpression('/\\.input-area--readonly\\s*\\{\\s*display:none;/s', $html);

        $this->getJson(route('counselor.api.student.messages', $student->id))
            ->assertOk()
            ->assertJsonPath('can_send', true);

        $this->actingAs($counselor)->get(route('counselor.chat', $student->id))
            ->assertOk()
            ->assertSee('messageForm')
            ->assertSee('messagesArea')
            ->assertSee('data-has-selection="1"', false)
            ->assertSee('.chat-container[data-has-selection="1"]', false)
            ->assertSee('.mc-messages-page:has(.chat-container[data-has-selection="1"]) .mc-page-head{', false)
            ->assertSee('height:min(760px,calc(var(--mc-viewport-height, 100dvh) - 100px));', false)
            ->assertSee('mobile-conversations-back', false)
            ->assertSee('aria-label="Back to conversations"', false)
            ->assertSee('id="inputArea"', false)
            ->assertSee('id="readOnlyNotice"', false)
            ->assertSee('id="messageInput"', false)
            ->assertSee('rows="1"', false)
            ->assertSee('min-height:46px;', false)
            ->assertSee('max-height:96px;', false)
            ->assertSee('resizeMessageInput(this)', false)
            ->assertSee('@media (max-width:560px)', false)
            ->assertSee('.mc-header-action#mcStartVideoCall', false)
            ->assertSee('aria-label="Start private video call"', false)
            ->assertSee('minsuanscore-video-call.js?v=', false)
            ->assertSee('iceServers', false)
            ->assertSee('max(10px,env(safe-area-inset-bottom))', false)
            ->assertSee('data-preselect-student', false);
    }

    public function test_inbox_access_metadata_marks_expired_confirmed_appointments_read_only(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        Appointment::create([
            'student_id' => $student->id,
            'counselor_id' => $counselor->id,
            'appointment_date' => now()->subHours(3),
            'status' => 'confirmed',
        ]);

        $this->actingAs($counselor)
            ->getJson(route('counselor.api.student.messages', $student->id))
            ->assertOk()
            ->assertJsonPath('can_send', false)
            ->assertJsonPath('read_only_message', 'This conversation is read-only because the appointment’s messaging window has ended or an outcome has been recorded.');

        $html = $this->actingAs($counselor)
            ->get(route('counselor.chat', $student->id))
            ->assertOk()
            ->getContent();

        preg_match('/<div(?=[^>]*id="readOnlyNotice")([^>]*)>/', $html, $noticeMatch);
        $this->assertNotEmpty($noticeMatch);
        $this->assertStringContainsString('style="display:flex"', $noticeMatch[0]);
    }

    public function test_admin_direct_message_timeline_includes_video_call_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        CounselorMessage::create([
            'student_id' => $student->id,
            'counselor_id' => $admin->id,
            'sender_id' => $student->id,
            'message' => 'Synthetic student-started conversation.',
        ]);
        DB::table('video_calls')->insert([
            'caller_id' => $admin->id,
            'callee_id' => $student->id,
            'status' => 'ended',
            'accepted_at' => now()->subMinutes(4),
            'ended_at' => now()->subMinutes(2),
            'created_at' => now()->subMinutes(5),
            'updated_at' => now()->subMinutes(2),
        ]);

        $this->actingAs($admin)
            ->getJson(route('counselor.api.student.messages', $student->id))
            ->assertOk()
            ->assertJsonCount(1, 'calls')
            ->assertJsonPath('calls.0.type', 'video_call')
            ->assertJsonPath('calls.0.duration_seconds', 120)
            ->assertJsonPath('timeline.0.type', 'video_call')
            ->assertJsonPath('timeline.1.type', 'message');

        $html = $this->actingAs($admin)
            ->get(route('counselor.chat', $student->id))
            ->assertOk()
            ->getContent();

        preg_match('/<div(?=[^>]*id="inputArea")([^>]*)>/', $html, $composerMatch);
        $this->assertNotEmpty($composerMatch);
        $this->assertStringContainsString('style="display:block"', $composerMatch[0]);
        preg_match('/<div(?=[^>]*id="readOnlyNotice")([^>]*)>/', $html, $noticeMatch);
        $this->assertNotEmpty($noticeMatch);
        $this->assertStringNotContainsString('display:flex', $noticeMatch[0]);
    }

    public function test_unassigned_counselor_cannot_open_private_conversation(): void
    {
        $viewer = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($viewer)
            ->get(route('counselor.chat', $student->id))
            ->assertRedirect();
    }

    public function test_dashboard_renders_trusted_crisis_level_and_message_content(): void
    {
        [$counselor, $student] = $this->assignedStudent();

        CrisisAlert::create([
            'student_id' => $student->id,
            'counselor_id' => $counselor->id,
            'crisis_level' => 'critical',
            'crisis_category' => 'synthetic_test',
            'message_content' => 'Synthetic crisis record for dashboard rendering.',
            'ai_response' => 'Synthetic safe response.',
            'is_resolved' => false,
        ]);

        $html = $this->actingAs($counselor)
            ->get(route('counselor.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('CRITICAL', $html);
        $this->assertStringContainsString('Synthetic crisis record for dashboard rendering.', $html);
        $this->assertStringNotContainsString('>Urgent<', $html);
        $this->assertSame(1, substr_count($html, 'data-alert-id='), 'Each crisis incident must render once in the dashboard DOM.');
    }

    public function test_dashboard_renders_distinct_incidents_once_for_the_same_student(): void
    {
        [$counselor, $student] = $this->assignedStudent();

        foreach (['incident-one', 'incident-two'] as $category) {
            CrisisAlert::create([
                'student_id' => $student->id,
                'counselor_id' => $counselor->id,
                'crisis_level' => 'critical',
                'crisis_category' => $category,
                'message_content' => 'Synthetic distinct incident ' . $category,
                'ai_response' => 'Synthetic safe response.',
                'is_resolved' => false,
            ]);
        }

        $html = $this->actingAs($counselor)
            ->get(route('counselor.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertSame(2, substr_count($html, 'data-alert-id='));
        $this->assertStringContainsString('Synthetic distinct incident incident-one', $html);
        $this->assertStringContainsString('Synthetic distinct incident incident-two', $html);
    }

    public function test_dashboard_excludes_alerts_for_non_student_records(): void
    {
        [$counselor, $student] = $this->assignedStudent();
        $nonStudent = User::factory()->create(['role' => 'counselor']);

        CrisisAlert::create([
            'student_id' => $student->id,
            'counselor_id' => $counselor->id,
            'crisis_level' => 'critical',
            'crisis_category' => 'authorized_student',
            'message_content' => 'Authorized student incident.',
            'ai_response' => 'Synthetic safe response.',
            'is_resolved' => false,
        ]);
        CrisisAlert::create([
            'student_id' => $nonStudent->id,
            'counselor_id' => $counselor->id,
            'crisis_level' => 'critical',
            'crisis_category' => 'non_student_record',
            'message_content' => 'Should not be exposed on a student crisis dashboard.',
            'ai_response' => 'Synthetic safe response.',
            'is_resolved' => false,
        ]);

        $this->actingAs($counselor)
            ->get(route('counselor.dashboard'))
            ->assertOk()
            ->assertSee('Authorized student incident.')
            ->assertDontSee('Should not be exposed on a student crisis dashboard.');
    }

    public function test_monitoring_queue_excludes_another_counselors_consented_student(): void
    {
        [$counselor, $student] = $this->assignedStudent();
        $otherCounselor = User::factory()->create(['role' => 'counselor']);
        $otherStudent = User::factory()->create(['role' => 'student', 'student_id' => '00999']);
        Appointment::create([
            'student_id' => $otherStudent->id,
            'counselor_id' => $otherCounselor->id,
            'appointment_date' => now()->addDay(),
            'status' => 'confirmed',
        ]);
        app(PrivacyService::class)->updateSettings($otherStudent->id, [
            'share_with_counselor' => true,
            'consent_policy_version' => config('privacy.consent_policy_version'),
        ]);
        CounselorAlert::create([
            'student_id' => $otherStudent->id,
            'alert_type' => 'wellbeing_concern',
            'severity' => 'high',
            'message' => 'Private alert for another counselor.',
            'status' => 'pending',
            'created_at' => now(),
        ]);

        $this->actingAs($counselor)
            ->get(route('counselor.mental-health-monitoring'))
            ->assertOk()
            ->assertDontSee('Private alert for another counselor.');
    }

    public function test_monitoring_queue_honors_explicit_alert_counselor_scope(): void
    {
        [$counselor, $student] = $this->assignedStudent();
        $otherCounselor = User::factory()->create(['role' => 'counselor']);
        Appointment::create([
            'student_id' => $student->id,
            'counselor_id' => $otherCounselor->id,
            'appointment_date' => now()->addDays(2),
            'status' => 'confirmed',
        ]);
        app(PrivacyService::class)->updateSettings($student->id, [
            'share_with_counselor' => true,
            'consent_policy_version' => config('privacy.consent_policy_version'),
        ]);
        CounselorAlert::create([
            'student_id' => $student->id,
            'counselor_id' => $otherCounselor->id,
            'alert_type' => 'wellbeing_concern',
            'severity' => 'high',
            'message' => 'Explicitly assigned to another counselor.',
            'status' => 'pending',
            'created_at' => now(),
        ]);

        $this->actingAs($counselor)
            ->get(route('counselor.mental-health-monitoring'))
            ->assertOk()
            ->assertDontSee('Explicitly assigned to another counselor.');
    }

    public function test_monitoring_queue_is_authorized_and_empty_states_are_safe(): void
    {
        [$counselor, $student] = $this->assignedStudent();
        app(PrivacyService::class)->updateSettings($student->id, [
            'share_with_counselor' => true,
            'consent_policy_version' => config('privacy.consent_policy_version'),
        ]);

        CounselorAlert::create([
            'student_id' => $student->id,
            'alert_type' => 'wellbeing_concern',
            'severity' => 'high',
            'message' => 'Synthetic non-clinical wellbeing indicator.',
            'status' => 'pending',
            'created_at' => now(),
        ]);

        $this->actingAs($counselor)
            ->get(route('counselor.mental-health-monitoring'))
            ->assertOk()
            ->assertSee('HIGH')
            ->assertSee('Synthetic non-clinical wellbeing indicator.')
            ->assertSee('Student #' . $student->student_id)
            ->assertDontSee('Depression Risk Score');
    }

    private function assignedStudent(): array
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student', 'student_id' => '00665']);

        Appointment::create([
            'student_id' => $student->id,
            'counselor_id' => $counselor->id,
            'appointment_date' => now()->addDay(),
            'status' => 'confirmed',
        ]);

        return [$counselor, $student];
    }
}