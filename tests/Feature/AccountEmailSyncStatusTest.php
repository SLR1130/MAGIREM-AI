<?php

namespace Tests\Feature;

use App\Mail\AccountVerificationMail;
use App\Models\User;
use App\Services\AccountVerificationEmailService;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AccountEmailSyncStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Keep these tests isolated: synchronous after-commit behavior cannot
        // be exercised inside RefreshDatabase's test transaction.
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    }

    public function test_synchronous_verification_delivery_is_not_reset_to_queued(): void
    {
        Mail::fake();
        config(['queue.default' => 'sync']);
        $student = User::factory()->create(['role' => 'student']);
        $student->forceFill(['notification_email' => 'student@gmail.com'])->save();

        $this->assertTrue(app(AccountVerificationEmailService::class)->issueCode($student));
        $this->assertSame('accepted', $student->fresh()->verification_email_delivery_status);
        Mail::assertSent(AccountVerificationMail::class);
    }

    public function test_synchronous_approval_notice_reports_provider_acceptance(): void
    {
        Mail::fake();
        config(['queue.default' => 'sync']);
        $student = User::factory()->create(['role' => 'student']);
        $student->forceFill([
            'notification_email' => 'student@gmail.com',
            'notification_email_enabled' => true,
            'notification_email_verified_at' => now(),
        ])->save();

        $status = app(AccountVerificationEmailService::class)->queueStatusNotice($student, 'approved');
        $this->assertSame('accepted', $status);
        $this->assertSame('accepted', $student->fresh()->approval_notification_status);
        Mail::assertSent(AccountVerificationMail::class);
    }
}
