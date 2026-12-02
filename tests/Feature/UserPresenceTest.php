<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\CounselorMessage;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPresenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_heartbeat_updates_last_seen_and_online_status_expires(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        UserProfile::create([
            'user_id' => $admin->id,
            'last_seen_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($admin)->postJson(route('counselor.presence.ping'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(
            UserProfile::where('user_id', $admin->id)->firstOrFail()->last_seen_at->greaterThanOrEqualTo(now()->subSeconds(5))
        );

        $this->actingAs($student)
            ->getJson(route('student.presence.index', ['user_ids' => [$admin->id]]))
            ->assertOk()
            ->assertJsonPath("presence.{$admin->id}.online", true);

        UserProfile::where('user_id', $admin->id)->update(['last_seen_at' => now()->subMinutes(2)]);

        $staleResponse = $this->getJson(route('student.presence.index', ['user_ids' => [$admin->id]]))
            ->assertOk()
            ->assertJsonPath("presence.{$admin->id}.online", false);
        $this->assertStringContainsString('private', $staleResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $staleResponse->headers->get('Cache-Control'));
    }

    public function test_students_can_only_check_presence_of_chat_eligible_counselors(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);
        $assignedCounselor = User::factory()->create(['role' => 'counselor']);
        $unassignedCounselor = User::factory()->create(['role' => 'counselor']);

        Appointment::create([
            'student_id' => $student->id,
            'counselor_id' => $assignedCounselor->id,
            'appointment_date' => now()->addDay(),
            'status' => 'confirmed',
        ]);

        UserProfile::create(['user_id' => $admin->id, 'last_seen_at' => now()]);
        UserProfile::create(['user_id' => $assignedCounselor->id, 'last_seen_at' => now()]);
        UserProfile::create(['user_id' => $unassignedCounselor->id, 'last_seen_at' => now()]);

        $this->actingAs($student)
            ->getJson(route('student.presence.index', [
                'user_ids' => [$admin->id, $assignedCounselor->id, $unassignedCounselor->id],
            ]))
            ->assertOk()
            ->assertJsonPath("presence.{$admin->id}.online", true)
            ->assertJsonPath("presence.{$assignedCounselor->id}.online", true)
            ->assertJsonPath("presence.{$unassignedCounselor->id}.online", false);
    }

    public function test_counselor_presence_is_scoped_to_appointment_or_student_started_admin_chat(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $studentWithAppointment = User::factory()->create(['role' => 'student']);
        $studentWithChat = User::factory()->create(['role' => 'student']);
        $unrelatedStudent = User::factory()->create(['role' => 'student']);

        Appointment::create([
            'student_id' => $studentWithAppointment->id,
            'counselor_id' => $admin->id,
            'appointment_date' => now()->addDay(),
            'status' => 'pending',
        ]);
        CounselorMessage::create([
            'student_id' => $studentWithChat->id,
            'counselor_id' => $admin->id,
            'sender_id' => $studentWithChat->id,
            'message' => 'Synthetic student-started thread.',
        ]);

        UserProfile::create(['user_id' => $studentWithAppointment->id, 'last_seen_at' => now()]);
        UserProfile::create(['user_id' => $studentWithChat->id, 'last_seen_at' => now()]);
        UserProfile::create(['user_id' => $unrelatedStudent->id, 'last_seen_at' => now()]);

        $this->actingAs($admin)
            ->getJson(route('counselor.presence.index', [
                'user_ids' => [$studentWithAppointment->id, $studentWithChat->id, $unrelatedStudent->id],
            ]))
            ->assertOk()
            ->assertJsonPath("presence.{$studentWithAppointment->id}.online", true)
            ->assertJsonPath("presence.{$studentWithChat->id}.online", true)
            ->assertJsonPath("presence.{$unrelatedStudent->id}.online", false);
    }

    public function test_presence_endpoints_require_the_correct_authenticated_role(): void
    {
        $this->postJson(route('student.presence.ping'))->assertUnauthorized();

        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)
            ->postJson(route('counselor.presence.ping'))
            ->assertForbidden();
    }

    public function test_admin_counselor_workspaces_render_roomier_composer_and_compact_search(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('counselor.appointments'))
            ->assertOk()
            ->assertSee('.ca-card-copy strong{font-size:13px}', false)
            ->assertSee('.ca-detail{gap:8px;margin-top:8px;font-size:12px}', false);

        $this->get(route('counselor.messages'))
            ->assertOk()
            ->assertSee('grid-template-columns:260px minmax(0,1fr)', false)
            ->assertSee('.mc-search input{', false)
            ->assertSee('min-height:88px', false)
            ->assertSee('data-presence-endpoint="' . route('counselor.presence.index') . '"', false)
            ->assertSee('user-presence.js', false);
    }
}
