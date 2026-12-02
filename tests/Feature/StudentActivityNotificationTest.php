<?php

namespace Tests\Feature;

use App\Jobs\SendStudentActivityEmail;
use App\Mail\StudentActivityMail;
use App\Models\Appointment;
use App\Models\Notification;
use App\Models\User;
use App\Services\AccountVerificationEmailService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class StudentActivityNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_call_and_appointment_updates_notify_only_the_relevant_student_and_queue_one_email(): void
    {
        Queue::fake();
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $counselor = User::factory()->create(['role' => 'counselor', 'is_active' => true]);
        $appointment = Appointment::create([
            'student_id' => $student->id, 'counselor_id' => $counselor->id,
            'appointment_date' => now()->addHour(), 'status' => 'confirmed',
        ]);

        NotificationService::notifyStudentAppointmentTransition($appointment, 'confirmed');
        NotificationService::notifyStudentAppointmentTransition($appointment, 'confirmed');
        $this->assertSame(1, Notification::where('user_id', $student->id)->where('type', 'appointment')->count());
        Queue::assertPushed(SendStudentActivityEmail::class, 1);

        $this->actingAs($counselor)->postJson(route('video-calls.create'), ['callee_id' => $student->id])->assertCreated();
        $this->assertDatabaseHas('notifications', ['user_id' => $student->id, 'type' => 'call']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $other->id, 'type' => 'call']);
        Queue::assertPushed(SendStudentActivityEmail::class, 2);
        Queue::assertPushedOn('student-alerts', SendStudentActivityEmail::class);
    }

    public function test_email_uses_only_current_verified_enabled_recipient_and_contains_no_private_details(): void
    {
        Mail::fake();
        config()->set('mail.default', 'smtp');
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $student->forceFill(['notification_email' => 'student@gmail.com', 'notification_email_enabled' => true, 'notification_email_verified_at' => now()])->save();
        $notice = Notification::create(['user_id' => $student->id, 'type' => 'call', 'title' => 'private name', 'message' => 'private clinical detail', 'priority' => 'high']);
        $job = new SendStudentActivityEmail($notice->id, now()->addDay()->toIso8601String());
        $job->handle(app(AccountVerificationEmailService::class));
        Mail::assertSent(StudentActivityMail::class, function (StudentActivityMail $mail): bool {
            $html = $mail->render();
            return $mail->hasTo('student@gmail.com')
                && str_contains($html, 'recent call attempt')
                && !str_contains($html, 'private name')
                && !str_contains($html, 'private clinical detail');
        });

        $student->forceFill(['notification_email_enabled' => false])->save();
        $job->handle(app(AccountVerificationEmailService::class));
        Mail::assertSentCount(1);
        $student->forceFill(['notification_email_enabled' => true, 'notification_email_verified_at' => null])->save();
        $job->handle(app(AccountVerificationEmailService::class));
        Mail::assertSentCount(1);
    }

    public function test_unassigned_counselor_cannot_trigger_a_call_notification(): void
    {
        Queue::fake();
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor']);
        $this->actingAs($counselor)->postJson(route('video-calls.create'), ['callee_id' => $student->id])->assertForbidden();
        $this->assertDatabaseMissing('notifications', ['user_id' => $student->id, 'type' => 'call']);
        Queue::assertNothingPushed();
    }

    public function test_removing_in_app_notice_does_not_cancel_an_already_queued_email(): void
    {
        Mail::fake();
        config()->set('mail.default', 'smtp');
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $student->forceFill([
            'notification_email' => 'student@gmail.com',
            'notification_email_enabled' => true,
            'notification_email_verified_at' => now(),
        ])->save();
        $notice = Notification::create(['user_id' => $student->id, 'type' => 'appointment', 'title' => 'Update', 'message' => 'Private details']);
        $job = new SendStudentActivityEmail($notice->id, now()->addDay()->toIso8601String());
        $notice->delete();

        $job->handle(app(AccountVerificationEmailService::class));
        Mail::assertSent(StudentActivityMail::class, fn (StudentActivityMail $mail) => $mail->hasTo('student@gmail.com'));
    }

    public function test_deleted_notice_still_respects_current_email_preferences(): void
    {
        Mail::fake();
        config()->set('mail.default', 'smtp');
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $student->forceFill(['notification_email' => 'student@gmail.com', 'notification_email_enabled' => true, 'notification_email_verified_at' => now()])->save();
        $notice = Notification::create(['user_id' => $student->id, 'type' => 'call', 'title' => 'Call', 'message' => 'Private details']);
        $job = new SendStudentActivityEmail($notice->id, now()->addDay()->toIso8601String());
        $notice->delete();
        $student->forceFill(['notification_email_enabled' => false])->save();

        $job->handle(app(AccountVerificationEmailService::class));
        Mail::assertNothingSent();
    }
}
