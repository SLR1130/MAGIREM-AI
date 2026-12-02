<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserPresenceController extends Controller
{
    private const ONLINE_WINDOW_SECONDS = 75;

    public function ping(Request $request): JsonResponse
    {
        UserProfile::updateOrCreate(
            ['user_id' => $request->user()->id],
            ['last_seen_at' => now()]
        );

        return response()->json(['success' => true])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1', 'max:100'],
            'user_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $viewer = $request->user();
        $userIds = array_map('intval', $validated['user_ids']);

        $users = User::query()
            ->whereIn('id', $userIds)
            ->where('is_active', true)
            ->with('profile:id,user_id,last_seen_at')
            ->where(function ($query) use ($viewer) {
                if ($viewer->isStudent()) {
                    $query->where(function ($counselors) use ($viewer) {
                        $counselors->where('role', 'admin')
                            ->orWhere(function ($regularCounselors) use ($viewer) {
                                $regularCounselors->where('role', 'counselor')
                                    ->whereHas('counselorAppointments', fn ($appointments) => $appointments
                                        ->where('student_id', $viewer->id)
                                        ->where('status', 'confirmed'));
                            });
                    });

                    return;
                }

                $query->where('role', 'student')
                    ->where(function ($students) use ($viewer) {
                        $students->whereHas('appointments', fn ($appointments) => $appointments
                            ->where('counselor_id', $viewer->id));

                        if ($viewer->isAdmin()) {
                            $students->orWhereHas('receivedMessages', fn ($messages) => $messages
                                ->where('counselor_id', $viewer->id)
                                ->whereColumn('sender_id', 'users.id'));
                        }
                    });
            })
            ->get(['id']);

        $onlineCutoff = now()->subSeconds(self::ONLINE_WINDOW_SECONDS);
        $presence = collect($userIds)
            ->mapWithKeys(function (int $userId) use ($users, $onlineCutoff) {
                $user = $users->firstWhere('id', $userId);
                $lastSeen = $user?->profile?->last_seen_at;

                return [$userId => [
                    'online' => $lastSeen !== null && $lastSeen->greaterThanOrEqualTo($onlineCutoff),
                ]];
            });

        return response()->json(['presence' => $presence])
            ->header('Cache-Control', 'private, no-store');
    }
}
