<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountReviewerAuthorization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminReviewerController extends Controller
{
    public function index(Request $request, AccountReviewerAuthorization $authorization)
    {
        $this->authorizeManager($request);
        $managed = $authorization->managedReviewerIds();
        $configured = $authorization->configuredReviewerIds();
        $reviewers = User::query()->where('role', 'admin')->orderBy('name')->get()->each(function (User $user) use ($managed, $configured): void {
            $user->reviewer_managed = in_array((int) $user->id, $managed, true);
            $user->reviewer_configured = in_array((int) $user->id, $configured, true);
            $user->reviewer_eligible = (bool) $user->is_active && $user->isApproved();
        });

        return view('admin.reviewers.index', compact('reviewers'));
    }

    public function store(Request $request)
    {
        $this->authorizeManager($request);
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        DB::transaction(function () use ($data, $request): void {
            $user = User::query()->whereKey($data['user_id'])->lockForUpdate()->firstOrFail();
            if (!$user->isAdmin() || !$user->is_active || !$user->isApproved()) {
                throw ValidationException::withMessages(['user_id' => 'Only an active, approved administrator can be a reviewer.']);
            }
            $grant = DB::table('account_reviewer_grants')->where('user_id', $user->id)->lockForUpdate()->first();
            if ($grant && $grant->active) {
                return;
            }
            $now = now();
            DB::table('account_reviewer_grants')->updateOrInsert(['user_id' => $user->id], [
                'active' => true, 'updated_by' => $request->user()->id,
                'updated_at' => $now, 'created_at' => $grant->created_at ?? $now,
            ]);
            DB::table('account_reviewer_grant_audits')->insert(['user_id' => $user->id, 'actor_id' => $request->user()->id, 'action' => 'grant', 'created_at' => $now]);
        });

        return redirect()->route('admin.reviewers.index')->with('success', 'Reviewer access granted.');
    }

    public function destroy(Request $request, User $user, AccountReviewerAuthorization $authorization)
    {
        $this->authorizeManager($request);
        if (in_array((int) $user->id, $authorization->configuredReviewerIds(), true)) {
            return back()->withErrors(['user_id' => 'This reviewer is configured on the server. Remove the server configuration to revoke their access.']);
        }
        DB::transaction(function () use ($user, $request): void {
            $grant = DB::table('account_reviewer_grants')->where('user_id', $user->id)->lockForUpdate()->first();
            if (!$grant || !$grant->active) {
                return;
            }
            $now = now();
            DB::table('account_reviewer_grants')->where('user_id', $user->id)->update(['active' => false, 'updated_by' => $request->user()->id, 'updated_at' => $now]);
            DB::table('account_reviewer_grant_audits')->insert(['user_id' => $user->id, 'actor_id' => $request->user()->id, 'action' => 'revoke', 'created_at' => $now]);
        });

        return redirect()->route('admin.reviewers.index')->with('success', 'Reviewer access removed.');
    }

    private function authorizeManager(Request $request): void
    {
        abort_unless($request->user()?->canManageAccountReviewers(), 403);
    }
}
