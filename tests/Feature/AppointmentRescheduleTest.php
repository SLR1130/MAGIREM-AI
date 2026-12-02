<?php

namespace Tests\Feature;

use App\Jobs\SendStudentActivityEmail;
use App\Models\Appointment;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AppointmentRescheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_admin_can_reschedule_and_student_gets_a_notice_and_email_job(): void
    {
        Queue::fake();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-18 00:00:00', 'UTC'));
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $appointment = Appointment::create([
            'student_id' => $student->id, 'counselor_id' => $admin->id,
            'appointment_date' => '2026-11-20 01:00:00', 'status' => 'confirmed',
        ]);

        $this->actingAs($admin)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => '2026-11-21T14:30', 'reason' => 'Agreed with student',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id,
            'appointment_date' => '2026-11-21 06:30:00', 'status' => 'confirmed', 'counselor_id' => $admin->id]);
        $this->assertDatabaseHas('appointment_status_histories', ['appointment_id' => $appointment->id,
            'changed_by' => $admin->id, 'from_status' => 'confirmed', 'to_status' => 'confirmed']);
        $this->assertDatabaseHas('notifications', ['user_id' => $student->id, 'title' => 'Appointment time updated']);
        Queue::assertPushed(SendStudentActivityEmail::class, 1);

        // Moving back to an earlier schedule is another change, not a duplicate.
        $this->actingAs($admin)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => '2026-11-20T09:00',
        ])->assertSessionHas('success');
        $this->assertSame(2, Notification::where('user_id', $student->id)->where('title', 'Appointment time updated')->count());
        Queue::assertPushed(SendStudentActivityEmail::class, 2);
        $this->actingAs($admin)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => '2026-11-21T14:30',
        ])->assertSessionHas('success');
        $this->assertSame(3, Notification::where('user_id', $student->id)->where('title', 'Appointment time updated')->count());
        Queue::assertPushed(SendStudentActivityEmail::class, 3);
    }

    public function test_unassigned_or_invalid_reschedule_cannot_change_appointment(): void
    {
        Queue::fake();
        $counselor = User::factory()->create(['role' => 'counselor']);
        $other = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $appointment = Appointment::create(['student_id' => $student->id, 'counselor_id' => $counselor->id,
            'appointment_date' => now()->addDays(5), 'status' => 'confirmed']);
        $date = now()->addDays(8)->timezone(config('appointments.timezone'))->format('Y-m-d\TH:i');
        $this->actingAs($other)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => $date,
        ])->assertNotFound();
        $this->actingAs($student)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => $date,
        ])->assertForbidden();
        $this->actingAs($counselor)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => '2000-01-01T09:00',
        ])->assertSessionHasErrors('appointment_date');
        $appointment->update(['status' => 'completed']);
        $this->actingAs($counselor)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => $date,
        ])->assertSessionHasErrors('appointment_date');
        $this->actingAs($counselor)->postJson(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => $date,
        ])->assertUnprocessable()->assertJsonValidationErrors('appointment_date');
        $this->assertDatabaseCount('appointment_status_histories', 0);
        Queue::assertNothingPushed();
    }

    public function test_reschedule_rejects_overlaps_and_does_not_notify_for_unchanged_time(): void
    {
        Queue::fake();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-18 00:00:00', 'UTC'));
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $appointment = Appointment::create(['student_id' => $student->id, 'counselor_id' => $counselor->id,
            'appointment_date' => '2026-11-20 01:00:00', 'status' => 'confirmed']);
        Appointment::create(['student_id' => $other->id, 'counselor_id' => $counselor->id,
            'appointment_date' => '2026-11-21 01:00:00', 'status' => 'confirmed']);
        $this->actingAs($counselor)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => '2026-11-21T09:30',
        ])->assertSessionHasErrors('appointment_date');
        $this->actingAs($counselor)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => '2026-11-20T09:00',
        ])->assertSessionHas('success');
        $this->assertDatabaseCount('appointment_status_histories', 0);
        Queue::assertNothingPushed();
    }

    public function test_confirmation_also_rejects_overlaps_without_changing_pending_request(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-18 00:00:00', 'UTC'));
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        Appointment::create(['student_id' => $other->id, 'counselor_id' => $counselor->id,
            'appointment_date' => '2026-11-21 01:00:00', 'status' => 'confirmed']);
        $pending = Appointment::create(['student_id' => $student->id, 'counselor_id' => $counselor->id,
            'appointment_date' => '2026-11-22 01:00:00', 'status' => 'pending']);
        $this->actingAs($counselor)->post(route('counselor.appointments.confirm', $pending), [
            'appointment_date' => '2026-11-21T09:30',
        ])->assertSessionHasErrors('appointment_date');
        $this->assertDatabaseHas('appointments', ['id' => $pending->id, 'status' => 'pending']);
        $this->assertDatabaseCount('appointment_status_histories', 0);
    }

    public function test_an_earlier_call_is_not_attendance_evidence_for_a_rescheduled_session(): void
    {
        Queue::fake();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-18 00:00:00', 'UTC'));
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $appointment = Appointment::create(['student_id' => $student->id, 'counselor_id' => $counselor->id,
            'appointment_date' => '2026-11-20 01:00:00', 'status' => 'confirmed']);
        DB::table('video_calls')->insert(['appointment_id' => $appointment->id, 'caller_id' => $counselor->id,
            'callee_id' => $student->id, 'status' => 'ended', 'accepted_at' => now(), 'ended_at' => now(),
            'created_at' => now(), 'updated_at' => now()]);
        $this->travel(1)->minutes();
        $this->actingAs($counselor)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => '2026-11-21T09:00',
        ])->assertSessionHas('success');
        $this->actingAs($counselor)->post(route('counselor.appointments.complete', $appointment), [
            'attendance_evidence' => 'online_call',
        ])->assertSessionHasErrors('attendance_evidence');
        $this->travel(1)->minutes();
        DB::table('video_calls')->insert(['appointment_id' => $appointment->id, 'caller_id' => $counselor->id,
            'callee_id' => $student->id, 'status' => 'ended', 'accepted_at' => now(), 'ended_at' => now(),
            'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($counselor)->post(route('counselor.appointments.complete', $appointment), [
            'attendance_evidence' => 'online_call',
        ])->assertSessionHas('success');
    }

    public function test_rescheduling_does_not_end_a_call_already_in_progress(): void
    {
        Queue::fake();
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $appointment = Appointment::create(['student_id' => $student->id, 'counselor_id' => $counselor->id,
            'appointment_date' => now()->addDays(2), 'status' => 'confirmed']);
        $callId = DB::table('video_calls')->insertGetId(['appointment_id' => $appointment->id,
            'caller_id' => $counselor->id, 'callee_id' => $student->id, 'status' => 'accepted',
            'accepted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($counselor)->post(route('counselor.appointments.reschedule', $appointment), [
            'appointment_date' => now()->addDays(3)->timezone(config('appointments.timezone'))->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('video_calls', ['id' => $callId, 'status' => 'accepted', 'ended_at' => null]);
        $this->actingAs($counselor)->postJson(route('video-calls.signal', $callId), [
            'type' => 'ice', 'payload' => ['candidate' => 'candidate:synthetic', 'sdpMid' => '0'],
        ])->assertCreated();
    }
}
