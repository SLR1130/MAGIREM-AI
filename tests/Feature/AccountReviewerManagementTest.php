<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountReviewerManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.account_verification.head_admin_user_ids' => [],
            'services.account_verification.reviewer_user_ids' => [],
            'services.account_verification.reviewer_authorization_approved' => false,
        ]);
    }

    public function test_only_explicitly_configured_active_approved_head_admin_can_manage_reviewers(): void
    {
        $head = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        $other = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true, 'approval_status' => 'approved']);
        config(['services.account_verification.head_admin_user_ids' => [$head->id, $student->id]]);

        $this->actingAs($other)->post(route('admin.reviewers.store'), ['user_id' => $other->id])->assertForbidden();
        $this->actingAs($other)->get(route('admin.reviewers.index'))->assertForbidden();
        $this->actingAs($other)->delete(route('admin.reviewers.destroy', $head))->assertForbidden();
        $this->actingAs($other)->delete(route('admin.delete-user', $head->id))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $head->id]);
        $this->actingAs($student)->post(route('admin.reviewers.store'), ['user_id' => $other->id])->assertForbidden();
        $head->forceFill(['is_active' => false])->save();
        $this->assertFalse($head->fresh()->canManageAccountReviewers());
        $this->actingAs($head->fresh())->post(route('admin.reviewers.store'), ['user_id' => $other->id])->assertRedirect();
        $this->assertDatabaseCount('account_reviewer_grants', 0);
        $this->assertDatabaseCount('account_reviewer_grant_audits', 0);
    }

    public function test_grant_and_revoke_are_audited_and_reviewer_alerts_follow_access(): void
    {
        $head = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        $reviewer = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        $student = User::factory()->create(['role' => 'student', 'approval_status' => 'pending']);
        config(['services.account_verification.head_admin_user_ids' => [$head->id]]);

        $this->actingAs($head)->post(route('admin.reviewers.store'), ['user_id' => $student->id])->assertSessionHasErrors('user_id');
        $this->actingAs($head)->post(route('admin.reviewers.store'), ['user_id' => $reviewer->id])->assertRedirect(route('admin.reviewers.index'));
        $this->get(route('admin.reviewers.index'))->assertOk()->assertSee('Account reviewers')->assertSee($reviewer->name)->assertSee('Remove access');
        $this->get(route('admin.users'))->assertOk()->assertSee('Manage reviewers');
        $this->assertTrue($reviewer->fresh()->canReviewAccountVerification());
        NotificationService::accountApplicationSubmitted($student);
        $this->assertSame(1, Notification::where('user_id', $reviewer->id)->where('type', 'account_verification')->count());
        $this->assertDatabaseHas('account_reviewer_grant_audits', ['actor_id' => $head->id, 'user_id' => $reviewer->id, 'action' => 'grant']);

        $reviewer->forceFill(['approval_status' => 'pending'])->save();
        $this->assertFalse($reviewer->fresh()->canReviewAccountVerification());
        $reviewer->forceFill(['approval_status' => 'approved'])->save();

        $this->actingAs($head)->delete(route('admin.reviewers.destroy', $reviewer))->assertRedirect(route('admin.reviewers.index'));
        $this->assertFalse($reviewer->fresh()->canReviewAccountVerification());
        $this->assertDatabaseHas('account_reviewer_grant_audits', ['actor_id' => $head->id, 'user_id' => $reviewer->id, 'action' => 'revoke']);
        $this->assertDatabaseCount('account_reviewer_grant_audits', 2);
    }

    public function test_existing_server_configured_reviewer_stays_supported_and_cannot_be_misleadingly_revoked(): void
    {
        $head = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        $reviewer = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        config([
            'services.account_verification.head_admin_user_ids' => [$head->id],
            'services.account_verification.reviewer_user_ids' => [$reviewer->id],
            'services.account_verification.reviewer_authorization_approved' => true,
        ]);

        $this->assertTrue($reviewer->canReviewAccountVerification());
        $this->actingAs($head)->delete(route('admin.reviewers.destroy', $reviewer))->assertSessionHasErrors('user_id');
        $this->assertTrue($reviewer->fresh()->canReviewAccountVerification());
        $this->assertDatabaseCount('account_reviewer_grant_audits', 0);
    }

    public function test_a_reviewer_cannot_suspend_a_designated_head_admin(): void
    {
        $head = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        $head->forceFill(['requested_role' => 'counselor'])->save();
        $reviewer = User::factory()->create(['role' => 'admin', 'is_active' => true, 'approval_status' => 'approved']);
        config([
            'services.account_verification.head_admin_user_ids' => [$head->id],
            'services.account_verification.reviewer_user_ids' => [$reviewer->id],
            'services.account_verification.reviewer_authorization_approved' => true,
        ]);

        $this->actingAs($reviewer)->post(route('admin.account-verification.suspend', $head), ['internal_review_reason' => 'A test reason long enough'])->assertForbidden();
        $this->assertTrue($head->fresh()->is_active);
        $this->assertSame('approved', $head->fresh()->approval_status);
    }
}
