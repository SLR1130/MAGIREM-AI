<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

/** Read-only, student-safe view of registered counselors. */
class CounselorDirectoryService
{
    private const PUBLIC_COLUMNS = [
        'id', 'name', 'role', 'staff_position', 'specialization', 'years_of_experience',
        'availability_schedule', 'status', 'bio', 'profile_picture', 'campus',
        'institutional_email', 'institutional_verified_at', 'professional_profile', 'is_active',
    ];

    public function eligibleCounselors(): Collection
    {
        return User::query()->select(self::PUBLIC_COLUMNS)->whereIn('role', ['counselor', 'admin'])->where('is_active', true)->orderBy('name')->get();
    }

    public function isEligibleCounselor(int $counselorId): bool
    {
        return User::query()->whereKey($counselorId)->whereIn('role', ['counselor', 'admin'])->where('is_active', true)->exists();
    }

    /** Trusted, non-identifying facts suitable for the internal Flask prompt. */
    public function aiContext(): array
    {
        // Keep the generative context minimal; public profile details and
        // contact information never enter the AI prompt.
        $counselors = User::query()
            ->select(['id', 'role', 'specialization', 'status'])
            ->whereIn('role', ['counselor', 'admin'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $availableNow = $counselors->filter(fn (User $counselor) => strtolower((string) $counselor->status) === 'online');

        return [
            'lookup_outcome' => $counselors->isEmpty() ? 'no_eligible_counselors' : 'eligible_counselors_available',
            'eligible_counselor_count' => $counselors->count(),
            'available_now_count' => $availableNow->count(),
            'specializations' => $counselors->pluck('specialization')->filter()->unique()->values()->all(),
        ];
    }

    /** Server-generated, voluntary navigation only. */
    public function referral(bool $offer): array
    {
        $context = $this->aiContext();

        return [
            'offered' => $offer,
            'lookup_outcome' => $context['lookup_outcome'],
            'eligible_counselor_count' => $context['eligible_counselor_count'],
            'available_now_count' => $context['available_now_count'],
            'actions' => $offer ? [
                // Relative paths intentionally follow the active browser origin.
                ['label' => 'View counselor directory', 'url' => route('student.counselor-directory', [], false)],
                ['label' => 'Request an appointment', 'url' => route('student.request-appointment', [], false)],
            ] : [],
        ];
    }
}
