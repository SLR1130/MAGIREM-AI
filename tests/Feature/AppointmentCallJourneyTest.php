<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AppointmentCallJourneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_book_head_counselor_and_complete_call_signaling_journey(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-17 10:00:00', 'UTC'));
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $head = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($student)->post(route('student.counseling-request'), [
            'counselor_id' => $head->id,
            'category' => 'relationships',
            'description' => 'I would like support with my relationships.',
            'preferred_date' => '2026-11-19',
        ])->assertSessionHas('success');

        $appointment = Appointment::firstOrFail();
        $this->assertSame((int) $head->id, (int) $appointment->counselor_id);
        $this->assertSame('pending', $appointment->status);
        $this->actingAs($student)->get(route('student.counseling-requests'))
            ->assertOk()->assertSee('Pending approval');
        $this->actingAs($student)->get(route('student.appointments'))
            ->assertOk()->assertSee('id="mcIncomingCall"', false);

        $this->actingAs($head)->get(route('counselor.appointments'))
            ->assertOk()->assertSee('Relationships')->assertSee('Confirm appointment');

        $this->actingAs($head)->post(route('counselor.appointments.confirm', $appointment->id), [
            'appointment_date' => '2026-11-19T09:00',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'confirmed',
            'appointment_date' => '2026-11-19 01:00:00',
        ]);

        $this->actingAs($head)->getJson(route('counselor.api.student.messages', $student->id))
            ->assertOk()->assertJsonPath('can_call', true);

        config()->set('services.video_calls.turn_shared_secret', 'test-relay-secret');
        config()->set('services.video_calls.turn_urls', ['turn:relay.example.test:3478?transport=udp']);
        $ice = $this->actingAs($head)->getJson(route('video-calls.ice'))
            ->assertOk()->json('ice_servers');
        $turn = end($ice);
        $this->assertSame(['turn:relay.example.test:3478?transport=udp'], $turn['urls']);
        $this->assertSame(
            base64_encode(hash_hmac('sha1', $turn['username'], 'test-relay-secret', true)),
            $turn['credential']
        );

        $callId = $this->actingAs($head)->postJson(route('video-calls.create'), [
            'callee_id' => $student->id,
        ])->assertCreated()->json('call.id');

        $this->actingAs($student)->getJson(route('video-calls.incoming'))
            ->assertOk()->assertJsonPath('call.id', $callId);
        $this->actingAs($student)->postJson(route('video-calls.accept', $callId))
            ->assertOk()->assertJsonPath('call.status', 'accepted');

        $this->actingAs($head)->postJson(route('video-calls.signal', $callId), [
            'type' => 'ice',
            'payload' => ['candidate' => 'candidate:synthetic', 'sdpMid' => '0'],
        ])->assertCreated();
        $this->actingAs($student)->getJson(route('video-calls.signals', $callId))
            ->assertOk()->assertJsonPath('signals.0.type', 'ice');

        $this->actingAs($student)->postJson(route('video-calls.end', $callId))->assertOk();
        $this->assertDatabaseHas('video_calls', ['id' => $callId, 'status' => 'ended']);
    }

    public function test_invalid_request_is_visible_and_creates_no_appointment(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $head = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($student)->from(route('student.counselor-directory'))
            ->post(route('student.counseling-request'), [
                'counselor_id' => $head->id,
                'category' => 'relationships',
                'description' => 'Too short',
            ])->assertRedirect(route('student.counselor-directory'))
            ->assertSessionHasErrors('description');

        $this->assertDatabaseCount('appointments', 0);
        $this->actingAs($student)->get(route('student.counselor-directory'))
            ->assertOk()->assertSee('Request not sent. Please check:');
    }

    public function test_accept_does_not_reopen_a_call_ended_while_the_student_was_joining(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $head = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $callId = DB::table('video_calls')->insertGetId([
            'caller_id' => $head->id,
            'callee_id' => $student->id,
            'status' => 'ringing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Simulate the caller ending the call just after the initial read,
        // but before the student request attempts to update its status.
        $interrupted = false;
        DB::listen(function ($query) use (&$interrupted, $callId) {
            if (!$interrupted && str_starts_with(strtolower($query->sql), 'select')
                && str_contains($query->sql, 'video_calls')) {
                $interrupted = true;
                DB::table('video_calls')->where('id', $callId)->update([
                    'status' => 'ended', 'ended_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        $this->actingAs($student)->postJson(route('video-calls.accept', $callId))
            ->assertStatus(409);

        $this->assertTrue($interrupted);
        $this->assertDatabaseHas('video_calls', ['id' => $callId, 'status' => 'ended']);
    }
}
