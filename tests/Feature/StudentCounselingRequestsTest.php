<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\CounselorMessage;
use App\Models\Notification;
use App\Models\User;
use App\Services\AppointmentLifecycleService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class StudentCounselingRequestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_requests_page_uses_central_lifecycle_states_and_scopes_records(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor', 'name' => 'Synthetic Counselor']);

        $this->appointment($student, $counselor, 'pending', now()->addDays(2));
        $this->appointment($student, $counselor, 'confirmed', now()->addDay());
        $this->appointment($student, $counselor, 'confirmed', now()->subHours(3));
        $this->appointment($student, $counselor, 'completed', now()->subDays(2), [
            'session_outcome' => 'completed',
        ]);
        $this->appointment($student, $counselor, 'confirmed', now()->subDays(2), [
            'session_outcome' => 'student_no_show',
            'outcome_reason' => 'Synthetic authorized reason',
        ]);
        $this->appointment($student, $counselor, 'cancelled', now()->addDays(3));
        $this->appointment($otherStudent, $counselor, 'pending', now()->addDays(2), [
            'description' => 'Must not appear for another student.',
        ]);

        $response = $this->actingAs($student)->get(route('student.counseling-requests'));

        $response->assertOk()
            ->assertSee('Pending approval')
            ->assertSee('Confirmed')
            ->assertSee('Needs review')
            ->assertSee('Completed')
            ->assertSee('Not held')
            ->assertSee('Cancelled')
            ->assertDontSee('Must not appear for another student.');

        $response->assertSee('Messaging paused for review')
            ->assertSee('History is read-only')
            ->assertSee('Request another');
    }

    public function test_confirmed_future_appointment_shows_early_video_call_availability(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor']);
        $this->appointment($student, $counselor, 'confirmed', now()->addDay());

        $this->actingAs($student)->get(route('student.counseling-requests'))
            ->assertOk()
            ->assertSee('Video call may start early or during the session')
            ->assertSee('Video calls may start early and remain available through the scheduled grace period.');
    }

    public function test_directory_request_populates_required_pending_appointment_date(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor', 'is_active' => true, 'status' => 'active']);

        $this->actingAs($student)->post(route('student.counseling-request'), [
            'counselor_id' => $counselor->id,
            'category' => 'academic',
            'description' => 'Synthetic request without a preferred date.',
        ])->assertRedirect();

        $appointment = Appointment::where('student_id', $student->id)->latest('id')->first();
        $this->assertNotNull($appointment);
        $this->assertNotNull($appointment->appointment_date);
        $this->assertSame('pending', $appointment->status);
    }

    public function test_admins_are_listed_as_head_counselors_and_can_receive_direct_student_messages(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Synthetic Head Counselor']);
        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'name' => 'Inactive Admin', 'is_active' => false]);

        $this->actingAs($student)
            ->get(route('student.counselor-directory'))
            ->assertOk()
            ->assertSee('Synthetic Head Counselor')
            ->assertSee('Head Counselor')
            ->assertDontSee('Inactive Admin');

        $this->get(route('student.counselor-chat'))
            ->assertOk()
            ->assertSee('Synthetic Head Counselor')
            ->assertSee('Head Counselor');

        $this->getJson(route('student.counselor.messages', $admin->id))
            ->assertOk()
            ->assertJsonPath('messages', []);

        $this->postJson(route('student.send-message'), [
            'counselor_id' => $admin->id,
            'message' => 'Synthetic student-initiated message to Guidance.',
        ])->assertCreated();

        $message = CounselorMessage::where('student_id', $student->id)
            ->where('counselor_id', $admin->id)
            ->where('sender_id', $student->id)
            ->firstOrFail();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'message',
            'title' => 'New message from ' . $student->name,
            'link' => route('counselor.chat', ['studentId' => $student->id]),
        ]);

        $this->actingAs($admin)
            ->get(route('counselor.dashboard'))
            ->assertOk()
            ->assertSee('Head Counselor');

        $this->get(route('counselor.messages'))
            ->assertOk()
            ->assertSee('Student #' . $student->student_id);

        $this->get(route('counselor.chat', $student->id))
            ->assertOk();

        $this->getJson(route('counselor.api.student.messages', $student->id))
            ->assertOk()
            ->assertJsonFragment(['message' => $message->message]);

        $this->postJson(route('counselor.send-message', $student->id), [
            'message' => 'Synthetic admin reply.',
        ])->assertCreated();

        $this->getJson(route('counselor.api.student.messages', $student->id))
            ->assertOk()
            ->assertJsonFragment(['message' => 'Synthetic admin reply.']);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $student->id,
            'type' => 'message',
            'title' => 'New message from ' . $admin->name,
            'link' => route('student.counselor-chat'),
        ]);
    }

    public function test_admin_can_receive_and_confirm_a_counseling_appointment_request(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($student)->post(route('student.counseling-request'), [
            'counselor_id' => $admin->id,
            'category' => 'academic',
            'description' => 'Synthetic request for an appointment with Guidance.',
        ])->assertRedirect();

        $appointment = Appointment::where('student_id', $student->id)->latest('id')->firstOrFail();
        $this->assertSame($admin->id, $appointment->counselor_id);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'appointment',
            'title' => 'New appointment request',
        ]);

        $this->actingAs($admin)->get(route('counselor.appointments'))->assertOk();
        $this->post(route('counselor.appointments.confirm', $appointment), [
            'appointment_date' => now()->timezone(config('appointments.timezone'))->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'counselor_id' => $admin->id,
            'status' => 'confirmed',
        ]);
    }

    public function test_new_requests_notify_only_eligible_counselors_without_private_details(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $assigned = User::factory()->create(['role' => 'counselor', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'counselor', 'is_active' => true]);
        $inactive = User::factory()->create(['role' => 'counselor', 'is_active' => false]);
        $pending = User::factory()->create(['role' => 'counselor', 'is_active' => true, 'approval_status' => 'pending']);

        $this->actingAs($student)->post(route('student.counseling-request'), [
            'counselor_id' => $assigned->id,
            'category' => 'academic',
            'description' => 'Synthetic sensitive appointment concern.',
        ])->assertRedirect();
        $appointment = Appointment::where('student_id', $student->id)->latest('id')->firstOrFail();
        $notice = Notification::where('user_id', $assigned->id)->where('title', 'New appointment request')->firstOrFail();
        $this->assertStringNotContainsString('Synthetic sensitive', $notice->message);
        $this->assertDatabaseMissing('notifications', ['user_id' => $other->id, 'link' => $notice->link]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $inactive->id, 'link' => $notice->link]);
        NotificationService::appointmentRequested($appointment);
        $this->assertSame(1, Notification::where('user_id', $assigned->id)->where('link', $notice->link)->count());
        $this->actingAs($assigned)->getJson(route('counselor.notifications.get'))
            ->assertOk()->assertJsonFragment(['id' => $notice->id, 'title' => 'New appointment request']);
        $this->get($notice->link)->assertOk();

        $this->actingAs($student)->post(route('student.request-appointment.submit'), [
            'category' => 'academic',
            'reason' => 'Synthetic unassigned appointment request.',
        ])->assertRedirect();
        $unassigned = Appointment::where('student_id', $student->id)->latest('id')->firstOrFail();
        $link = route('counselor.appointments', ['request' => $unassigned->id], false);
        $this->assertDatabaseHas('notifications', ['user_id' => $assigned->id, 'link' => $link]);
        $this->assertDatabaseHas('notifications', ['user_id' => $other->id, 'link' => $link]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $inactive->id, 'link' => $link]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $pending->id, 'link' => $link]);
    }

    public function test_status_filter_returns_only_requested_display_state(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor']);

        $this->appointment($student, $counselor, 'confirmed', now()->subHours(3));
        $this->appointment($student, $counselor, 'pending', now()->addDay());

        $response = $this->actingAs($student)->get(route('student.counseling-requests', ['status' => 'needs_review']));

        $response->assertOk()
            ->assertSee('Needs review')
            ->assertDontSee('Awaiting approval');
    }

    public function test_persisted_needs_review_outcome_remains_needs_review(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor']);
        $this->appointment($student, $counselor, 'confirmed', now()->subDays(2), [
            'session_outcome' => 'needs_review',
            'outcome_reason' => 'Synthetic review hold',
        ]);

        $response = $this->actingAs($student)->get(route('student.counseling-requests'));

        $response->assertOk()->assertSee('Needs review')->assertSee('Messaging paused for review');
    }
    public function test_confirmation_notifies_only_owner_once_with_safe_schedule_details(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor', 'name' => 'Maria Santos']);
        $appointment = $this->appointment($student, $counselor, 'pending', now()->addDay());

        $this->actingAs($counselor)->post(route('counselor.appointments.confirm', $appointment), [
            'appointment_date' => now()->timezone(config('appointments.timezone'))->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $studentQuery = Notification::where('user_id', $student->id)
            ->where('title', 'Appointment confirmed');

        $this->assertSame(1, $studentQuery->count());
        $notification = $studentQuery->first();
        $this->assertStringContainsString('Maria Santos', $notification->message);
        $this->assertStringNotContainsString('Synthetic private concern', $notification->message);
        $this->assertStringContainsString('appointment_id='.$appointment->id, $notification->link);

        $this->assertSame(0, Notification::where('user_id', $otherStudent->id)
            ->where('title', 'Appointment confirmed')->count());

        NotificationService::appointmentConfirmed($appointment->fresh(['student', 'counselor']));

        $this->assertSame(1, $studentQuery->count());
    }

    public function test_verified_failure_notifies_owner_once_without_reason_disclosure(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor']);
        $appointment = $this->appointment($student, $counselor, 'confirmed', now()->subHours(3), [
            'session_outcome' => 'student_no_show',
            'outcome_reason' => 'Private internal verification note',
        ]);

        NotificationService::appointmentFailed($appointment->fresh(['student', 'counselor']));
        NotificationService::appointmentFailed($appointment->fresh(['student', 'counselor']));

        $query = Notification::where('user_id', $student->id)
            ->where('title', 'Appointment not held');

        $this->assertSame(1, $query->count());
        $this->assertStringNotContainsString('Private internal verification note', $query->first()->message);
        $this->assertSame(0, Notification::where('user_id', $otherStudent->id)
            ->where('title', 'Appointment not held')->count());
    }

    public function test_failed_transition_does_not_create_notification_when_transaction_rolls_back(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor']);
        $appointment = $this->appointment($student, $counselor, 'pending', now()->addDay());
        $before = Notification::count();

        try {
            DB::transaction(function () use ($appointment): void {
                $appointment->update(['status' => 'confirmed']);
                throw new RuntimeException('Synthetic transition rollback');
            });
        } catch (RuntimeException) {
            // Expected synthetic rollback.
        }

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'pending',
        ]);
        $this->assertSame($before, Notification::count());
    }

    private function appointment(User $student, User $counselor, string $status, $date, array $extra = []): Appointment
    {
        return Appointment::create(array_merge([
            'student_id' => $student->id,
            'counselor_id' => $counselor->id,
            'category' => 'academic',
            'description' => 'Synthetic appointment request.',
            'appointment_date' => $date,
            'preferred_date' => $date,
            'status' => $status,
        ], $extra));
    }
}
