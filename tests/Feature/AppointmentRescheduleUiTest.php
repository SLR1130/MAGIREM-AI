<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentRescheduleUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_admin_sees_rescheduling_for_upcoming_and_overdue_appointments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $future = Appointment::create(['student_id' => $student->id, 'counselor_id' => $admin->id,
            'appointment_date' => now()->addDay(), 'status' => 'confirmed']);
        $overdue = Appointment::create(['student_id' => $student->id, 'counselor_id' => $admin->id,
            'appointment_date' => now()->subDay(), 'status' => 'confirmed']);

        $this->actingAs($admin)->get(route('counselor.appointments'))
            ->assertOk()
            ->assertSee(route('counselor.appointments.reschedule', $future), false)
            ->assertSee(route('counselor.appointments.reschedule', $overdue), false)
            ->assertSee('Change schedule')
            ->assertSee('email depends on their settings and delivery');
    }

    public function test_validation_error_reopens_the_affected_form(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $appointment = Appointment::create(['student_id' => $student->id, 'counselor_id' => $counselor->id,
            'appointment_date' => now()->subDay(), 'status' => 'confirmed']);
        $this->actingAs($counselor)->from(route('counselor.appointments'))
            ->post(route('counselor.appointments.reschedule', $appointment), [
                'appointment_date' => '2000-01-01T09:00',
                'appointment_form_id' => (string) $appointment->id,
                'appointment_tab' => 'review',
            ])->assertSessionHasErrors('appointment_date');

        $this->get(route('counselor.appointments'))->assertOk()
            ->assertSee('<details class="ca-reschedule"  open >', false)
            ->assertSee('Choose a future appointment date and time.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('var restoredTab = "review";', false);
    }

    public function test_student_page_explains_where_to_find_schedule_updates(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)->get(route('student.counseling-requests'))->assertOk()
            ->assertSee('the latest date and time will appear here and in your in-app notifications');
    }

    public function test_student_views_show_confirmed_time_not_the_old_requested_slot(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-18 00:00:00', 'UTC'));
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor']);
        Appointment::create(['student_id' => $student->id, 'counselor_id' => $counselor->id,
            'appointment_date' => '2026-11-21 06:30:00', 'time_slot' => 'Old requested time', 'status' => 'confirmed']);
        Appointment::create(['student_id' => $student->id, 'counselor_id' => $counselor->id,
            'appointment_date' => '2026-11-19 01:00:00', 'preferred_date' => '2026-11-19',
            'time_slot' => 'Morning preference', 'status' => 'pending']);
        Appointment::create(['student_id' => $student->id, 'counselor_id' => $counselor->id,
            'appointment_date' => '2026-11-16 06:30:00', 'time_slot' => 'Old history preference', 'status' => 'completed']);

        $this->actingAs($student)->get(route('home'))->assertOk()
            ->assertSee('Nov 21, 2026 2:30 PM')
            ->assertDontSee('Old requested time');
        $this->get(route('student.appointments'))->assertOk()
            ->assertSee('2:30 PM')
            ->assertSee('Preferred: Morning preference')
            ->assertSee('Nov 16, 2026 2:30 PM')
            ->assertDontSee('Old requested time')
            ->assertDontSee('Old history preference');
    }
}
