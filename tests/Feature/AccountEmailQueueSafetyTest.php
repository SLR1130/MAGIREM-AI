<?php

namespace Tests\Feature;

use App\Jobs\SendAccountVerificationEmail;
use App\Mail\AccountVerificationMail;
use App\Models\AccountVerificationEmailDelivery;
use App\Models\User;
use App\Services\AccountVerificationEmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AccountEmailQueueSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_verification_code_can_be_sent(): void
    {
        [$user, $job, $delivery] = $this->queuedCode();
        $job->handle();

        Mail::assertSent(AccountVerificationMail::class, fn ($mail) => $mail->kind === 'verification_code');
        $this->assertSame('accepted', $delivery->fresh()->status);
        $this->assertSame('accepted', $user->fresh()->verification_email_delivery_status);
    }

    public function test_superseded_expired_or_redirected_codes_are_not_sent(): void
    {
        foreach (['superseded', 'expired', 'recipient_changed', 'already_verified'] as $scenario) {
            [$user, $job, $delivery] = $this->queuedCode();
            if ($scenario === 'superseded') {
                $user->verificationEmail()->update(['code_hash' => str_repeat('a', 64)]);
            } elseif ($scenario === 'expired') {
                $user->verificationEmail()->update(['expires_at' => now()->subSecond()]);
            } elseif ($scenario === 'recipient_changed') {
                $user->forceFill(['notification_email' => 'another.synthetic@gmail.com'])->save();
            } else {
                $user->forceFill(['notification_email_verified_at' => now()])->save();
            }

            $job->handle();
            $this->assertSame('failed', $delivery->fresh()->status, $scenario);
            $this->assertSame('verification_no_longer_valid', $delivery->fresh()->last_error_code, $scenario);
            // An older job must not overwrite a newer verification's user status.
            $this->assertSame('queued', $user->fresh()->verification_email_delivery_status, $scenario);
            Mail::assertNothingSent();
        }
    }

    public function test_status_notice_is_not_sent_after_recipient_or_consent_changes(): void
    {
        foreach (['recipient_changed', 'disabled', 'unverified'] as $scenario) {
            Queue::fake();
            Mail::fake();
            $user = $this->recipient(['notification_email_verified_at' => now()]);
            $this->assertSame('queued', app(AccountVerificationEmailService::class)->queueStatusNotice($user, 'approved'));
            $job = Queue::pushed(SendAccountVerificationEmail::class)->last();
            $delivery = AccountVerificationEmailDelivery::findOrFail($job->deliveryId);

            $user->forceFill(match ($scenario) {
                'recipient_changed' => ['notification_email' => 'another.synthetic@gmail.com'],
                'disabled' => ['notification_email_enabled' => false],
                'unverified' => ['notification_email_verified_at' => null],
            })->save();
            $job->handle();

            Mail::assertNothingSent();
            $this->assertSame('failed', $delivery->fresh()->status);
            $this->assertSame('recipient_no_longer_verified', $delivery->fresh()->last_error_code);
        }
    }

    public function test_suspended_user_can_receive_status_notice_if_destination_is_still_verified(): void
    {
        Queue::fake();
        Mail::fake();
        $user = $this->recipient(['notification_email_verified_at' => now(), 'is_active' => false]);
        $this->assertSame('queued', app(AccountVerificationEmailService::class)->queueStatusNotice($user, 'suspended'));
        $job = Queue::pushed(SendAccountVerificationEmail::class)->last();
        $job->handle();

        Mail::assertSent(AccountVerificationMail::class, fn ($mail) => $mail->kind === 'suspended');
        $this->assertSame('accepted', AccountVerificationEmailDelivery::findOrFail($job->deliveryId)->status);
    }

    private function queuedCode(): array
    {
        Queue::fake();
        Mail::fake();
        $user = $this->recipient();
        $this->assertTrue(app(AccountVerificationEmailService::class)->issueCode($user));
        $job = Queue::pushed(SendAccountVerificationEmail::class)->last();

        return [$user, $job, AccountVerificationEmailDelivery::findOrFail($job->deliveryId)];
    }

    private function recipient(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'student',
            'is_active' => true,
            'notification_email' => fake()->unique()->userName() . '@gmail.com',
            'notification_email_enabled' => true,
            'notification_email_verified_at' => null,
        ], $attributes));
    }
}
