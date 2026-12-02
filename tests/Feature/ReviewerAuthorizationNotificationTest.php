<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewerAuthorizationNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviewer_access_requires_explicit_approval_and_an_active_allowlisted_admin(): void
    {
        $reviewer = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        $otherAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        config(['services.account_verification.reviewer_user_ids' => [], 'services.account_verification.reviewer_authorization_approved' => true]);
        $this->assertFalse($reviewer->canReviewAccountVerification());

        config(['services.account_verification.reviewer_user_ids' => [$reviewer->id], 'services.account_verification.reviewer_authorization_approved' => false]);
        $this->assertFalse($reviewer->canReviewAccountVerification());

        config(['services.account_verification.reviewer_authorization_approved' => true]);
        $this->assertTrue($reviewer->canReviewAccountVerification());
        $this->assertFalse($otherAdmin->canReviewAccountVerification());
        $reviewer->is_active = false;
        $this->assertFalse($reviewer->canReviewAccountVerification());
    }

    public function test_application_alert_is_private_idempotent_and_only_sent_to_eligible_reviewers(): void
    {
        $reviewer = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        $inactive = User::factory()->create(['role' => 'admin', 'is_active' => false, 'approval_status' => 'approved']);
        $otherAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        $student = User::factory()->create(['role' => 'student', 'approval_status' => 'pending']);
        config(['services.account_verification.reviewer_user_ids' => [$reviewer->id, $inactive->id], 'services.account_verification.reviewer_authorization_approved' => false]);

        NotificationService::accountApplicationSubmitted($student);
        $this->assertSame(0, Notification::where('type', 'account_verification')->count());
        config(['services.account_verification.reviewer_authorization_approved' => true]);
        NotificationService::accountApplicationSubmitted($student);
        NotificationService::accountApplicationSubmitted($student);

        $notifications = Notification::where('type', 'account_verification')->get();
        $this->assertCount(1, $notifications);
        $this->assertSame($reviewer->id, $notifications[0]->user_id);
        $this->assertStringNotContainsString($student->name, $notifications[0]->message);
        $this->assertStringNotContainsString($student->email, $notifications[0]->message);
        $this->assertDatabaseMissing('notifications', ['user_id' => $inactive->id, 'type' => 'account_verification']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $otherAdmin->id, 'type' => 'account_verification']);
    }
}
