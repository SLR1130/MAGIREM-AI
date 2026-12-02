<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyStudentAppointmentScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_schedule_endpoint_cannot_confirm_or_change_appointments(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor']);

        foreach (['pending', 'confirmed'] as $status) {
            $appointment = Appointment::create([
                'student_id' => $student->id,
                'counselor_id' => $counselor->id,
                'category' => 'academic',
                'description' => 'Synthetic appointment.',
                'appointment_date' => now()->addDays(2),
                'preferred_date' => now()->addDays(2),
                'status' => $status,
            ]);
            $original = $appointment->fresh()->getAttributes();

            $this->actingAs($student)->post(route('student.appointment.schedule'), [
                'appointment_id' => $appointment->id,
                'appointment_date' => now()->addDays(3)->toDateTimeString(),
                'time_slot' => '10:00',
            ])->assertRedirect(route('student.counseling-requests'))
                ->assertSessionHas('error', 'Your appointment has not changed. Please contact your counselor to confirm or change its schedule.');

            $this->assertSame($original, $appointment->fresh()->getAttributes());
        }

        $this->assertDatabaseCount('appointment_status_histories', 0);
        $this->assertDatabaseCount('notifications', 0);
        $this->get(route('student.counseling-requests'))->assertOk()
            ->assertSee('Your appointment has not changed. Please contact your counselor');
    }

    public function test_old_schedule_endpoint_returns_an_explicit_json_error_without_changes(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->postJson(route('student.appointment.schedule'), [
            'appointment_id' => 123,
            'appointment_date' => now()->addDay()->toDateTimeString(),
            'time_slot' => '10:00',
        ])->assertStatus(409)->assertJsonPath('message', 'Your appointment has not changed. Please contact your counselor to confirm or change its schedule.');

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_status_histories', 0);
        $this->assertDatabaseCount('notifications', 0);
    }
}
