<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\CounselorMessage;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AppointmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_confirmed_appointment_is_needs_review_without_automatic_mutation(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $appointment = $this->appointment($student, $counselor, now()->subHours(3));

        $this->actingAs($counselor)->get(route('counselor.appointments'))
            ->assertOk()->assertSee('Needs review');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'confirmed',
            'session_outcome' => null,
        ]);
        $this->assertDatabaseCount('appointment_status_histories', 0);
    }

    public function test_appointment_workspace_has_a_floating_shortcut_to_messages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('counselor.appointments'))
            ->assertOk()
            ->assertSee('class="ca-message-fab"', false)
            ->assertSee('aria-label="Open messages"', false)
            ->assertSee(route('counselor.messages'), false)
            ->assertSee('width:48px;height:48px', false)
            ->assertSee('width:46px;height:46px', false)
            ->assertSee('.ca-action.message{flex-basis:36px}', false)
            ->assertSee(':not(.emergency-hero *)', false)
            ->assertSee(':not(.avd-head *)', false)
            ->assertSee(':not(.acu-header *)', false)
            ->assertSee(':not(.profile-header-card *)', false)
            ->assertSee(':not(.notif-page-header *)', false)
            ->assertSee(':not(.resource-detail *)', false);
    }

    public function test_completion_requires_verified_evidence_and_records_history(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $appointment = $this->appointment($student, $counselor, now()->subHour());

        $this->actingAs($counselor)->post(route('counselor.appointments.complete', $appointment), [
            'attendance_evidence' => 'manual_verification',
        ])->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'confirmed']);

        $this->actingAs($counselor)->post(route('counselor.appointments.complete', $appointment), [
            'attendance_evidence' => 'manual_verification',
            'counselor_notes' => 'Verified through an authorized external attendance record.',
        ])->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
            'session_outcome' => 'completed',
            'attendance_evidence' => 'manual_verification',
        ]);
        $this->assertDatabaseHas('appointment_status_histories', [
            'appointment_id' => $appointment->id,
            'from_status' => 'confirmed',
            'to_status' => 'completed',
            'to_outcome' => 'completed',
        ]);
    }

    public function test_failure_outcome_requires_overdue_reason_and_keeps_status_history(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $appointment = $this->appointment($student, $counselor, now()->subHours(3));

        $this->actingAs($counselor)->post(route('counselor.appointments.outcome', $appointment), [
            'outcome' => 'student_no_show',
        ])->assertSessionHasErrors('reason');

        $this->actingAs($counselor)->post(route('counselor.appointments.outcome', $appointment), [
            'outcome' => 'student_no_show',
            'reason' => 'Counselor verified the scheduled window and attendance record.',
        ])->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'confirmed',
            'session_outcome' => 'student_no_show',
        ]);
        $this->assertDatabaseHas('appointment_status_histories', [
            'appointment_id' => $appointment->id,
            'to_outcome' => 'student_no_show',
        ]);
    }

    public function test_messaging_is_read_only_after_outcome_and_cross_account_is_denied(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $otherCounselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $appointment = $this->appointment($student, $counselor, now()->subHours(3), ['session_outcome' => 'needs_review', 'outcome_reason' => 'Synthetic review']);
        CounselorMessage::create([
            'student_id' => $student->id,
            'counselor_id' => $counselor->id,
            'sender_id' => $counselor->id,
            'message' => 'Synthetic historical message',
        ]);

        $this->actingAs($student)->getJson(route('student.counselor.messages', $counselor->id))
            ->assertOk()->assertJsonPath('messages.0.message', 'Synthetic historical message');
        $this->actingAs($student)->postJson(route('student.send-message'), [
            'counselor_id' => $counselor->id,
            'message' => 'Should be blocked after outcome',
        ])->assertForbidden();
        $this->actingAs($otherCounselor)->getJson(route('counselor.api.student.messages', $student->id))
            ->assertForbidden();
    }

    public function test_overdue_unresolved_appointment_keeps_history_readable_but_denies_new_messages(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $this->appointment($student, $counselor, now()->subHours(3));
        CounselorMessage::create([
            'student_id' => $student->id,
            'counselor_id' => $counselor->id,
            'sender_id' => $student->id,
            'message' => 'Synthetic historical message for overdue review.',
        ]);

        $this->actingAs($counselor)->get(route('counselor.chat', $student->id))
            ->assertOk()
            ->assertSee('read-only')
            ->assertSee('id="readOnlyNotice"', false)
            ->assertSee('role="status" aria-live="polite"', false)
            ->assertSee('style="display:flex"', false)
            ->assertSee('id="readOnlyNoticeText"', false)
            ->assertSee('id="inputArea"', false);

        $this->actingAs($counselor)->getJson(route('counselor.api.student.messages', $student->id))
            ->assertOk()
            ->assertJsonPath('messages.0.message', 'Synthetic historical message for overdue review.');

        $this->actingAs($counselor)->postJson(route('counselor.send-message', $student->id), [
            'message' => 'This must remain blocked after the grace period.',
        ])->assertForbidden();
    }
    public function test_video_call_can_start_early_and_remains_limited_by_the_grace_period(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $appointment = $this->appointment($student, $counselor, now()->addDay());

        $this->actingAs($counselor)->postJson(route('video-calls.create'), [
            'callee_id' => $student->id,
        ])->assertCreated();
        $this->assertDatabaseHas('video_calls', [
            'appointment_id' => $appointment->id,
            'status' => 'ringing',
        ]);

        $appointment->update(['appointment_date' => now()->subMinutes(5)]);
        $response = $this->actingAs($counselor)->postJson(route('video-calls.create'), [
            'callee_id' => $student->id,
        ])->assertCreated();
        $this->assertNotNull($response->json('call.appointment_id'));
        $this->assertDatabaseCount('video_calls', 2);
    }

    public function test_video_call_signals_preserve_early_candidates_and_return_answer_to_caller(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $this->appointment($student, $counselor, now()->addDay());

        $call = $this->actingAs($counselor)
            ->postJson(route('video-calls.create'), ['callee_id' => $student->id])
            ->assertCreated()
            ->json('call');
        $offerSdp = implode("\r\n", [
            'v=0',
            'o=- 241330921 2 IN IP4 127.0.0.1',
            's=-',
            't=0 0',
            'm=audio 9 UDP/TLS/RTP/SAVPF 111',
            'c=IN IP4 0.0.0.0',
            'a=mid:0',
            'a=ssrc:241330921 msid:176ae474-62b1-4898-b09c-015405b4da1d 8f37354b-4a0a-4c2c-a988-777b1b8d45e4',
            '',
        ]);

        $this->actingAs($counselor)
            ->postJson(route('video-calls.signal', $call['id']), [
                'type' => 'ice',
                'payload' => [
                    'candidate' => 'candidate:early',
                    'sdpMid' => '0',
                    'sdpMLineIndex' => 0,
                ],
            ])->assertCreated();

        $this->actingAs($counselor)
            ->postJson(route('video-calls.signal', $call['id']), [
                'type' => 'offer',
                'payload' => ['type' => 'offer', 'sdp' => $offerSdp],
            ])->assertCreated();

        $this->actingAs($counselor)
            ->postJson(route('video-calls.signal', $call['id']), [
                'type' => 'offer',
                'payload' => ['type' => 'offer', 'sdp_base64' => base64_encode($offerSdp)],
            ])->assertCreated();

        $this->actingAs($student)
            ->postJson(route('video-calls.accept', $call['id']))
            ->assertOk()
            ->assertJsonPath('call.status', 'accepted');

        $this->actingAs($student)
            ->getJson(route('video-calls.signals', $call['id']))
            ->assertOk()
            ->assertJsonPath('signals.0.type', 'ice')
            ->assertJsonPath('signals.0.payload.candidate', 'candidate:early')
            ->assertJsonPath('signals.1.type', 'offer')
            ->assertJsonPath('signals.1.payload.sdp', $offerSdp)
            ->assertJsonPath('signals.2.type', 'offer')
            ->assertJsonPath('signals.2.payload.sdp', $offerSdp);

        $this->actingAs($student)
            ->postJson(route('video-calls.signal', $call['id']), [
                'type' => 'answer',
                'payload' => ['type' => 'answer', 'sdp_base64' => base64_encode("v=0\r\na=answer\r\n")],
            ])->assertCreated();

        $this->actingAs($counselor)
            ->getJson(route('video-calls.signals', $call['id']))
            ->assertOk()
            ->assertJsonPath('signals.0.type', 'answer')
            ->assertJsonPath('signals.0.payload.sdp', "v=0\r\na=answer\r\n");
    }

    public function test_video_call_signaling_preserves_candidates_sent_before_the_offer_is_received(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $this->appointment($student, $counselor, now()->addDay());

        $call = $this->actingAs($counselor)
            ->postJson(route('video-calls.create'), ['callee_id' => $student->id])
            ->assertCreated()
            ->json('call');

        $candidate = [
            'candidate' => 'candidate:early',
            'sdpMid' => '0',
            'sdpMLineIndex' => 0,
        ];

        $this->actingAs($counselor)
            ->postJson(route('video-calls.signal', $call['id']), [
                'type' => 'ice',
                'payload' => $candidate,
            ])->assertCreated();

        $this->actingAs($counselor)
            ->postJson(route('video-calls.signal', $call['id']), [
                'type' => 'offer',
                'payload' => ['type' => 'offer', 'sdp_base64' => base64_encode("v=0\r\na=offer\r\n")],
            ])->assertCreated();

        $this->actingAs($student)
            ->postJson(route('video-calls.accept', $call['id']))
            ->assertOk()
            ->assertJsonPath('call.status', 'accepted');

        $this->actingAs($student)
            ->getJson(route('video-calls.signals', $call['id']))
            ->assertOk()
            ->assertJsonPath('signals.0.type', 'ice')
            ->assertJsonPath('signals.0.payload.candidate', 'candidate:early')
            ->assertJsonPath('signals.1.type', 'offer')
            ->assertJsonPath('signals.1.payload.sdp', "v=0\r\na=offer\r\n");

        $this->actingAs($student)
            ->postJson(route('video-calls.signal', $call['id']), [
                'type' => 'answer',
                'payload' => ['type' => 'answer', 'sdp_base64' => base64_encode("v=0\r\na=answer\r\n")],
            ])->assertCreated();

        $this->actingAs($counselor)
            ->getJson(route('video-calls.signals', $call['id']))
            ->assertOk()
            ->assertJsonPath('signals.0.type', 'answer')
            ->assertJsonPath('signals.0.payload.sdp', "v=0\r\na=answer\r\n");
    }

    public function test_overdue_confirmed_appointment_cannot_start_video_call(): void
    {
        $counselor = User::factory()->create(['role' => 'counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $this->appointment($student, $counselor, now()->subHours(3));

        $this->actingAs($counselor)->postJson(route('video-calls.create'), [
            'callee_id' => $student->id,
        ])->assertForbidden();
        $this->assertDatabaseCount('video_calls', 0);
    }
    private function appointment(User $student, User $counselor, Carbon $date, array $extra = []): Appointment
    {
        return Appointment::create(array_merge([
            'student_id' => $student->id,
            'counselor_id' => $counselor->id,
            'appointment_date' => $date,
            'status' => 'confirmed',
        ], $extra));
    }
}