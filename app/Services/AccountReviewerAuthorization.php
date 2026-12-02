<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountReviewerAuthorization
{
    public function configuredReviewerIds(): array
    {
        if (!config('services.account_verification.reviewer_authorization_approved', false)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', (array) config('services.account_verification.reviewer_user_ids', [])), fn ($id) => $id > 0)));
    }

    public function managedReviewerIds(): array
    {
        if (!Schema::hasTable('account_reviewer_grants')) {
            return [];
        }

        return DB::table('account_reviewer_grants')->where('active', true)->pluck('user_id')->map(fn ($id) => (int) $id)->all();
    }

    public function reviewerIds(): array
    {
        return array_values(array_unique(array_merge($this->configuredReviewerIds(), $this->managedReviewerIds())));
    }

    public function isReviewer(int $userId): bool
    {
        return in_array($userId, $this->reviewerIds(), true);
    }
}
