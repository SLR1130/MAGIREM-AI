<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\EmotionalEntry;
use App\Models\Appointment;
use App\Models\PrivacySetting;
use App\Models\CommunityReport;
use App\Models\CommunityMessage;
use App\Models\CommunityReportAudit;
use App\Models\CommunityModerationAudit;
use App\Models\AccountVerificationAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use App\Services\EmotionTaxonomy;
use App\Services\GoEmotionsAnalytics;
use App\Services\UnifiedEmotionAnalytics;
use App\Services\AccountInvitationService;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $period = (string) $request->query('period', '30');
        if (! in_array($period, ['7', '30', '90'], true)) {
            $period = '30';
        }
        $demoMode = $this->resolveEmotionalAnalyticsDemoMode($request);
        $demoModeAvailable = (bool) config('privacy.emotional_analytics_demo.enabled');
        $operations = $this->operationalSnapshot($period);
        $totalStudents = $operations['students'];
        $totalCounselors = $operations['counselors'];
        $totalAdmins = $operations['admins'];
        $privacyMinimum = $this->analyticsPrivacyMinimum();
        $totalEntries = $operations['ai_interactions']['value'];
        $recentActivity = collect($operations['activity_summary']);

        // Keep the main dashboard aligned with Reports: only consented,
        // authorized records participate, and small groups stay suppressed.
        $dashboardHybrid = [
            'classified' => 0,
            'primary' => collect(),
            'daily' => collect(),
            'privacy_minimum' => $privacyMinimum,
            'classified_suppressed' => false,
            'primary_override_count' => null,
            'base_primary_count' => null,
            'contribution_suppressed' => false,
            'uncertainty_estimate_count' => null,
            'uncertainty_estimate_suppressed' => false,
            'uncertainty_estimate_available' => false,
            'native' => collect(),
            'native_scope_visible' => true,
            'evidence_sources' => collect(),
            'native_trends' => collect(),
            'native_trend_states' => collect(),
            'native_trend_series_states' => collect(),
            'native_dates' => collect(),
            'native_default_labels' => collect(),
            'native_distribution' => collect(),
            'native_distribution_compact' => collect(),
            'sentiment_distribution' => collect(),
            'sentiment_distribution_compact' => collect(),
            'sentiment_distribution_empty_state' => 'unavailable',
            'sentiment_trends' => collect(),
            'sentiment_trend_states' => collect(),
            'sentiment_chart_initial_visible' => false,
            'sentiment_chart_initial_message' => '',
            'native_coverage' => ['state' => 'unavailable', 'percentage' => null],
            'native_presentation' => 'distribution-primary',
            'native_period' => $period,
            'native_granularity' => $period === '7' ? 'daily' : 'weekly',
            'native_data_state' => 'unavailable',
            'native_chart_initial_visible' => false,
            'native_chart_initial_message' => '',
            'native_labels' => array_values((array) config('emotion_taxonomy.goemotions.labels', [])),
        ];
        if ($this->hasAnalyticsColumn('emotional_entries', 'goemotions_status', $demoMode)) {
            $hasPrimarySourceColumn = $this->hasAnalyticsColumn('emotional_entries', 'emotion_classification_source', $demoMode);
            $hybridColumns = ['user_id', 'hybrid_emotion_primary', 'created_at', 'goemotions_status', 'goemotions_labels'];
            if ($hasPrimarySourceColumn) {
                $hybridColumns[] = 'emotion_classification_source';
            }
            foreach (['goemotions_input_language', 'goemotions_language_compatibility', 'base_emotion_label', 'base_emotion_source', 'emotion_evidence_source'] as $optionalColumn) {
                if ($this->hasAnalyticsColumn('emotional_entries', $optionalColumn, $demoMode)) {
                    $hybridColumns[] = $optionalColumn;
                }
            }
            $hasUncertaintyColumn = $this->hasAnalyticsColumn('emotional_entries', 'emotion_uncertainty', $demoMode);
            if ($hasUncertaintyColumn) {
                $dashboardHybrid['uncertainty_estimate_available'] = true;
                $hybridColumns[] = 'emotion_uncertainty';
            }
            $goRows = $this->analyticsEntries($demoMode)
                ->where('goemotions_status', 'ok')
                ->get($hybridColumns);
            $minimum = $dashboardHybrid['privacy_minimum'];
            $nativeSummary = app(GoEmotionsAnalytics::class)->summarize($goRows, $minimum);
            $dashboardHybrid['native'] = $nativeSummary['native'];
            $dashboardHybrid['evidence_sources'] = $nativeSummary['evidence_sources'] ?? collect();
            $dashboardHybrid['native_scope_visible'] = $goRows->isEmpty() || $goRows->pluck('user_id')->filter()->unique()->count() >= $minimum;

            $nativeLabels = array_values(array_filter((array) config('emotion_taxonomy.goemotions.labels', []), 'is_string'));
            $periodEnd = now()->endOfDay();
            $periodStart = $periodEnd->copy()->startOfDay()->subDays(((int) $period) - 1);
            $nativeSourceRows = $this->analyticsEntries($demoMode)
                ->whereBetween('created_at', [$periodStart, $periodEnd])
                ->get(['user_id', 'created_at', 'goemotions_status', 'goemotions_labels']);
            $dashboardHybrid = array_replace(
                $dashboardHybrid,
                $this->buildDashboardNativeAnalytics($nativeSourceRows, $nativeLabels, $periodStart, $periodEnd, (int) $period, $minimum)
            );
            $hybridRows = $goRows->filter(fn ($row) => $row->hybrid_emotion_primary !== null);
            $classifiedParticipants = $hybridRows->pluck('user_id')->filter()->unique()->count();
            $dashboardHybrid['classified'] = $hybridRows->isEmpty() ? 0 : ($classifiedParticipants >= $minimum ? $hybridRows->count() : null);
            $dashboardHybrid['classified_suppressed'] = $hybridRows->isNotEmpty() && $classifiedParticipants < $minimum;
            $contributionVisible = $classifiedParticipants >= $minimum;
            $dashboardHybrid['contribution_suppressed'] = ! $contributionVisible;
            if ($hasUncertaintyColumn) {
                $uncertaintyRows = $hybridRows->filter(fn ($row) => $row->emotion_uncertainty !== null);
                $uncertaintyStudents = $uncertaintyRows->pluck('user_id')->filter()->unique()->count();
                if ($uncertaintyRows->isEmpty()) {
                    $dashboardHybrid['uncertainty_estimate_count'] = 0;
                } elseif ($uncertaintyStudents >= $minimum) {
                    $dashboardHybrid['uncertainty_estimate_count'] = $uncertaintyRows->count();
                } else {
                    $dashboardHybrid['uncertainty_estimate_suppressed'] = true;
                }
            }
            if ($contributionVisible && $hasPrimarySourceColumn) {
                $overrideRows = $hybridRows->where('emotion_classification_source', 'hybrid');
                $baseRows = $hybridRows->whereNotIn('emotion_classification_source', ['hybrid', 'hierarchy_abstained']);
                $overridesVisible = $overrideRows->isEmpty() || $overrideRows->pluck('user_id')->filter()->unique()->count() >= $minimum;
                $baseVisible = $baseRows->isEmpty() || $baseRows->pluck('user_id')->filter()->unique()->count() >= $minimum;
                if ($overridesVisible && $baseVisible) {
                    $dashboardHybrid['primary_override_count'] = $overrideRows->count();
                    $dashboardHybrid['base_primary_count'] = $baseRows->count();
                } else {
                    $dashboardHybrid['contribution_suppressed'] = true;
                }
            }
            $counts = [];
            $students = [];
            foreach ($hybridRows as $row) {
                $label = trim((string) $row->hybrid_emotion_primary);
                if ($label === '') {
                    continue;
                }
                $counts[$label] = ($counts[$label] ?? 0) + 1;
                $students[$label] ??= [];
                $students[$label][(string) $row->user_id] = true;
            }
            $taxonomy = app(EmotionTaxonomy::class);
            $dashboardHybrid['primary'] = collect($counts)->map(function (int $count, string $label) use ($students, $minimum, $taxonomy, $dashboardHybrid): array {
                $studentCount = count($students[$label] ?? []);
                $visible = $studentCount >= $minimum;
                $mapped = $taxonomy->map($label);
                $definition = $taxonomy->definitionFor($mapped['key'] ?? $label);
                return [
                    'label' => $label,
                    'display_name' => $definition['display_name'] ?? ucfirst(str_replace('_', ' ', $label)),
                    'chart_color' => $definition['chart_color'] ?? '#91A098',
                    'count' => $visible ? $count : null,
                    'student_count' => $studentCount,
                    'suppressed' => ! $visible && $studentCount > 0,
                    'percentage' => $visible && ! $dashboardHybrid['classified_suppressed'] && $dashboardHybrid['classified'] > 0
                        ? round(($count / $dashboardHybrid['classified']) * 100, 1)
                        : null,
                ];
            })->sortByDesc(fn (array $item) => $item['count'] ?? -1)->values();

            // Primary labels are mutually exclusive. If only one non-zero
            // category is suppressed, hide a second cell to prevent subtraction
            // from reconstructing it from the denominator.
            $hiddenPrimaryCells = $dashboardHybrid['primary']->filter(fn (array $item) => $item['suppressed'])->count();
            if ($hiddenPrimaryCells === 1) {
                $complementary = $dashboardHybrid['primary']
                    ->filter(fn (array $item) => ! $item['suppressed'] && (int) $item['count'] > 0)
                    ->sortBy('count')->keys()->first();
                if ($complementary !== null) {
                    $dashboardHybrid['primary'][$complementary]['count'] = null;
                    $dashboardHybrid['primary'][$complementary]['percentage'] = null;
                    $dashboardHybrid['primary'][$complementary]['suppressed'] = true;
                }
            }
            if ($dashboardHybrid['primary']->contains(fn (array $item) => $item['suppressed'])) {
                $dashboardHybrid['primary'] = $dashboardHybrid['primary']->map(function (array $item): array {
                    $item['percentage'] = null;
                    return $item;
                });
            }

            $daily = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = now()->subDays($i)->format('Y-m-d');
                $dayRows = $hybridRows->filter(fn ($row) => optional($row->created_at)->format('Y-m-d') === $date);
                $dayStudents = $dayRows->pluck('user_id')->filter()->unique()->count();
                $daily[] = [
                    'label' => now()->subDays($i)->format('M j'),
                    'count' => $dayStudents >= $minimum ? $dayRows->count() : null,
                    'suppressed' => $dayStudents > 0 && $dayStudents < $minimum,
                ];
            }
            $dashboardHybrid['daily'] = collect($daily);
        }

        $unifiedPeriodEnd = now()->endOfDay();
        $unifiedPeriodStart = $unifiedPeriodEnd->copy()->startOfDay()->subDays(((int) $period) - 1);
        $unifiedColumns = ['user_id', 'created_at', 'detected_emotion'];
        foreach ([
            'detailed_emotion_key',
            'emotion_category_key',
            'emotion_classification_source',
            'detailed_emotion_status',
            'base_emotion_label',
            'base_emotion_source',
            'hybrid_emotion_primary',
            'goemotions_status',
            'goemotions_labels',
        ] as $optionalColumn) {
            if ($this->hasAnalyticsColumn('emotional_entries', $optionalColumn, $demoMode)) {
                $unifiedColumns[] = $optionalColumn;
            }
        }
        $unifiedRows = $this->analyticsEntries($demoMode)
            ->whereBetween('created_at', [$unifiedPeriodStart, $unifiedPeriodEnd])
            ->get($unifiedColumns);
        $dashboardHybrid = array_replace(
            $dashboardHybrid,
            app(UnifiedEmotionAnalytics::class)->summarize(
                $unifiedRows,
                $unifiedPeriodStart,
                $unifiedPeriodEnd,
                (int) $period,
                $privacyMinimum
            )
        );

        $dashboardHybrid = $this->withUnifiedTrendRenderMetadata($dashboardHybrid);

        return view('admin.dashboard', compact(
            'totalStudents',
            'totalCounselors',
            'totalAdmins',
            'totalEntries',
            'recentActivity',
            'dashboardHybrid',
            'operations',
            'demoMode',
            'demoModeAvailable'
        ));
    }

    public function users()
    {
        $roleFilter = (string) request()->query('role', 'all');
        if (! in_array($roleFilter, ['all', 'student', 'counselor', 'admin'], true)) {
            $roleFilter = 'all';
        }

        $usersQuery = User::query();
        if ($roleFilter !== 'all') {
            $usersQuery->where('role', $roleFilter);
        }
        $users = $usersQuery->orderBy('created_at', 'desc')->paginate(15)->withQueryString();
        $registrationEnabled = (bool) \App\Models\SystemSetting::get('registration_enabled', config('services.account_verification.native_registration_enabled', false));
        return view('admin.users', [
            'users' => $users,
            'roleFilter' => $roleFilter,
            'roleCounts' => [
                'all' => User::count(),
                'student' => User::where('role', 'student')->count(),
                'counselor' => User::where('role', 'counselor')->count(),
                'admin' => User::where('role', 'admin')->count(),
            ],
            'canReviewAccounts' => auth()->user()?->canReviewAccountVerification() ?? false,
            'registrationEnabled' => $registrationEnabled,
        ]);
    }

    /** Paginated, aggregate-only activity; never loads an emotional entry row. */
    public function activity()
    {
        $minimum = $this->analyticsPrivacyMinimum();
        $activity = $this->analyticsEntries()
            ->selectRaw('DATE(created_at) as activity_date, COUNT(*) as interaction_count, COUNT(DISTINCT user_id) as participant_count')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderByDesc('activity_date')
            ->paginate(15)
            ->withQueryString()
            ->through(function ($row) use ($minimum) {
                $row->suppressed = (int) $row->interaction_count > 0
                    && (int) $row->participant_count < $minimum;
                $row->display_count = $row->suppressed ? null : (int) $row->interaction_count;
                unset($row->participant_count, $row->interaction_count);
                return $row;
            });

        return view('admin.activity', compact('activity', 'minimum'));
    }

    /**
     * Administrative oversight is aggregate-only. Counselor messages, appointment
     * reasons and notes, journals, and identifiable emotion histories are never
     * selected here; casework remains behind the separate counselor grant.
     */
    public function guidanceOperations(Request $request)
    {
        $period = (string) $request->query('period', '30');
        if (! in_array($period, ['7', '30', '90', 'all'], true)) {
            $period = '30';
        }

        return view('admin.guidance-operations', [
            'operations' => $this->operationalSnapshot($period),
            'period' => $period,
        ]);
    }

    public function toggleRegistration(Request $request)
    {
        $current = (bool) \App\Models\SystemSetting::get('registration_enabled', config('services.account_verification.native_registration_enabled', false));
        $newStatus = $request->has('enabled') ? $request->boolean('enabled') : !$current;
        \App\Models\SystemSetting::set('registration_enabled', $newStatus);

        $message = $newStatus
            ? 'Student public registration has been ENABLED (Open).'
            : 'Student public registration has been DISABLED (Paused).';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'enabled' => $newStatus,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function createUser()
    {
        return view('admin.create-user', [
            'canDirectlyApprove' => auth()->user()?->canReviewAccountVerification() ?? false,
        ]);
    }

    public function storeUser(Request $request)
    {
        $role = (string) $request->input('role', '');
        $isApplicantRole = in_array($role, ['student', 'counselor'], true);
        $isReviewer = $request->user()?->canReviewAccountVerification() ?? false;
        $requestedApproval = $request->boolean('approve_verified');

        if ($requestedApproval && !$isReviewer) {
            abort(403, 'Only an explicitly authorized Guidance Office reviewer may approve a student or counselor account.');
        }

        $email = $request->input('email');
        if ($isApplicantRole && is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => array_values(array_filter([
                'required', 'string', 'email:rfc', 'max:255', 'unique:users,email',
                $isApplicantRole ? 'regex:/^[^@\\s]+@minsu\\.edu\\.ph$/i' : null,
            ])),
            'password' => $isApplicantRole ? ['prohibited'] : ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => $isApplicantRole ? ['prohibited'] : ['required'],
            'role' => 'required|in:student,counselor,admin',
            'student_id' => [$role === 'student' ? 'required' : 'nullable', 'string', 'max:80', Rule::unique('users', 'student_id')],
            'year_level' => [$role === 'student' ? 'required' : 'nullable', 'nullable', 'string', 'max:40'],
            'program' => [$role === 'student' ? 'required' : 'nullable', 'nullable', 'string', 'max:160'],
            'specialization' => ['nullable', 'string', 'max:160'],
            'years_of_experience' => [$role === 'counselor' ? 'required' : 'nullable', 'nullable', 'integer', 'min:0', 'max:60'],
            'availability_schedule' => [$role === 'counselor' ? 'required' : 'nullable', 'nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:online,offline,busy,available_later'],
            'approve_verified' => ['sometimes', 'accepted'],
            'verification_basis' => [$requestedApproval ? 'required' : 'nullable', 'string', $requestedApproval ? 'min:8' : 'nullable', 'max:2000'],
            'notification_email' => [!$isApplicantRole || !$isReviewer ? 'prohibited' : 'nullable', 'email:rfc', 'max:255', 'regex:/^[^@\s]+@(?:gmail\.com|googlemail\.com)$/i'],
            'notification_email_contact_confirmed' => !$isApplicantRole || !$isReviewer
                ? ['prohibited']
                : ['sometimes', 'required_with:notification_email', 'accepted'],
            'invitation_method' => !$isApplicantRole || !$isReviewer
                ? ['prohibited']
                : ($requestedApproval ? ['required', Rule::in(['email', 'in_person'])] : ['prohibited']),
        ]);

        if ($requestedApproval && $isApplicantRole && $validated['invitation_method'] === 'email'
            && blank($validated['notification_email'] ?? null)) {
            return back()->withErrors(['notification_email' => 'A reviewer-confirmed personal Gmail is required for an email invitation.'])->withInput();
        }

        if ($requestedApproval) {
            $verificationRules = [
                'institutional_identity_confirmed' => ['required', 'accepted'],
                'eligibility_confirmed' => ['required', 'accepted'],
            ];
            if ($role === 'counselor') {
                $verificationRules['counselor_authorized'] = ['required', 'accepted'];
            }
            $request->validate($verificationRules);
        }

        if ($isApplicantRole && User::query()->where(function ($query) use ($validated): void {
            $query->whereRaw('LOWER(email) = ?', [$validated['email']])
                ->orWhereRaw('LOWER(institutional_email) = ?', [$validated['email']]);
        })->exists()) {
            return back()->withErrors(['email' => 'This MinSU institutional email already has an application or account.'])->withInput();
        }

        $userData = [
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            // Applicant-role accounts receive an inaccessible random password.
            // The owner establishes their own password through a one-time invitation.
            'password' => Hash::make($isApplicantRole ? Str::random(96) : $validated['password']),
            'role' => $validated['role'],
        ];

        // Add role-specific fields
        if ($validated['role'] === 'student') {
            $userData['student_id'] = $validated['student_id'];
            $userData['year_level'] = $validated['year_level'];
            $userData['program'] = $validated['program'];
        } elseif ($validated['role'] === 'counselor') {
            $userData['specialization'] = $validated['specialization'] ?? null;
            $userData['years_of_experience'] = $validated['years_of_experience'];
            $userData['availability_schedule'] = $validated['availability_schedule'];
            $userData['status'] = $validated['status'] ?? 'offline';
        }

        if ($isApplicantRole) {
            $approved = $requestedApproval && $isReviewer;
            $basis = $approved ? trim($validated['verification_basis']) : null;
            $userData['is_active'] = $approved;

            $user = DB::transaction(function () use ($userData, $validated, $approved, $basis, $request): User {
                $user = User::create($userData);
                $user->forceFill([
                    'is_active' => $approved,
                    'institutional_email' => $user->email,
                    'requested_role' => $user->role,
                    'approval_status' => $approved ? 'approved' : 'pending',
                    'approval_submitted_at' => null,
                    'email_verified_at' => null,
                    'notification_email' => filled($validated['notification_email'] ?? null) ? mb_strtolower(trim($validated['notification_email'])) : null,
                    'notification_email_verified_at' => null,
                    'notification_email_enabled' => filled($validated['notification_email'] ?? null),
                    'notification_email_confirmed_at' => filled($validated['notification_email'] ?? null) ? now() : null,
                    'notification_email_confirmed_by' => filled($validated['notification_email'] ?? null) ? $request->user()->id : null,
                    'password_setup_completed_at' => null,
                    'owner_onboarding_required' => true,
                    'institutional_verified_at' => $approved ? now() : null,
                    'approval_reviewer_id' => $approved ? $request->user()->id : null,
                    'approval_reviewed_at' => $approved ? now() : null,
                    'internal_review_reason' => $basis,
                    'approval_notification_status' => 'not_requested',
                    'verification_email_delivery_status' => 'not_requested',
                ])->save();

                PrivacySetting::getOrCreateForUser($user->id);
                AccountVerificationAudit::query()->create([
                    'application_user_id' => $user->id,
                    'actor_user_id' => $request->user()->id,
                    'action' => $approved ? 'admin_created_approved' : 'admin_created_pending',
                    'from_status' => null,
                    'to_status' => $approved ? 'approved' : 'pending',
                    'internal_note' => $approved
                        ? 'Admin-created account. Institutional identity and eligibility were attested by the authorized reviewer. Owner must establish a password and verify personal Gmail. Basis: ' . $basis
                        : 'Admin-created account; identity verification and approval are incomplete. Account is inactive and is not a self-registration submission.',
                    'created_at' => now(),
                ]);
                if (filled($validated['notification_email'] ?? null)) {
                    AccountVerificationAudit::query()->create([
                        'application_user_id' => $user->id,
                        'actor_user_id' => $request->user()->id,
                        'action' => 'owner_invitation_contact_confirmed',
                        'from_status' => $approved ? 'approved' : 'pending',
                        'to_status' => $approved ? 'approved' : 'pending',
                        'internal_note' => 'Authorized reviewer confirmed that the recorded personal Gmail contact belongs to the intended account holder. Gmail ownership remains unverified until owner OTP.',
                        'created_at' => now(),
                    ]);
                }

                return $user;
            });

            if ($approved) {
                try {
                    $invitation = app(AccountInvitationService::class)->issue(
                        $user->fresh(),
                        (int) $request->user()->id,
                        $validated['invitation_method'],
                    );
                    if ($validated['invitation_method'] === 'in_person') {
                        return response()->view('admin.account-verification.manual-invitation', [
                            'applicant' => $user->fresh(),
                            'handoffToken' => $invitation['handoff_token'],
                            'activationUrl' => $invitation['activation_url'],
                            'expiresAt' => $invitation['invitation']->expires_at,
                        ])->header('Cache-Control', 'private, no-store, max-age=0')
                            ->header('Pragma', 'no-cache')
                            ->header('Referrer-Policy', 'no-referrer')
                            ->header('X-Robots-Tag', 'noindex, nofollow');
                    }
                    $message = $invitation['delivery_status'] === 'queued'
                        ? 'Account approved. The one-time setup invitation is queued, not sent yet; a queue worker must process it. The owner must still set a password and verify Gmail before normal access.'
                        : 'Account approved but remains access-restricted. No invitation was sent; use the reviewer page to retry or arrange a secure in-person handoff.';
                    return redirect()->route('admin.users')->with($invitation['delivery_status'] === 'queued' ? 'success' : 'warning', $message);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('AdminController storeUser invitation error: ' . $e->getMessage(), ['userId' => $user->id]);
                    return redirect()->route('admin.users')->with('warning', 'User created and approved, but invitation link could not be generated (' . $e->getMessage() . '). You can issue or resend an invitation from the user directory.');
                }
            }

            $message = 'Account created in restricted pending status. An authorized reviewer must complete verification before an owner invitation can be issued.';

            return redirect()->route('admin.users')->with('success', $message);
        }

        $user = User::create($userData);
        PrivacySetting::getOrCreateForUser($user->id);

        return redirect()->route('admin.users')->with('success', 'User created successfully!');
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);

        // Security check 1: Prevent self-deletion
        abort_if((int) $user->id === (int) Auth::id(), 403, 'Administrators cannot delete their own account.');

        // Head-admin IDs are trusted server configuration. Deleting one here
        // would make its identifier potentially reusable by another account.
        abort_if(in_array((int) $user->id, array_map('intval', (array) config('services.account_verification.head_admin_user_ids', [])), true), 403, 'Remove the head administrator designation from server configuration before deleting this account.');

        // Security check 2: Prevent deletion of the sole remaining active admin
        if ($user->isAdmin()) {
            $otherAdmins = User::where('role', 'admin')
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();
            abort_if($otherAdmins < 1, 403, 'Cannot delete the only remaining active administrator account.');
        }

        try {
            DB::transaction(function () use ($user) {
                if ($user->profile_picture && file_exists(public_path($user->profile_picture))) {
                    @unlink(public_path($user->profile_picture));
                }

                $user->delete();
            });

            return back()->with('success', 'User deleted successfully!');
        } catch (\Illuminate\Database\QueryException $e) {
            \Log::error('[ADMIN_DELETE_USER_ERROR] Could not delete user ID ' . $id . ': ' . $e->getMessage());
            return back()->withErrors(['error' => 'Cannot delete this user because active operational records (such as appointments, messages, or audit entries) are linked to their account. Consider deactivating the account instead.']);
        }
    }

    public function reports(Request $request)
    {
        $period = (string) $request->query('period', '30');
        if (! in_array($period, ['7', '30', '90'], true)) {
            $period = '30';
        }
        $demoMode = $this->resolveEmotionalAnalyticsDemoMode($request);
        $demoModeAvailable = (bool) config('privacy.emotional_analytics_demo.enabled');
        $classificationSource = (string) $request->query('source', 'all');
        if ($classificationSource === 'goemotions') {
            $classificationSource = 'goemotions_native';
        } elseif ($classificationSource === 'existing_classifier') {
            $classificationSource = 'canonical';
        }
        if (! in_array($classificationSource, ['all', 'legacy_six_class', 'canonical', 'hybrid', 'goemotions_native', 'other'], true)) {
            $classificationSource = 'all';
        }
        $hasGoLanguageColumn = $this->hasAnalyticsColumn('emotional_entries', 'goemotions_input_language', $demoMode);
        $language = (string) $request->query('language', $request->query('go_language', 'all'));
        if (! in_array($language, ['all', 'english', 'filipino', 'taglish', 'unknown'], true) || ! $hasGoLanguageColumn) {
            $language = 'all';
        }

        $privacyMinimum = $this->analyticsPrivacyMinimum();
        $unifiedAnalytics = app(UnifiedEmotionAnalytics::class);
        $periodEnd = now()->endOfDay();
        $sourceWindowStart = $periodEnd->copy()->startOfDay()->subDays(89);
        $columns = ['user_id', 'created_at', 'detected_emotion'];
        foreach ([
            'detailed_emotion_key',
            'emotion_category_key',
            'emotion_classification_source',
            'detailed_emotion_status',
            'base_emotion_label',
            'base_emotion_source',
            'hybrid_emotion_primary',
            'goemotions_status',
            'goemotions_labels',
            'goemotions_input_language',
            'goemotions_language_compatibility',
            'emotion_evidence_source',
            'emotion_uncertainty',
        ] as $column) {
            if ($this->hasAnalyticsColumn('emotional_entries', $column, $demoMode)) {
                $columns[] = $column;
            }
        }
        $sourceRows = $this->analyticsEntries($demoMode)
            ->whereBetween('created_at', [$sourceWindowStart, $periodEnd])
            ->get(array_values(array_unique($columns)));
        $suppressionMask = $this->unifiedReportsSuppressionMask($sourceRows, $unifiedAnalytics, $privacyMinimum);
        $reportRows = $sourceRows->filter(function ($row) use ($classificationSource, $language, $unifiedAnalytics): bool {
            if ($language !== 'all' && $this->reportLanguageGroup($row) !== $language) {
                return false;
            }

            return $classificationSource === 'all'
                || $this->reportClassificationSourceGroup($unifiedAnalytics->selectPrimary($row)) === $classificationSource;
        })->values();
        $periodStart = $periodEnd->copy()->startOfDay()->subDays((int) $period - 1);
        $unifiedSummary = $unifiedAnalytics->summarize(
            $reportRows,
            $periodStart,
            $periodEnd,
            (int) $period,
            $privacyMinimum
        );
        $unifiedSummary = $this->applyUnifiedReportsSuppressionMask(
            $unifiedSummary,
            $suppressionMask['unified']
        );
        $unifiedSummary = $this->withUnifiedTrendRenderMetadata($unifiedSummary);
        $reportRows = $reportRows->filter(function ($row) use ($periodStart, $periodEnd): bool {
            $createdAt = $row->created_at ?? null;
            if ($createdAt instanceof \DateTimeInterface) {
                $createdAt = \Illuminate\Support\Carbon::instance($createdAt);
            } elseif (is_string($createdAt)) {
                $createdAt = \Illuminate\Support\Carbon::parse($createdAt);
            } else {
                return false;
            }

            return $createdAt->gte($periodStart) && $createdAt->lte($periodEnd);
        })->values();
        $reportRows = $reportRows->map(function ($row) {
            if (is_string($row->goemotions_labels ?? null)) {
                $decodedLabels = json_decode($row->goemotions_labels, true);
                $row->goemotions_labels = is_array($decodedLabels) ? $decodedLabels : [];
            }

            return $row;
        });
        $hasGoEmotionsMetadata = $this->hasAnalyticsColumn('emotional_entries', 'goemotions_status', $demoMode)
            && $this->hasAnalyticsColumn('emotional_entries', 'goemotions_labels', $demoMode);
        $goemotionSummary = $hasGoEmotionsMetadata
            ? app(GoEmotionsAnalytics::class)->summarize($reportRows, $privacyMinimum)
            : null;
        if ($goemotionSummary !== null) {
            $goemotionSummary = $this->applyGoEmotionsReportsSuppressionMask(
                $goemotionSummary,
                $suppressionMask['goemotions']
            );
            $goemotionSummary['coverage'] = $this->reportsGoEmotionsCoverage(
                $reportRows,
                $suppressionMask['goemotions']['status'],
                $privacyMinimum
            );
        }

        $monthlyLabels = [];
        $monthlyData = [];
        for ($offset = 5; $offset >= 0; $offset--) {
            $month = now()->subMonths($offset);
            $monthlyLabels[] = $month->format('M Y');
            $monthStart = $month->copy()->startOfMonth();
            $monthEnd = $month->copy()->endOfMonth();
            $monthQuery = $this->analyticsEntries()->whereBetween('created_at', [$monthStart, $monthEnd]);
            $count = (int) (clone $monthQuery)->count();
            $participants = (int) (clone $monthQuery)->distinct()->count('user_id');
            $monthlyData[] = $count === 0 ? 0 : ($participants >= $privacyMinimum ? $count : null);
        }

        $appointmentRows = Appointment::query()
            ->whereIn('status', ['pending', 'confirmed', 'completed', 'cancelled'])
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $appointmentStatusStats = collect(['pending', 'confirmed', 'completed', 'cancelled'])
            ->map(fn (string $status): array => [
                'status' => $status,
                'count' => (int) ($appointmentRows[$status] ?? 0),
                'suppressed' => false,
            ]);

        return view('admin.reports', array_merge([
            'taxonomy' => app(EmotionTaxonomy::class),
            'categoryPeriod' => $period,
            'classificationSource' => $classificationSource,
            'goemotionsLanguage' => $language,
            'hasGoLanguageColumn' => $hasGoLanguageColumn,
            'hasGoEmotionsMetadata' => $hasGoEmotionsMetadata,
            'goemotionSummary' => $goemotionSummary,
            'demoMode' => $demoMode,
            'demoModeAvailable' => $demoModeAvailable,
            'reportPrivacyMinimum' => $privacyMinimum,
            'monthlyLabels' => $monthlyLabels,
            'monthlyData' => $monthlyData,
            'appointmentStatusStats' => $appointmentStatusStats,
        ], $unifiedSummary));
    }

    /**
     * Get notifications for admin (AJAX)
     */
    public function getNotifications()
    {
        $notifications = \App\Models\Notification::where('user_id', Auth::id())
            ->whereNotIn('type', ['crisis', 'crisis_alert', 'health-alert', 'mental-health-alert', 'risk-alert'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->take(20)
            ->get(['id', 'user_id', 'type', 'title', 'message', 'icon', 'link', 'is_read', 'priority', 'created_at', 'updated_at']);
        
        $unreadCount = \App\Models\Notification::where('user_id', Auth::id())
            ->whereNotIn('type', ['crisis', 'crisis_alert', 'health-alert', 'mental-health-alert', 'risk-alert'])
            ->where('is_read', false)
            ->count();
        
        return response()->json([
            'notifications' => $notifications,
            'unreadCount' => $unreadCount
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Mark notification as read
     */
    public function markNotificationRead($id)
    {
        $notification = \App\Models\Notification::where('id', $id)
            ->where('user_id', Auth::id())
            ->whereNotIn('type', ['crisis', 'crisis_alert', 'health-alert', 'mental-health-alert', 'risk-alert'])
            ->firstOrFail();
        
        $notification->markAsRead();
        
        return response()->json(['success' => true]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllNotificationsRead()
    {
        \App\Models\Notification::where('user_id', Auth::id())
            ->whereNotIn('type', ['crisis', 'crisis_alert', 'health-alert', 'mental-health-alert', 'risk-alert'])
            ->where('is_read', false)
            ->update(['is_read' => true]);
        
        return response()->json(['success' => true]);
    }

    /**
     * Delete notification
     */
    public function deleteNotification($id)
    {
        $notification = \App\Models\Notification::where('id', $id)
            ->where('user_id', Auth::id())
            ->whereNotIn('type', ['crisis', 'crisis_alert', 'health-alert', 'mental-health-alert', 'risk-alert'])
            ->firstOrFail();

        $notification->delete();

        return response()->json(['success' => true]);
    }

    /**
     * View all notifications (paginated page)
     */
    public function allNotifications(Request $request)
    {
        $notifications = \App\Models\Notification::where('user_id', Auth::id())
            ->whereNotIn('type', ['crisis', 'crisis_alert', 'health-alert', 'mental-health-alert', 'risk-alert'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(30);

        $unreadCount = \App\Models\Notification::where('user_id', Auth::id())
            ->whereNotIn('type', ['crisis', 'crisis_alert', 'health-alert', 'mental-health-alert', 'risk-alert'])
            ->where('is_read', false)
            ->count();

        return view('admin.notifications', compact('notifications', 'unreadCount'));
    }

    /** Keep the legacy moderation URL on the single shared Community Circle feed. */
    public function communityModeration()
    {
        return redirect()->route('student.community');
    }

    public function communityImage($messageId)
    {
        $message = CommunityMessage::findOrFail((int) $messageId);
        $path = (string) ($message->visual_media_path ?: $message->image_path);
        abort_unless((bool) preg_match('/\\Acommunity_(?:media|visuals)\\/[a-f0-9]{40}\\.webp\\z/D', $path), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $response = response()->file($disk->path($path), ['Content-Type' => 'image/webp']);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response;
    }
    public function hideCommunityPost(Request $request, $postId)
    {
        $validated = $request->validate(['reason' => 'required|string|max:500']);
        app(\App\Services\CommunityService::class)->hidePublishedMessage((int) $postId, (int) Auth::id(), trim($validated['reason']));
        if ($request->expectsJson()) return response()->json(['success' => true, 'message' => 'Post removed from Community Circle. Its audit history is preserved.']);
        return back()->with('success', 'Post removed from Community Circle. Its audit history is preserved.');
    }

    public function restoreCommunityPost($postId)
    {
        app(\App\Services\CommunityService::class)->restoreHiddenMessage((int) $postId, (int) Auth::id());
        if (request()->expectsJson()) return response()->json(['success' => true, 'message' => 'Post restored to the shared feed.']);
        return back()->with('success', 'Post restored to the feed.');
    }

    public function pinCommunityPost(Request $request, $postId)
    {
        $validated = $request->validate(['pinned' => 'required|boolean']);
        app(\App\Services\CommunityService::class)->pinMessage((int) $postId, (int) Auth::id(), (bool) $validated['pinned']);
        if ($request->expectsJson()) return response()->json(['success' => true, 'message' => $validated['pinned'] ? 'Post pinned in the shared feed.' : 'Post unpinned.']);
        return back()->with('success', $validated['pinned'] ? 'Community post pinned.' : 'Community post unpinned.');
    }

    public function communityReports()
    {
        $reports = CommunityReport::with(['reporter:id,name'])->whereIn('status', ['pending', 'reviewed', 'actioned', 'dismissed'])->orderByDesc('created_at')->paginate(25);
        return view('admin.community-reports', compact('reports'));
    }

    public function reviewCommunityReport(Request $request, $reportId)
    {
        $validated = $request->validate([
            'status' => 'required|in:reviewed,actioned,dismissed',
            'moderator_notes' => 'nullable|string|max:1000',
        ]);
        $report = CommunityReport::findOrFail($reportId);
        CommunityReportAudit::create([
            'report_id' => $report->id,
            'moderator_id' => Auth::id(),
            'from_status' => $report->status,
            'to_status' => $validated['status'],
            'notes' => $validated['moderator_notes'] ?? null,
        ]);
        $report->update([
            'status' => $validated['status'],
            'moderator_notes' => $validated['moderator_notes'] ?? null,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);
        return back()->with('success', 'Community report updated.');
    }

    public function verifyCommunityStudent($userId)
    {
        $student = User::whereKey($userId)->where('role', 'student')->firstOrFail();
        $student->update(['community_verified_at' => now(), 'community_verified_by' => Auth::id()]);
        return back()->with('success', 'Community enrollment verification recorded.');
    }

    public function unverifyCommunityStudent($userId)
    {
        $student = User::whereKey($userId)->where('role', 'student')->firstOrFail();
        $student->update(['community_verified_at' => null, 'community_verified_by' => null]);
        return back()->with('success', 'Community enrollment verification removed.');
    }
    private function operationalSnapshot(string $period): array
    {
        $minimum = $this->analyticsPrivacyMinimum();
        $start = $period === 'all'
            ? null
            : now()->startOfDay()->subDays(max(0, (int) $period - 1));
        $periodLabel = $period === 'all' ? 'All available time' : 'Last '.$period.' days';
        $withinPeriod = static function ($query) use ($start) {
            return $start ? $query->where('created_at', '>=', $start) : $query;
        };
        $privacyMetric = static function (int $records, int $participants, int $minimum, bool $available = true): array {
            if (! $available) {
                return ['value' => null, 'state' => 'unavailable'];
            }
            if ($records === 0) {
                return ['value' => 0, 'state' => 'zero'];
            }
            if ($participants < $minimum) {
                return ['value' => null, 'state' => 'suppressed'];
            }
            return ['value' => $records, 'state' => 'available'];
        };

        $studentCount = User::where('role', 'student')->count();
        $counselorCount = User::where('role', 'counselor')
            ->where('is_active', true)->where('approval_status', 'approved')->count();
        $adminCount = User::where('role', 'admin')
            ->where('is_active', true)->where('approval_status', 'approved')->count();
        $activeStudentCount = Schema::hasTable('user_profiles')
            ? User::where('role', 'student')->where('is_active', true)
                ->whereHas('profile', fn ($query) => $query->where('last_seen_at', '>=', $start ?? now()->subDays(30)))->count()
            : null;
        $activeStudents = $activeStudentCount === null
            ? ['value' => null, 'state' => 'unavailable']
            : $privacyMetric($activeStudentCount, $activeStudentCount, $minimum);

        $appointmentRows = Schema::hasTable('appointments')
            ? $withinPeriod(DB::table('appointments')->whereIn('status', ['pending', 'confirmed', 'completed', 'cancelled']))
                ->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status')
            : collect();
        $appointmentCounts = collect(['pending', 'confirmed', 'completed', 'cancelled'])
            ->mapWithKeys(fn (string $status) => [$status => (int) ($appointmentRows[$status] ?? 0)]);
        $pendingBacklog = Schema::hasTable('appointments')
            ? (int) DB::table('appointments')->where('status', 'pending')->count()
            : null;

        $messageCount = Schema::hasTable('counselor_messages')
            ? (int) $withinPeriod(DB::table('counselor_messages'))->count()
            : null;
        $unreadMessageCount = Schema::hasTable('counselor_messages')
            ? (int) $withinPeriod(DB::table('counselor_messages'))->where('is_read', false)->count()
            : null;

        $journalRecords = Schema::hasTable('personal_notes')
            ? (int) $withinPeriod(DB::table('personal_notes'))->count()
            : null;
        $journalParticipants = Schema::hasTable('personal_notes')
            ? (int) $withinPeriod(DB::table('personal_notes'))->distinct()->count('user_id')
            : 0;
        $journals = $journalRecords === null
            ? ['value' => null, 'state' => 'unavailable']
            : $privacyMetric($journalRecords, $journalParticipants, $minimum);

        $analytics = $withinPeriod($this->analyticsEntries());
        $aiRecords = (int) (clone $analytics)->count();
        $aiParticipants = (int) (clone $analytics)->distinct()->count('user_id');
        $aiInteractions = $privacyMetric($aiRecords, $aiParticipants, $minimum);

        $newStudents = (int) $withinPeriod(User::where('role', 'student'))->count();
        $canReviewAccounts = auth()->user()?->canReviewAccountVerification() ?? false;
        $pendingReviews = $canReviewAccounts
            ? (int) User::whereIn('approval_status', ['pending', 'under_review', 'information_requested'])->count()
            : null;

        try {
            DB::selectOne('SELECT 1 AS health_check');
            $databaseHealth = 'available';
        } catch (\Throwable $exception) {
            $databaseHealth = 'unavailable';
        }

        $mlListenerHealth = 'unavailable';
        $mlUrl = (string) config('services.mindcare_ml.url', '');
        $mlParts = parse_url($mlUrl);
        if (is_array($mlParts) && isset($mlParts['host'])) {
            $scheme = strtolower((string) ($mlParts['scheme'] ?? 'http'));
            $port = (int) ($mlParts['port'] ?? ($scheme === 'https' ? 443 : 80));
            $host = ($scheme === 'https' ? 'ssl://' : '').$mlParts['host'];
            $socket = @fsockopen($host, $port, $errorCode, $errorMessage, 0.2);
            if (is_resource($socket)) {
                $mlListenerHealth = 'available';
                fclose($socket);
            }
        }

        $activitySummary = [
            ['label' => 'New student accounts', 'count' => $newStudents, 'suppressed' => false, 'date' => $periodLabel],
            ['label' => 'Appointment requests', 'count' => array_sum($appointmentCounts->all()), 'suppressed' => false, 'date' => $periodLabel],
            ['label' => 'Counselor messages · volume only', 'count' => $messageCount, 'suppressed' => false, 'date' => $periodLabel],
            ['label' => 'Personal journal activity', 'count' => $journals['value'], 'suppressed' => $journals['state'] === 'suppressed', 'state' => $journals['state'], 'date' => $periodLabel],
            ['label' => 'Consented AI interactions', 'count' => $aiInteractions['value'], 'suppressed' => $aiInteractions['state'] === 'suppressed', 'state' => $aiInteractions['state'], 'date' => $periodLabel],
        ];

        return [
            'period' => $period,
            'period_label' => $periodLabel,
            'minimum' => $minimum,
            'students' => $studentCount,
            'new_students' => $newStudents,
            'active_students' => $activeStudents,
            'counselors' => $counselorCount,
            'admins' => $adminCount,
            'appointments' => $appointmentCounts,
            'pending_backlog' => $pendingBacklog,
            'messages' => ['value' => $messageCount, 'unread' => $unreadMessageCount, 'state' => $messageCount === null ? 'unavailable' : ($messageCount === 0 ? 'zero' : 'available')],
            'journals' => $journals,
            'ai_interactions' => $aiInteractions,
            'pending_reviews' => $pendingReviews,
            'can_review_accounts' => $canReviewAccounts,
            'database_health' => $databaseHealth,
            'ml_listener_health' => $mlListenerHealth,
            'activity_summary' => $activitySummary,
        ];
    }

    private function reportClassificationSourceGroup(?array $classification): string
    {
        if ($classification === null) {
            return 'other';
        }

        $source = strtolower(trim((string) ($classification['source'] ?? '')));
        if ($source === 'hybrid') {
            return 'hybrid';
        }
        if ($source === 'goemotions_native') {
            return 'goemotions_native';
        }
        if (str_starts_with($source, 'six_class:')) {
            return 'legacy_six_class';
        }
        if (in_array($source, [
            'canonical_registry',
            'canonical_category',
            'legacy_detected_emotion',
            'trained_model',
            'gemma_shadow',
        ], true)) {
            return 'canonical';
        }

        return 'other';
    }

    private function reportLanguageGroup(object $row): string
    {
        $language = strtolower(trim((string) ($row->goemotions_input_language ?? '')));

        return match ($language) {
            'english', 'en', 'en-us', 'en-ph' => 'english',
            'filipino', 'fil', 'tl', 'tagalog' => 'filipino',
            'taglish' => 'taglish',
            default => 'unknown',
        };
    }

    /**
     * Suppress a classification across every date and selectable
     * source/language partition if any cell would expose a sub-threshold count.
     */
    private function unifiedReportsSuppressionMask(
        \Illuminate\Support\Collection $rows,
        UnifiedEmotionAnalytics $analytics,
        int $minimum
    ): array {
        $minimum = max(5, $minimum);
        $periods = [7, 30, 90];
        $nativeLabels = array_values(array_filter(
            (array) config('emotion_taxonomy.goemotions.labels', []),
            'is_string'
        ));
        $baseLabels = ['sadness', 'joy', 'anxiety', 'anger', 'neutral', 'grief'];
        $periodEnd = now()->endOfDay();
        $scopes = [];

        foreach ($rows as $row) {
            $classification = $analytics->selectPrimary($row);
            $createdAt = $row->created_at ?? null;
            if ($createdAt instanceof \DateTimeInterface) {
                $createdAt = \Illuminate\Support\Carbon::instance($createdAt);
            } elseif (is_string($createdAt)) {
                $createdAt = \Illuminate\Support\Carbon::parse($createdAt);
            } else {
                $createdAt = null;
            }
            if (! $createdAt) {
                continue;
            }

            $source = $this->reportClassificationSourceGroup($classification);
            $language = $this->reportLanguageGroup($row);
            $emotionKey = $classification['key'] ?? null;
            $rawLabels = $row->goemotions_labels ?? [];
            if (is_string($rawLabels)) {
                $rawLabels = json_decode($rawLabels, true) ?: [];
            }
            $acceptedLabels = array_values(array_unique(array_filter(
                (array) $rawLabels,
                static fn ($label): bool => is_string($label) && in_array($label, $nativeLabels, true)
            )));
            $goemotionsAccepted = ($row->goemotions_status ?? null) === 'ok';
            $baseLabel = strtolower(trim((string) ($row->base_emotion_label ?? '')));
            $baseAccepted = in_array($baseLabel, $baseLabels, true)
                && in_array($row->base_emotion_source ?? null, ['ml_server_trained', 'trained_model'], true);

            foreach (array_unique(['all', $source]) as $sourceScope) {
                foreach (array_unique(['all', $language]) as $languageScope) {
                    $dailyScopeKey = 'daily|'.$sourceScope.'|'.$languageScope;
                    $date = $createdAt->format('Y-m-d');
                    $userKey = (string) $row->user_id;
                    if ($emotionKey !== null) {
                        $scopes[$dailyScopeKey]['buckets'][$date][$emotionKey]['count'] =
                            ($scopes[$dailyScopeKey]['buckets'][$date][$emotionKey]['count'] ?? 0) + 1;
                        $scopes[$dailyScopeKey]['buckets'][$date][$emotionKey]['users'][$userKey] = true;
                    }
                    if ($goemotionsAccepted) {
                        foreach ($acceptedLabels as $labelIndex => $label) {
                            foreach (['native', $labelIndex === 0 ? 'top' : 'secondary'] as $modelScope) {
                                $scopes[$dailyScopeKey][$modelScope][$label]['count'] =
                                    ($scopes[$dailyScopeKey][$modelScope][$label]['count'] ?? 0) + 1;
                                $scopes[$dailyScopeKey][$modelScope][$label]['users'][$userKey] = true;
                            }
                        }
                    }
                    $coverageGroup = $this->reportGoEmotionsCoverageGroup($row->goemotions_status ?? null);
                    $scopes[$dailyScopeKey]['coverage'][$coverageGroup]['count'] =
                        ($scopes[$dailyScopeKey]['coverage'][$coverageGroup]['count'] ?? 0) + 1;
                    $scopes[$dailyScopeKey]['coverage'][$coverageGroup]['users'][$userKey] = true;
                    if ($baseAccepted) {
                        $scopes[$dailyScopeKey]['base'][$baseLabel]['count'] =
                            ($scopes[$dailyScopeKey]['base'][$baseLabel]['count'] ?? 0) + 1;
                        $scopes[$dailyScopeKey]['base'][$baseLabel]['users'][$userKey] = true;
                    }
                }
            }

            if ($emotionKey === null) {
                continue;
            }
            foreach ($periods as $period) {
                $periodStart = $periodEnd->copy()->startOfDay()->subDays($period - 1);
                if ($createdAt->lt($periodStart) || $createdAt->gt($periodEnd)) {
                    continue;
                }

                $dayOffset = (int) $periodStart->diffInDays($createdAt->copy()->startOfDay());
                $bucket = $period === 7
                    ? $createdAt->format('Y-m-d')
                    : (string) intdiv($dayOffset, 7);
                foreach (array_unique(['all', $source]) as $sourceScope) {
                    foreach (array_unique(['all', $language]) as $languageScope) {
                        $scopeKey = $period.'|'.$sourceScope.'|'.$languageScope;
                        $scopes[$scopeKey]['distribution'][$emotionKey]['count'] =
                            ($scopes[$scopeKey]['distribution'][$emotionKey]['count'] ?? 0) + 1;
                        $scopes[$scopeKey]['distribution'][$emotionKey]['users'][(string) $row->user_id] = true;
                        $scopes[$scopeKey]['buckets'][$bucket][$emotionKey]['count'] =
                            ($scopes[$scopeKey]['buckets'][$bucket][$emotionKey]['count'] ?? 0) + 1;
                        $scopes[$scopeKey]['buckets'][$bucket][$emotionKey]['users'][(string) $row->user_id] = true;
                    }
                }
            }
        }

        $hiddenUnified = [];
        $hiddenGoEmotions = ['labels' => [], 'base' => [], 'status' => []];
        $markSuppressedCells = static function (array $cells) use (&$hiddenUnified, $minimum): void {
            $suppressed = [];
            $visiblePositive = [];
            foreach ($cells as $key => $cell) {
                $count = (int) ($cell['count'] ?? 0);
                if ($count === 0) {
                    continue;
                }

                if (count($cell['users'] ?? []) < $minimum) {
                    $suppressed[] = (string) $key;
                } else {
                    $visiblePositive[(string) $key] = $count;
                }
            }

            foreach ($suppressed as $key) {
                $hiddenUnified[$key] = true;
            }
            if (count($suppressed) === 1 && $visiblePositive !== []) {
                asort($visiblePositive);
                $hiddenUnified[(string) array_key_first($visiblePositive)] = true;
            }
        };
        $markModelCells = static function (array $cells, array &$mask, bool $exclusive) use ($minimum): void {
            $suppressed = [];
            $visiblePositive = [];
            foreach ($cells as $key => $cell) {
                $count = (int) ($cell['count'] ?? 0);
                if ($count === 0) {
                    continue;
                }

                if (count($cell['users'] ?? []) < $minimum) {
                    $suppressed[] = (string) $key;
                } else {
                    $visiblePositive[(string) $key] = $count;
                }
            }
            foreach ($suppressed as $key) {
                $mask[$key] = true;
            }
            if ($exclusive && count($suppressed) === 1 && $visiblePositive !== []) {
                asort($visiblePositive);
                $mask[(string) array_key_first($visiblePositive)] = true;
            }
        };

        foreach ($scopes as $scope) {
            $markSuppressedCells($scope['distribution'] ?? []);
            foreach ($scope['buckets'] ?? [] as $bucketCells) {
                $markSuppressedCells($bucketCells);
            }
            $markModelCells($scope['native'] ?? [], $hiddenGoEmotions['labels'], false);
            $markModelCells($scope['top'] ?? [], $hiddenGoEmotions['labels'], true);
            $markModelCells($scope['secondary'] ?? [], $hiddenGoEmotions['labels'], false);
            $markModelCells($scope['base'] ?? [], $hiddenGoEmotions['base'], true);
            $markModelCells($scope['coverage'] ?? [], $hiddenGoEmotions['status'], true);
        }

        return [
            'unified' => $hiddenUnified,
            'goemotions' => $hiddenGoEmotions,
        ];
    }

    private function reportGoEmotionsCoverageGroup($status): string
    {
        return match (strtolower(trim((string) $status))) {
            'ok' => 'accepted',
            'abstained', 'uncertain' => 'abstained',
            'error' => 'error',
            'unavailable', 'restricted' => 'unavailable',
            default => 'unavailable',
        };
    }

    private function reportsGoEmotionsCoverage(
        \Illuminate\Support\Collection $rows,
        array $hidden,
        int $minimum
    ): \Illuminate\Support\Collection {
        $minimum = max(5, $minimum);
        $items = collect(['accepted', 'abstained', 'error', 'unavailable'])->map(function (string $status) use ($rows, $hidden, $minimum): array {
            $matching = $rows->filter(
                fn ($row): bool => $this->reportGoEmotionsCoverageGroup($row->goemotions_status ?? null) === $status
            );
            $count = $matching->count();
            $participants = $matching->pluck('user_id')->filter()->unique()->count();
            $suppressed = isset($hidden[$status]) || ($count > 0 && $participants < $minimum);

            return [
                'label' => $status,
                'count' => $suppressed ? null : $count,
                'suppressed' => $suppressed,
            ];
        });

        return $this->suppressComplementaryCell($items);
    }

    private function applyUnifiedReportsSuppressionMask(array $summary, array $hidden): array
    {
        $hiddenKeys = array_fill_keys(array_keys($hidden), true);
        $distribution = collect($summary['unified_distribution'] ?? []);
        $distribution = $distribution->map(function (array $item) use ($hiddenKeys): array {
            if (isset($hiddenKeys[$item['key']])) {
                $item['count'] = null;
                $item['state'] = 'withheld';
                $item['suppressed'] = true;
            }
            return $item;
        });

        if ($distribution->where('state', 'withheld')->count() === 1) {
            $complementary = $distribution
                ->filter(fn (array $item): bool => $item['state'] === 'count' && (int) $item['count'] > 0)
                ->sortBy('count')
                ->first();
            if ($complementary !== null) {
                $hiddenKeys[$complementary['key']] = true;
                $distribution = $distribution->map(function (array $item) use ($complementary): array {
                    if ($item['key'] === $complementary['key']) {
                        $item['count'] = null;
                        $item['state'] = 'withheld';
                        $item['suppressed'] = true;
                    }
                    return $item;
                });
            }
        }

        $trends = collect($summary['unified_trends'] ?? []);
        $trendStates = collect($summary['unified_trend_states'] ?? []);
        $pointCount = $summary['unified_dates']->count();
        foreach ($hiddenKeys as $key => $_) {
            if (! $trends->has($key)) {
                continue;
            }
            $trends->put($key, collect(array_fill(0, $pointCount, null)));
            $trendStates->put($key, collect(array_fill(0, $pointCount, 'withheld')));
        }

        $distribution = $distribution
            ->sortBy([
                ['state', 'asc'],
                ['count', 'desc'],
                ['display_name', 'asc'],
            ])
            ->values();
        $hasPositive = $distribution->contains(
            fn (array $item): bool => $item['state'] === 'count' && (int) $item['count'] > 0
        );
        $hasWithheld = $distribution->contains(fn (array $item): bool => $item['state'] === 'withheld');
        $defaultKeys = $distribution
            ->filter(fn (array $item): bool => $item['state'] === 'count' && (int) $item['count'] > 0)
            ->take(3)
            ->pluck('key')
            ->values();
        $selectedStates = $defaultKeys->flatMap(fn (string $key) => $trendStates->get($key, collect()));
        $chartVisible = $defaultKeys->contains(
            fn (string $key): bool => $trends->get($key, collect())->contains(
                fn ($value): bool => $value !== null && (int) $value > 0
            )
        );
        $summary['unified_distribution'] = $distribution;
        $summary['unified_distribution_compact'] = $distribution
            ->filter(fn (array $item): bool => $item['state'] === 'count' && (int) $item['count'] > 0)
            ->take(8)
            ->values();
        $summary['unified_distribution_empty_state'] = $hasPositive
            ? null
            : ($hasWithheld ? 'withheld' : ($summary['unified_data_state'] ?? 'unavailable'));
        $summary['unified_trends'] = $trends;
        $summary['unified_trend_states'] = $trendStates;
        $summary['unified_default_keys'] = $defaultKeys;
        $summary['unified_data_state'] = ! $hasPositive && $hasWithheld
            ? 'withheld'
            : ($summary['unified_data_state'] ?? 'unavailable');
        $summary['unified_chart_initial_visible'] = $chartVisible;
        $summary['unified_chart_initial_message'] = $chartVisible
            ? ''
            : ($selectedStates->contains('withheld') || $hasWithheld
                ? 'Trend values are withheld for privacy; gaps are not zero.'
                : ($summary['unified_chart_initial_message'] ?? 'No publishable trend values are available.'));

        return $summary;
    }

    private function withUnifiedTrendRenderMetadata(array $summary): array
    {
        $dates = collect($summary['unified_dates'] ?? [])->values();
        $trends = collect($summary['unified_trends'] ?? []);
        $trendStates = collect($summary['unified_trend_states'] ?? []);
        $renderMetadata = collect();

        foreach (collect($summary['unified_catalog'] ?? []) as $item) {
            $key = $item['key'] ?? null;
            if (! is_string($key) || $key === '') {
                continue;
            }

            $rawValues = collect($trends->get($key, []))->values();
            $rawStates = collect($trendStates->get($key, []))->values();
            $values = [];
            $states = [];
            $publishablePointCount = 0;
            $adjacentSegmentCount = 0;
            $previousPointPublishable = false;

            for ($index = 0; $index < $dates->count(); $index++) {
                $state = $rawStates->get($index);
                $value = $rawValues->get($index);
                if (! in_array($state, ['count', 'zero', 'withheld', 'unavailable', 'abstained'], true)) {
                    $state = 'unavailable';
                }

                $numericValue = null;
                if (in_array($state, ['count', 'zero'], true)
                    && $value !== null
                    && (is_int($value) || is_float($value) || (is_string($value) && trim($value) !== '' && is_numeric($value)))) {
                    $candidate = (float) $value;
                    if (is_finite($candidate)
                        && $candidate >= 0
                        && $candidate <= PHP_INT_MAX
                        && floor($candidate) === $candidate
                        && ! ($state === 'zero' && $candidate !== 0.0)) {
                        $numericValue = (int) $candidate;
                    } else {
                        $state = 'unavailable';
                    }
                } elseif (in_array($state, ['count', 'zero'], true)) {
                    $state = 'unavailable';
                }

                $pointPublishable = in_array($state, ['count', 'zero'], true) && $numericValue !== null;
                if ($pointPublishable) {
                    $publishablePointCount++;
                    if ($previousPointPublishable) {
                        $adjacentSegmentCount++;
                    }
                }
                $previousPointPublishable = $pointPublishable;
                $values[] = $pointPublishable ? $numericValue : null;
                $states[] = $state;
            }

            $trends->put($key, collect($values));
            $trendStates->put($key, collect($states));
            $renderMetadata->put($key, [
                'interval_count' => $dates->count(),
                'publishable_point_count' => $publishablePointCount,
                'has_drawable_line' => $publishablePointCount >= 2,
                'has_adjacent_drawable_segment' => $adjacentSegmentCount > 0,
            ]);
        }

        $summary['unified_trends'] = $trends;
        $summary['unified_trend_states'] = $trendStates;
        $summary['unified_trend_render_metadata'] = $renderMetadata;

        return $summary;
    }

    private function applyGoEmotionsReportsSuppressionMask(array $summary, array $hidden): array
    {
        foreach (['native', 'top', 'secondary'] as $group) {
            $items = collect($summary[$group] ?? [])->map(function (array $item) use ($hidden): array {
                if (isset($hidden['labels'][$item['label']])) {
                    $item['count'] = null;
                    $item['percentage'] = null;
                    $item['suppressed'] = true;
                }
                return $item;
            });
            if ($group === 'top') {
                $items = $this->suppressComplementaryCell($items);
            }
            if ($items->contains(fn (array $item): bool => $item['suppressed'])) {
                $items = $items->map(function (array $item): array {
                    $item['percentage'] = null;
                    return $item;
                });
            }
            $summary[$group] = $items;
        }

        $base = collect($summary['base'] ?? [])->map(function (array $item) use ($hidden): array {
            if (isset($hidden['base'][$item['label']])) {
                $item['count'] = null;
                $item['percentage'] = null;
                $item['suppressed'] = true;
            }
            return $item;
        });
        $summary['base'] = $this->suppressComplementaryCell($base);
        if ($summary['base']->contains(fn (array $item): bool => $item['suppressed'])) {
            $summary['base'] = $summary['base']->map(function (array $item): array {
                $item['percentage'] = null;
                return $item;
            });
            $summary['base_recorded'] = null;
        }

        return $summary;
    }

    private function analyticsEntries(bool $demoMode = false)
    {
        $hasConsentHistory = $this->analyticsSchema($demoMode)->hasTable('privacy_consent_events');
        $policyVersion = (string) config('privacy.consent_policy_version');
        $legacyConsent = (array) config('privacy.legacy_emotion_analytics', []);
        if ($demoMode) {
            $legacyConsent = [];
        }
        $institutionalFallbackEnabled = filter_var(
            $legacyConsent['enabled'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );
        $syntheticTest = (array) ($legacyConsent['synthetic_test'] ?? []);
        $syntheticTestMode = filter_var($syntheticTest['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($institutionalFallbackEnabled && $syntheticTestMode) {
            throw new \LogicException('Choose either institutional approval or the isolated synthetic test mode.');
        }

        $legacyFallbackEnabled = $institutionalFallbackEnabled || $syntheticTestMode;
        $syntheticUserIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($syntheticTest['user_ids'] ?? [])),
            static fn (int $id): bool => $id > 0
        )));
        $legacyScopeEndsAt = null;

        if ($legacyFallbackEnabled) {
            $authorizationReference = $syntheticTestMode
                ? trim((string) ($syntheticTest['developer_authorization_reference'] ?? ''))
                : trim((string) ($legacyConsent['approval_reference'] ?? ''));
            $approvedPolicyVersion = $syntheticTestMode
                ? trim((string) ($syntheticTest['policy_version'] ?? ''))
                : trim((string) ($legacyConsent['approved_policy_version'] ?? ''));
            $configuredCutoff = $syntheticTestMode
                ? trim((string) ($syntheticTest['scope_ends_at'] ?? ''))
                : trim((string) ($legacyConsent['scope_ends_at'] ?? ''));

            if ($authorizationReference === ''
                || $approvedPolicyVersion === ''
                || $approvedPolicyVersion !== $policyVersion
                || $configuredCutoff === ''
                || ($syntheticTestMode && $syntheticUserIds === [])) {
                throw new \LogicException(
                    'Legacy emotional analytics requires an authorization reference, matching policy version, and verified scope cutoff; synthetic mode also requires an explicit user allowlist.'
                );
            }

            $cutoff = \Carbon\Carbon::parse($configuredCutoff);
            if ($cutoff->greaterThanOrEqualTo(now())) {
                throw new \LogicException('The legacy emotional analytics cutoff must be in the past.');
            }
            $legacyScopeEndsAt = $cutoff->toDateTimeString();
        }

        $query = ($demoMode ? EmotionalEntry::on('emotion_demo') : EmotionalEntry::query())
            ->whereHas('user.privacySetting', function ($query) use (
                $hasConsentHistory,
                $legacyFallbackEnabled,
                $legacyScopeEndsAt,
                $policyVersion
            ): void {
                $query->withCurrentConsent('share_analytics')
                    ->withCurrentConsent('allow_ai_recommendations');

                $query->where(function ($emotionConsent) use (
                    $legacyFallbackEnabled,
                    $legacyScopeEndsAt,
                    $policyVersion
                ): void {
                    $emotionConsent->withCurrentConsent('share_emotion_data');

                    if ($legacyFallbackEnabled) {
                        $emotionConsent->orWhere(function ($legacySnapshot) use (
                            $legacyScopeEndsAt,
                            $policyVersion
                        ): void {
                            $legacySnapshot->where('share_emotion_data', true)
                                ->where('consent_policy_version', $policyVersion)
                                ->where('consent_source', 'self_service_privacy_page')
                                ->whereColumn('privacy_settings.updated_at', '<', 'emotional_entries.created_at')
                                ->where('emotional_entries.created_at', '<', $legacyScopeEndsAt);
                        });
                    }
                });

                if (! $hasConsentHistory) {
                    $query->whereColumn('analytics_consented_at', '<', 'emotional_entries.created_at')
                        ->whereColumn('ai_recommendations_consented_at', '<', 'emotional_entries.created_at')
                        ->where(function ($emotionTimestamp) use (
                            $legacyFallbackEnabled,
                            $legacyScopeEndsAt,
                            $policyVersion
                        ): void {
                            $emotionTimestamp->whereColumn(
                                'share_emotion_data_consented_at',
                                '<',
                                'emotional_entries.created_at'
                            );

                            if ($legacyFallbackEnabled) {
                                $emotionTimestamp->orWhere(function ($legacySnapshot) use (
                                    $legacyScopeEndsAt,
                                    $policyVersion
                                ): void {
                                    $legacySnapshot->where('share_emotion_data', true)
                                        ->where('consent_policy_version', $policyVersion)
                                        ->where('consent_source', 'self_service_privacy_page')
                                        ->whereColumn(
                                            'privacy_settings.updated_at',
                                            '<',
                                            'emotional_entries.created_at'
                                        )
                                        ->where('emotional_entries.created_at', '<', $legacyScopeEndsAt);
                                });
                            }
                        });
                }
            });

        if ($syntheticTestMode) {
            $query->whereIn('emotional_entries.user_id', $syntheticUserIds);
        }

        if ($hasConsentHistory) {
            foreach (['allow_ai_recommendations', 'share_analytics', 'share_emotion_data'] as $permission) {
                $timestamp = PrivacySetting::OPTIONAL_CONSENTS[$permission];
                $snapshotEligibility = 'consent_snapshot.'.$timestamp.' IS NOT NULL'
                    .' AND consent_snapshot.'.$timestamp.' < emotional_entries.created_at';
                $snapshotBindings = [];

                if ($permission === 'share_emotion_data' && $legacyFallbackEnabled) {
                    $snapshotEligibility = '(
                        (
                            consent_snapshot.share_emotion_data_consented_at IS NOT NULL
                            AND consent_snapshot.share_emotion_data_consented_at < emotional_entries.created_at
                        )
                        OR
                        (
                            consent_snapshot.consent_source = ?
                            AND consent_snapshot.updated_at < emotional_entries.created_at
                            AND emotional_entries.created_at < ?
                            AND NOT EXISTS (
                                SELECT 1 FROM privacy_consent_events AS legacy_consent_event
                                WHERE legacy_consent_event.user_id = emotional_entries.user_id
                                    AND legacy_consent_event.permission = ?
                                    AND legacy_consent_event.recorded_at <= emotional_entries.created_at
                            )
                        )
                    )';
                    $snapshotBindings = [
                        'self_service_privacy_page',
                        $legacyScopeEndsAt,
                        $permission,
                    ];
                }

                $query->whereRaw(
                    '(
                        (
                            EXISTS (
                                SELECT 1 FROM privacy_consent_events AS prior_consent
                                WHERE prior_consent.user_id = emotional_entries.user_id
                                    AND prior_consent.permission = ?
                                    AND prior_consent.policy_version = ?
                                    AND prior_consent.recorded_at < emotional_entries.created_at
                            )
                            AND COALESCE((
                                SELECT consent_event.granted FROM privacy_consent_events AS consent_event
                                WHERE consent_event.user_id = emotional_entries.user_id
                                    AND consent_event.permission = ?
                                    AND consent_event.policy_version = ?
                                    AND consent_event.recorded_at < emotional_entries.created_at
                                ORDER BY consent_event.recorded_at DESC, consent_event.id DESC
                                LIMIT 1
                            ), 0) = 1
                        )
                        OR
                        (
                            NOT EXISTS (
                                SELECT 1 FROM privacy_consent_events AS prior_consent
                                WHERE prior_consent.user_id = emotional_entries.user_id
                                    AND prior_consent.permission = ?
                                    AND prior_consent.policy_version = ?
                                    AND prior_consent.recorded_at <= emotional_entries.created_at
                            )
                            AND EXISTS (
                                SELECT 1 FROM privacy_settings AS consent_snapshot
                                WHERE consent_snapshot.user_id = emotional_entries.user_id
                                    AND consent_snapshot.'.$permission.' = 1
                                    AND '.$snapshotEligibility.'
                                    AND consent_snapshot.consent_policy_version = ?
                            )
                        )
                    )',
                    [
                        $permission, $policyVersion,
                        $permission, $policyVersion,
                        $permission, $policyVersion,
                        ...$snapshotBindings,
                        $policyVersion,
                    ]
                );
            }
        }

        // Gemma shadow labels are excluded from official Admin statistics until
        // the separate, explicit analytics gate is enabled. This keeps the
        // six-class production classifier authoritative by default.
        if (! config('services.mindcare_ml.detailed_emotion_shadow.admin_enabled', false)) {
            $query->where(function ($query): void {
                $query->whereNull('emotion_classification_source')
                    ->orWhere('emotion_classification_source', '!=', 'gemma_shadow');
            });
        }

        return $query;
    }

    private function analyticsPrivacyMinimum(): int
    {
        return max(5, (int) config('privacy.analytics_min_group_size', 5));
    }

    private function resolveEmotionalAnalyticsDemoMode(Request $request): bool
    {
        if ($request->query('demo') !== '1') {
            return false;
        }

        abort_unless((bool) config('privacy.emotional_analytics_demo.enabled'), 404);
        abort_unless(config('database.connections.emotion_demo.driver') === 'sqlite', 503);

        $database = config('database.connections.emotion_demo.database');
        if ($database !== ':memory:' && (! is_string($database) || ! is_file($database) || ! is_readable($database))) {
            abort(503, 'The isolated synthetic analytics fixture is not available.');
        }

        return true;
    }

    private function analyticsSchema(bool $demoMode = false)
    {
        return $demoMode ? Schema::connection('emotion_demo') : Schema::getFacadeRoot();
    }

    private function hasAnalyticsColumn(string $table, string $column, bool $demoMode = false): bool
    {
        return $this->analyticsSchema($demoMode)->hasColumn($table, $column);
    }

    private function buildDashboardNativeAnalytics(
        \Illuminate\Support\Collection $sourceRows,
        array $labels,
        \Carbon\Carbon $periodStart,
        \Carbon\Carbon $periodEnd,
        int $period,
        int $minimum
    ): array {
        $minimum = max(5, $minimum);
        $periodStart = $periodStart->copy()->startOfDay();
        $periodEnd = $periodEnd->copy()->endOfDay();
        $granularity = $period === 7 ? 'Daily' : 'Weekly';
        $intervalDays = $period === 7 ? 1 : 7;

        $groupByLabel = [];
        $groups = (array) config('emotion_taxonomy.goemotions.sentiment_groups', []);
        foreach ($groups as $groupKey => $group) {
            foreach ((array) ($group['labels'] ?? []) as $label) {
                if (is_string($label)) {
                    $groupByLabel[$label] = (string) $groupKey;
                }
            }
        }

        $entries = $sourceRows->map(function ($row) use ($labels, $groupByLabel): array {
            $topLabel = $this->dashboardNativeTopLabel($row->goemotions_labels, $labels);
            $hasNativeOutput = $row->goemotions_status === 'ok' && $topLabel !== null;
            $rawLabels = $row->goemotions_labels;
            if (is_string($rawLabels)) {
                $rawLabels = json_decode($rawLabels, true) ?: [];
            }
            $hasAnyLabel = collect((array) $rawLabels)->contains(fn ($label) => is_string($label) && trim($label) !== '');

            return [
                'user_id' => $row->user_id,
                'created_at' => $row->created_at,
                'status' => $row->goemotions_status,
                'has_native_output' => $hasNativeOutput,
                'is_successful_abstention' => $row->goemotions_status === 'ok' && ! $hasAnyLabel,
                'top_label' => $hasNativeOutput ? $topLabel : null,
                'sentiment_group' => $hasNativeOutput ? ($groupByLabel[$topLabel] ?? null) : null,
            ];
        });
        $accepted = $entries->where('has_native_output', true);
        $emptyOutputState = $this->dashboardNativeEmptyOutputState($entries);

        $distribution = collect($labels)->map(function (string $label) use ($accepted, $entries, $minimum, $emptyOutputState): array {
            $matching = $accepted->where('top_label', $label);
            $count = $matching->count();
            $participants = $matching->pluck('user_id')->filter()->unique()->count();
            $state = $count > 0
                ? ($participants >= $minimum ? 'count' : 'withheld')
                : ($accepted->isEmpty() && $entries->isNotEmpty() ? $emptyOutputState : 'zero');

            return [
                'label' => $label,
                'display_name' => ucfirst(str_replace('_', ' ', $label)),
                'count' => in_array($state, ['count', 'zero'], true) ? $count : null,
                'state' => $state,
                'suppressed' => $state === 'withheld',
            ];
        })->values();

        $buckets = [];
        $cursor = $periodStart->copy();
        while ($cursor->lte($periodEnd)) {
            $bucketStart = $cursor->copy();
            $bucketEnd = $bucketStart->copy()->addDays($intervalDays - 1)->endOfDay();
            if ($bucketEnd->gt($periodEnd)) {
                $bucketEnd = $periodEnd->copy();
            }

            $buckets[] = [
                'start' => $bucketStart,
                'end' => $bucketEnd,
                'label' => $intervalDays === 1
                    ? $bucketStart->format('M j')
                    : $bucketStart->format('M j').'–'.$bucketEnd->format('M j'),
            ];
            $cursor = $bucketEnd->copy()->startOfDay()->addDay();
        }

        $pointsByLabel = array_fill_keys($labels, []);
        foreach ($buckets as $bucket) {
            $bucketRows = $entries->filter(fn (array $row): bool => $row['created_at']
                && $row['created_at']->gte($bucket['start'])
                && $row['created_at']->lte($bucket['end']));
            $acceptedBucketRows = $bucketRows->where('has_native_output', true);

            foreach ($labels as $label) {
                $matching = $acceptedBucketRows->where('top_label', $label);
                $count = $matching->count();
                $participants = $matching->pluck('user_id')->filter()->unique()->count();
                $state = $acceptedBucketRows->isEmpty()
                    ? ($bucketRows->isEmpty() ? 'zero' : $this->dashboardNativeEmptyOutputState($bucketRows))
                    : ($count === 0
                        ? 'zero'
                        : ($participants >= $minimum ? 'count' : 'withheld'));

                $pointsByLabel[$label][] = [
                    'value' => in_array($state, ['count', 'zero'], true) ? $count : null,
                    'state' => $state,
                    'raw_count' => $count,
                ];
            }
        }

        foreach ($labels as $label) {
            $points = collect($pointsByLabel[$label]);
            $hiddenPositivePoints = $points->filter(fn (array $point): bool => $point['raw_count'] > 0
                && in_array($point['state'], ['withheld', 'unavailable'], true));
            if ($hiddenPositivePoints->count() !== 1) {
                continue;
            }

            $complementaryIndex = $points
                ->filter(fn (array $point): bool => $point['state'] === 'count' && $point['raw_count'] > 0)
                ->sortBy('raw_count')
                ->keys()
                ->first();

            if ($complementaryIndex !== null) {
                $pointsByLabel[$label][$complementaryIndex]['value'] = null;
                $pointsByLabel[$label][$complementaryIndex]['state'] = 'withheld';
                continue;
            }

            $distribution = $distribution->map(function (array $item) use ($label): array {
                if ($item['label'] === $label && $item['state'] === 'count') {
                    $item['count'] = null;
                    $item['state'] = 'withheld';
                    $item['suppressed'] = true;
                }

                return $item;
            });
        }

        $distribution = $this->suppressComplementaryCell($distribution)
            ->map(function (array $item): array {
                if ($item['suppressed']) {
                    $item['count'] = null;
                    $item['state'] = 'withheld';
                }

                return $item;
            })
            ->sortByDesc(fn (array $item) => $item['count'] ?? -1)
            ->values();

        foreach ($distribution->filter(fn (array $item): bool => $item['suppressed'])->pluck('label') as $label) {
            $points = collect($pointsByLabel[$label] ?? []);
            $hasHiddenPositivePoint = $points->contains(fn (array $point): bool => $point['raw_count'] > 0
                && $point['state'] === 'withheld');
            if ($hasHiddenPositivePoint) {
                continue;
            }

            $complementaryIndex = $points
                ->filter(fn (array $point): bool => $point['state'] === 'count' && $point['raw_count'] > 0)
                ->sortBy('raw_count')
                ->keys()
                ->first();

            if ($complementaryIndex !== null) {
                $pointsByLabel[$label][$complementaryIndex]['value'] = null;
                $pointsByLabel[$label][$complementaryIndex]['state'] = 'withheld';
            }
        }

        $sentimentAnalytics = $this->buildDashboardSentimentAnalytics(
            $entries,
            $accepted,
            $groups,
            $buckets,
            $pointsByLabel,
            $distribution,
            $minimum,
            $emptyOutputState
        );

        $trends = collect();
        $trendStates = collect();
        $trendSeriesStates = collect();
        foreach ($labels as $label) {
            $points = collect($pointsByLabel[$label]);
            $states = $points->pluck('state')->values();
            $hasPositiveValue = $points->contains(fn (array $point): bool => $point['state'] === 'count');
            $hasWithheld = $states->contains('withheld');
            $hasUnavailable = $states->contains('unavailable');

            $trends->put($label, $points->pluck('value')->values());
            $trendStates->put($label, $states);
            $trendSeriesStates->put($label, $hasPositiveValue
                ? 'available'
                : ($hasUnavailable ? 'unavailable' : ($hasWithheld ? 'withheld' : 'zero')));
        }

        $compactDistribution = $distribution
            ->filter(fn (array $item): bool => $item['state'] === 'count' && $item['count'] > 0)
            ->take(8)
            ->values();
        $defaultLabels = $distribution
            ->filter(fn (array $item): bool => $item['state'] === 'count' && $item['count'] > 0)
            ->take(3)
            ->pluck('label')
            ->values();

        $initialPoints = $defaultLabels->flatMap(fn (string $label) => collect($pointsByLabel[$label] ?? []));
        $initialChartVisible = $initialPoints->contains(fn (array $point): bool => $point['state'] === 'count' && $point['value'] > 0);
        $initialHasWithheld = $initialPoints->contains(fn (array $point): bool => $point['state'] === 'withheld');
        $initialHasUnavailable = $initialPoints->contains(fn (array $point): bool => $point['state'] === 'unavailable');
        $hasPublishableDistribution = $compactDistribution->isNotEmpty();
        $hasWithheldDistribution = $distribution->contains(fn (array $item): bool => $item['state'] === 'withheld');
        $hasUnavailableDistribution = $distribution->contains(fn (array $item): bool => $item['state'] === 'unavailable');
        $distributionEmptyState = $hasPublishableDistribution
            ? null
            : ($hasWithheldDistribution
                ? 'withheld'
                : ($hasUnavailableDistribution
                    ? 'unavailable'
                    : ($distribution->contains(fn (array $item): bool => $item['state'] === 'abstained') ? 'abstained' : 'zero')));

        $hasUnresolvedTrendCells = false;
        foreach ($pointsByLabel as $points) {
            foreach ($points as $point) {
                if (in_array($point['state'], ['withheld', 'unavailable'], true)) {
                    $hasUnresolvedTrendCells = true;
                    break 2;
                }
            }
        }
        $acceptedParticipants = $accepted->pluck('user_id')->filter()->unique()->count();
        $eligibleParticipants = $entries->pluck('user_id')->filter()->unique()->count();
        $coverage = ['state' => 'unavailable', 'percentage' => null];
        if ($entries->isEmpty()) {
            $coverage['state'] = 'not_applicable';
        } elseif ($accepted->isEmpty()) {
            $coverage['state'] = $emptyOutputState;
        } elseif ($eligibleParticipants < $minimum
            || $acceptedParticipants < $minimum
            || $hasWithheldDistribution
            || $hasUnresolvedTrendCells) {
            $coverage['state'] = 'withheld';
        } else {
            $coverage = [
                'state' => 'available',
                'percentage' => round(($accepted->count() / $entries->count()) * 100, 1),
            ];
        }

        if ($initialChartVisible) {
            $initialMessage = $initialHasWithheld && $initialHasUnavailable
                ? 'Some intervals are withheld for privacy; native GoEmotions results are unavailable for others.'
                : ($initialHasWithheld
                    ? 'Some intervals are withheld to protect privacy.'
                    : ($initialHasUnavailable ? 'Some intervals are unavailable because native GoEmotions results are missing.' : ''));
        } elseif ($hasPublishableDistribution) {
            if ($initialHasWithheld && $initialHasUnavailable) {
                $initialMessage = 'The period-level distribution is available; '.$granularity.' intervals are withheld for privacy or unavailable where native results are missing.';
            } elseif ($initialHasWithheld) {
                $initialMessage = 'The period-level distribution is available; '.$granularity.' intervals do not meet the privacy threshold.';
            } elseif ($initialHasUnavailable) {
                $initialMessage = 'The period-level distribution is available; some '.$granularity.' intervals lack stored native results.';
            } else {
                $initialMessage = 'The period-level distribution is available, but no publishable '.$granularity.' trend point exists.';
            }
        } else {
            $initialMessage = $emptyOutputState === 'abstained'
                ? 'Native classification completed, but no label met its acceptance threshold.'
                : '';
        }

        return [
            'native_distribution' => $distribution,
            'native_distribution_compact' => $compactDistribution,
            'native_coverage' => $coverage,
            'native_trends' => $trends,
            'native_trend_states' => $trendStates,
            'native_trend_series_states' => $trendSeriesStates,
            'native_dates' => collect($buckets)->pluck('label')->values(),
            'native_default_labels' => $defaultLabels,
            'native_period' => (string) $period,
            'native_granularity' => $granularity,
            'native_data_state' => $accepted->isNotEmpty()
                ? 'available'
                : ($entries->isEmpty() ? 'zero' : $emptyOutputState),
            'native_distribution_empty_state' => $distributionEmptyState,
            'native_presentation' => $initialChartVisible ? 'chart' : 'distribution-primary',
            'native_chart_initial_visible' => $initialChartVisible,
            'native_chart_initial_message' => $initialMessage,
        ] + $sentimentAnalytics;
    }

    private function dashboardNativeEmptyOutputState(\Illuminate\Support\Collection $entries): string
    {
        if ($entries->isEmpty()) {
            return 'zero';
        }

        return $entries->every(fn (array $entry): bool => $entry['is_successful_abstention'])
            ? 'abstained'
            : 'unavailable';
    }

    private function buildDashboardSentimentAnalytics(
        \Illuminate\Support\Collection $entries,
        \Illuminate\Support\Collection $accepted,
        array $groups,
        array $buckets,
        array $nativePointsByLabel,
        \Illuminate\Support\Collection $nativeDistribution,
        int $minimum,
        string $emptyOutputState
    ): array {
        $validGroups = collect($groups)
            ->filter(fn ($group, $key): bool => is_string($key)
                && is_array($group)
                && is_string($group['display_name'] ?? null)
                && is_array($group['labels'] ?? null))
            ->all();
        $distribution = collect($validGroups)->map(function (array $group, string $key) use ($accepted, $entries, $minimum, $emptyOutputState): array {
            $matching = $accepted->where('sentiment_group', $key);
            $count = $matching->count();
            $participants = $matching->pluck('user_id')->filter()->unique()->count();
            $state = $count > 0
                ? ($participants >= $minimum ? 'count' : 'withheld')
                : ($accepted->isEmpty() && $entries->isNotEmpty() ? $emptyOutputState : 'zero');

            return [
                'key' => $key,
                'display_name' => $group['display_name'],
                'count' => in_array($state, ['count', 'zero'], true) ? $count : null,
                'state' => $state,
                'suppressed' => $state === 'withheld',
            ];
        })->values();

        foreach ($distribution as $index => $item) {
            if ($item['state'] !== 'count') {
                continue;
            }
            $suppressedChildren = $nativeDistribution->filter(function (array $nativeItem) use ($item, $validGroups): bool {
                return in_array($nativeItem['label'], $validGroups[$item['key']]['labels'], true)
                    && $nativeItem['state'] === 'withheld';
            })->count();
            if ($suppressedChildren === 1) {
                $distribution->put($index, array_merge($item, [
                    'count' => null,
                    'state' => 'withheld',
                    'suppressed' => true,
                ]));
            }
        }

        $distribution = $this->suppressComplementaryCell($distribution)
            ->map(function (array $item): array {
                if ($item['suppressed']) {
                    $item['count'] = null;
                    $item['state'] = 'withheld';
                }
                return $item;
            })
            ->values();

        $pointsByGroup = array_fill_keys(array_keys($validGroups), []);
        foreach ($buckets as $bucketIndex => $bucket) {
            $bucketRows = $entries->filter(fn (array $row): bool => $row['created_at']
                && $row['created_at']->gte($bucket['start'])
                && $row['created_at']->lte($bucket['end']));
            $acceptedRows = $bucketRows->where('has_native_output', true);

            foreach ($validGroups as $key => $group) {
                $matching = $acceptedRows->where('sentiment_group', $key);
                $count = $matching->count();
                $participants = $matching->pluck('user_id')->filter()->unique()->count();
                $state = $acceptedRows->isEmpty()
                    ? ($bucketRows->isEmpty() ? 'zero' : $this->dashboardNativeEmptyOutputState($bucketRows))
                    : ($count === 0 ? 'zero' : ($participants >= $minimum ? 'count' : 'withheld'));

                $hiddenChildren = collect($group['labels'])
                    ->filter(fn (string $label): bool => isset($nativePointsByLabel[$label][$bucketIndex])
                        && $nativePointsByLabel[$label][$bucketIndex]['raw_count'] > 0
                        && $nativePointsByLabel[$label][$bucketIndex]['state'] === 'withheld')
                    ->count();
                if ($hiddenChildren === 1 && $count > 0) {
                    $state = 'withheld';
                }

                $pointsByGroup[$key][] = [
                    'value' => in_array($state, ['count', 'zero'], true) ? $count : null,
                    'state' => $state,
                    'raw_count' => $count,
                ];
            }
        }

        foreach ($validGroups as $key => $group) {
            $points = collect($pointsByGroup[$key]);
            $hiddenPositivePoints = $points->filter(fn (array $point): bool => $point['raw_count'] > 0
                && in_array($point['state'], ['withheld', 'unavailable'], true));
            if ($hiddenPositivePoints->count() === 1) {
                $complementaryIndex = $points
                    ->filter(fn (array $point): bool => $point['state'] === 'count' && $point['raw_count'] > 0)
                    ->sortBy('raw_count')
                    ->keys()
                    ->first();

                if ($complementaryIndex !== null) {
                    $pointsByGroup[$key][$complementaryIndex]['value'] = null;
                    $pointsByGroup[$key][$complementaryIndex]['state'] = 'withheld';
                } elseif (($distribution->firstWhere('key', $key)['state'] ?? null) === 'count') {
                    $distribution = $distribution->map(function (array $item) use ($key): array {
                        if ($item['key'] === $key && $item['state'] === 'count') {
                            $item['count'] = null;
                            $item['state'] = 'withheld';
                            $item['suppressed'] = true;
                        }
                        return $item;
                    });
                }
            }
        }

        foreach ($distribution->filter(fn (array $item): bool => $item['suppressed'])->pluck('key') as $key) {
            $points = collect($pointsByGroup[$key] ?? []);
            if ($points->contains(fn (array $point): bool => $point['raw_count'] > 0 && $point['state'] === 'withheld')) {
                continue;
            }
            $complementaryIndex = $points
                ->filter(fn (array $point): bool => $point['state'] === 'count' && $point['raw_count'] > 0)
                ->sortBy('raw_count')
                ->keys()
                ->first();
            if ($complementaryIndex !== null) {
                $pointsByGroup[$key][$complementaryIndex]['value'] = null;
                $pointsByGroup[$key][$complementaryIndex]['state'] = 'withheld';
            }
        }

        foreach ($buckets as $bucketIndex => $_bucket) {
            $hiddenGroups = collect($pointsByGroup)
                ->filter(fn (array $points): bool => isset($points[$bucketIndex])
                    && $points[$bucketIndex]['raw_count'] > 0
                    && $points[$bucketIndex]['state'] === 'withheld');
            if ($hiddenGroups->count() !== 1) {
                continue;
            }
            $complementary = collect($pointsByGroup)
                ->filter(fn (array $points): bool => isset($points[$bucketIndex])
                    && $points[$bucketIndex]['state'] === 'count'
                    && $points[$bucketIndex]['raw_count'] > 0)
                ->sortBy(fn (array $points): int => $points[$bucketIndex]['raw_count'])
                ->keys()
                ->first();
            if ($complementary !== null) {
                $pointsByGroup[$complementary][$bucketIndex]['value'] = null;
                $pointsByGroup[$complementary][$bucketIndex]['state'] = 'withheld';
            }
        }

        $trends = collect();
        $states = collect();
        $hasPositiveValue = false;
        $hasWithheld = false;
        $hasUnavailable = false;
        $hasAbstained = false;
        foreach ($validGroups as $key => $_group) {
            $points = collect($pointsByGroup[$key]);
            $groupStates = $points->pluck('state')->values();
            $trends->put($key, $points->pluck('value')->values());
            $states->put($key, $groupStates);
            $hasPositiveValue = $hasPositiveValue || $points->contains(fn (array $point): bool => $point['state'] === 'count' && $point['raw_count'] > 0);
            $hasWithheld = $hasWithheld || $groupStates->contains('withheld');
            $hasUnavailable = $hasUnavailable || $groupStates->contains('unavailable');
            $hasAbstained = $hasAbstained || $groupStates->contains('abstained');
        }

        $compact = $distribution
            ->filter(fn (array $item): bool => $item['state'] === 'count' && $item['count'] > 0)
            ->values();
        $hasWithheldDistribution = $distribution->contains(fn (array $item): bool => $item['state'] === 'withheld');
        $distributionEmptyState = $compact->isNotEmpty()
            ? null
            : ($hasWithheldDistribution
                ? 'withheld'
                : ($distribution->contains(fn (array $item): bool => $item['state'] === 'unavailable')
                    ? 'unavailable'
                    : ($distribution->contains(fn (array $item): bool => $item['state'] === 'abstained') ? 'abstained' : 'zero')));
        $message = $hasWithheld && $hasUnavailable
            ? 'Some sentiment intervals are withheld for privacy; native results are unavailable for others.'
            : ($hasWithheld
                ? 'Some sentiment intervals are withheld to protect privacy.'
                : ($hasUnavailable
                    ? 'Some sentiment intervals are unavailable because native results are missing.'
                    : ($hasAbstained ? 'Some successful classifications had no accepted label (threshold abstention).' : '')));

        return [
            'sentiment_distribution' => $distribution,
            'sentiment_distribution_compact' => $compact,
            'sentiment_distribution_empty_state' => $distributionEmptyState,
            'sentiment_trends' => $trends,
            'sentiment_trend_states' => $states,
            'sentiment_chart_initial_visible' => $hasPositiveValue,
            'sentiment_chart_initial_message' => $message,
        ];
    }

    private function dashboardNativeTopLabel($labels, array $nativeLabels): ?string
    {
        if (is_string($labels)) {
            $labels = json_decode($labels, true) ?: [];
        }

        $labels = array_values(array_unique(array_filter(
            array_intersect(array_filter((array) $labels, 'is_string'), $nativeLabels),
            'is_string'
        )));

        return $labels[0] ?? null;
    }

    /**
     * For mutually-exclusive distributions, suppress one additional positive
     * cell when exactly one positive cell is already hidden. This avoids simple
     * subtraction from a known denominator. Zero-observation rows remain zero.
     */
    private function suppressComplementaryCell(\Illuminate\Support\Collection $rows): \Illuminate\Support\Collection
    {
        $read = static fn ($item, string $key) => is_array($item)
            ? ($item[$key] ?? null)
            : ($item->{$key} ?? null);
        $suppressed = $rows->filter(fn ($item) => (bool) $read($item, 'suppressed'));
        if ($suppressed->count() !== 1) {
            return $rows;
        }

        $candidateKey = $rows
            ->filter(fn ($item) => ! (bool) $read($item, 'suppressed') && (int) $read($item, 'count') > 0)
            ->sortBy(fn ($item) => (int) $read($item, 'count'))
            ->keys()->first();
        if ($candidateKey === null) {
            return $rows;
        }

        return $rows->map(function ($item, $key) use ($candidateKey): array|object {
            if ($key !== $candidateKey) {
                return $item;
            }
            if (is_array($item)) {
                $item['count'] = null;
                $item['percentage'] = null;
                $item['suppressed'] = true;
                return $item;
            }
            $item->count = null;
            if (property_exists($item, 'percentage')) {
                $item->percentage = null;
            }
            $item->suppressed = true;
            return $item;
        });
    }
}
