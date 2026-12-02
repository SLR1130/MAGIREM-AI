<?php

namespace App\Services;

use App\Models\PrivacySetting;
use App\Models\User;

/** Server-side authorization for an explicitly approved hybrid demo account. */
class HybridDemoAuthorization
{
    public function allows($subject): bool
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $user->isStudent() || ! $user->is_active || ! $user->isApproved()
            || (string) $user->getKey() !== (string) $subject
            || ! config('services.mindcare_ml.phase4a.enabled')
            || ! filled(config('services.mindcare_ml.phase4a.secret'))) {
            return false;
        }

        if (config('services.mindcare_ml.hybrid_emotion.scope', 'demo') === 'consented_students') {
            return (bool) PrivacySetting::where('user_id', $subject)->first()?->canUseAI();
        }

        if (! str_ends_with(strtolower((string) $user->email), '@example.test')) {
            return false;
        }

        $ids = array_filter(array_map('trim', explode(',', (string) config('services.mindcare_ml.hybrid_emotion.demo_user_ids', ''))),
            static fn (string $id): bool => preg_match('/^[1-9][0-9]*$/D', $id) === 1);
        if (! in_array((string) $subject, $ids, true)) {
            return false;
        }

        return (bool) PrivacySetting::where('user_id', $subject)->first()?->canUseAI();
    }
}
