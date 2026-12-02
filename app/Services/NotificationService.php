<?php

namespace App\Services;

use App\Jobs\SendStudentActivityEmail;
use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationService
{
    /** Notify only explicitly authorized reviewers without exposing applicant details. */
    public static function accountApplicationSubmitted(User $applicant): void
    {
        $reviewerIds = app(AccountReviewerAuthorization::class)->reviewerIds();
        $link = route('admin.account-verification.show', $applicant, false);
        $notified = false;
        foreach (User::query()->whereIn('id', $reviewerIds)->get() as $reviewer) {
            if (!$reviewer->canReviewAccountVerification()) {
                continue;
            }
            $notified = true;
            $notice = Notification::firstOrCreate([
                'user_id' => $reviewer->id,
                'type' => 'account_verification',
                'title' => 'New student application',
                'link' => $link,
            ], [
                'message' => 'A student application is awaiting Guidance Office review.',
                'is_read' => false,
                'priority' => 'normal',
            ]);
            if ($notice->wasRecentlyCreated) {
                self::queueStudentActivityEmail($notice);
            }
        }
        if (!$notified) {
            Log::warning('Account application reviewer notification unavailable: no eligible authorized reviewer.');
        }
    }

    /** Notify eligible counselors about a pending request without sharing its contents. */
    public static function appointmentRequested($appointment): void
    {
        if ($appointment->student_id) {
            $studentNotice = Notification::firstOrCreate([
                'user_id' => $appointment->student_id,
                'type' => 'appointment',
                'title' => 'Appointment request sent',
                'link' => route('student.counseling-requests', ['appointment_id' => $appointment->id], false) . '#appointment-' . $appointment->id,
            ], [
                'message' => 'Your appointment request was sent. You can check its status in MAGIREM AI.',
                'priority' => 'normal',
                'icon' => 'calendar',
            ]);
            if ($studentNotice->wasRecentlyCreated) self::queueStudentActivityEmail($studentNotice);
        }

        $counselors = User::query()->whereIn('role', ['counselor', 'admin'])->where('is_active', true);
        if ($appointment->counselor_id) {
            $counselors->whereKey($appointment->counselor_id);
        }

        $link = route('counselor.appointments', [
            'request' => $appointment->id,
            'appointment_event' => 'request',
        ], false)
            . '#appointment-' . $appointment->id;
        foreach ($counselors->get() as $counselor) {
            if (!$counselor->isApproved()) {
                continue;
            }
            $counselorNotice = Notification::firstOrCreate([
                'user_id' => $counselor->id,
                'type' => 'appointment',
                'title' => 'New appointment request',
                'link' => $link,
            ], [
                'message' => 'A counseling appointment request is awaiting review.',
                'is_read' => false,
                'priority' => 'normal',
            ]);
            if ($counselorNotice->wasRecentlyCreated) {
                self::queueStudentActivityEmail($counselorNotice);
            }
        }
    }

    /**
     * Create a notification for a specific user
     */
    public static function notify(
        $userId,
        string $type,
        string $title,
        string $message,
        string $priority = 'normal',
        string $link = null,
        string $icon = null
    ): Notification {
        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'priority' => $priority,
            'link' => $link,
            'icon' => $icon,
        ]);
    }

    /**
     * Create one student-scoped notification for a persisted appointment
     * transition. The link identifies the appointment without exposing any
     * concern text, crisis details, diagnosis, or transcript.
     */
    public static function notifyStudentAppointmentTransition($appointment, string $event): ?Notification
    {
        $appointment->loadMissing(['counselor']);
        if (!$appointment->student_id) {
            return null;
        }

        $timezone = config('appointments.timezone', config('app.timezone', 'Asia/Manila'));
        $date = $appointment->appointment_date
            ? $appointment->appointment_date->copy()->setTimezone($timezone)->format('F j, Y \a\t g:i A')
            : 'the approved session time';
        $counselorName = optional($appointment->counselor)->name ?: 'your counselor';
        $link = self::appointmentLink($appointment, false, $event);

        [$title, $message, $priority] = match ($event) {
            'confirmed' => [
                'Appointment confirmed',
                "Your counseling appointment with {$counselorName} has been confirmed for {$date}.",
                'high',
            ],
            'rescheduled' => [
                'Appointment time updated',
                "Your counseling appointment with {$counselorName} has been rescheduled to {$date}.",
                'high',
            ],
            'cancelled' => [
                'Appointment cancelled',
                "Your counseling appointment with {$counselorName} has been cancelled.",
                'high',
            ],
            'completed' => [
                'Appointment completed',
                "Your counseling appointment with {$counselorName} has been marked completed after verification.",
                'normal',
            ],
            'failed' => [
                'Appointment not held',
                "Your counseling appointment with {$counselorName} was recorded as not held. You can request another appointment if needed.",
                'normal',
            ],
            default => throw new \InvalidArgumentException('Unsupported appointment notification event.'),
        };

        $notice = self::appointmentNotice(
            (int) $appointment->student_id,
            $title,
            $message,
            $link,
            $priority
        );
        if ($notice->wasRecentlyCreated) self::queueStudentActivityEmail($notice);

        return $notice;
    }

    public static function appointmentRescheduled(Appointment $appointment): void
    {
        self::notifyStudentAppointmentTransition($appointment, 'rescheduled');
        if (!$appointment->counselor_id) {
            return;
        }

        $timezone = config('appointments.timezone', 'Asia/Manila');
        $date = $appointment->appointment_date?->copy()->setTimezone($timezone)->format('F j, Y \\a\\t g:i A');
        self::appointmentNotice(
            (int) $appointment->counselor_id,
            'Appointment rescheduled',
            'An assigned counseling appointment has been moved to ' . ($date ?: 'a new schedule') . '.',
            self::appointmentLink($appointment, true, 'rescheduled'),
            'high'
        );
    }

    public static function appointmentStudentReady(Appointment $appointment): void
    {
        if (!$appointment->counselor_id || !$appointment->student_ready_at || !$appointment->appointment_date) {
            return;
        }

        $scheduleKey = $appointment->appointment_date->copy()->utc()->format('YmdHi');
        self::appointmentNotice(
            (int) $appointment->counselor_id,
            'Student ready for consultation',
            'A student has marked readiness for an assigned counseling appointment. Open the appointment to review its current status.',
            self::appointmentLink($appointment, true, 'student_ready', ['scheduled_for' => $scheduleKey]),
            'normal'
        );
    }

    public static function appointmentReminder(Appointment $appointment, int $minutesBefore): int
    {
        if (!in_array($minutesBefore, [30, 5, 0], true) || !$appointment->appointment_date) {
            return 0;
        }

        return DB::transaction(function () use ($appointment, $minutesBefore): int {
            $locked = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->first();
            if (!$locked || $locked->status !== 'confirmed' || $locked->session_outcome !== null
                || !$locked->student_id || !$locked->counselor_id || !$locked->appointment_date
                || !$locked->appointment_date->equalTo($appointment->appointment_date)) {
                return 0;
            }

            $scheduledAt = $locked->appointment_date->copy();
            $dueAt = $scheduledAt->copy()->subMinutes($minutesBefore);
            $now = now();
            if ($now->lt($dueAt) || $now->gte($dueAt->copy()->addMinutes(3))) {
                return 0;
            }

            $remaining = match ($minutesBefore) {
                30 => 'in 30 minutes',
                5 => 'in 5 minutes',
                default => 'now',
            };
            $title = $minutesBefore === 0 ? 'Counseling appointment starting now' : "Counseling appointment {$remaining}";
            $scheduleKey = $scheduledAt->copy()->utc()->format('YmdHi');
            $created = 0;

            foreach ([
                [(int) $locked->student_id, false, $minutesBefore === 0
                    ? 'Your counseling appointment is scheduled to begin now.'
                    : "Your counseling appointment is scheduled to begin {$remaining}."],
                [(int) $locked->counselor_id, true, $minutesBefore === 0
                    ? 'An assigned counseling appointment is scheduled to begin now.'
                    : "An assigned counseling appointment is scheduled to begin {$remaining}."],
            ] as [$userId, $forCounselor, $message]) {
                $notice = self::appointmentNotice(
                    $userId,
                    $title,
                    $message,
                    self::appointmentLink($locked, $forCounselor, 'reminder', [
                        'reminder' => $minutesBefore,
                        'scheduled_for' => $scheduleKey,
                    ]),
                    'high'
                );
                if ($notice->wasRecentlyCreated) {
                    $created++;
                }
            }

            return $created;
        });
    }

    private static function appointmentNotice(
        int $userId,
        string $title,
        string $message,
        string $link,
        string $priority = 'normal'
    ): Notification {
        $notice = Notification::firstOrCreate([
            'user_id' => $userId,
            'type' => 'appointment',
            'title' => $title,
            'link' => $link,
        ], [
            'message' => $message,
            'is_read' => false,
            'priority' => $priority,
            'icon' => 'calendar',
        ]);
        if ($notice->wasRecentlyCreated) {
            self::queueStudentActivityEmail($notice);
        }

        return $notice;
    }

    private static function appointmentLink(Appointment $appointment, bool $forCounselor, string $event, array $query = []): string
    {
        $revision = AppointmentStatusHistory::query()
            ->where('appointment_id', $appointment->id)
            ->latest('id')
            ->value('id') ?? $appointment->updated_at?->format('YmdHis') ?? 'initial';

        $route = $forCounselor ? 'counselor.appointments' : 'student.counseling-requests';
        $parameters = array_merge([
            'appointment_id' => $appointment->id,
            'appointment_event' => $event,
            'revision' => $revision,
        ], $query);

        return route($route, $parameters, false) . '#appointment-' . $appointment->id;
    }

    public static function studentCallStarted(int $studentId, int $callId, ?Appointment $appointment = null): void
    {
        $parameters = ['call' => $callId];
        if ($appointment) {
            $parameters['appointment_id'] = $appointment->id;
        }
        $notice = Notification::firstOrCreate([
            'user_id' => $studentId,
            'type' => 'call',
            'title' => 'Call from your counselor',
            'link' => route('student.counselor-chat', $parameters, false),
        ], [
            'message' => 'Your assigned counselor is trying to reach you for a scheduled consultation. Open the conversation to respond.',
            'priority' => 'high',
            'icon' => 'phone',
        ]);
        if ($notice->wasRecentlyCreated) {
            self::queueStudentActivityEmail($notice);
        }
    }

    private static function queueStudentActivityEmail(Notification $notice, bool $appointmentRelatedMessage = false): void
    {
        try {
            if ($notice->type === 'message') {
                $cooldownKey = 'magirem:activity-mail:message:recipient:'.(int) $notice->user_id;
                if (!$appointmentRelatedMessage || !Cache::add($cooldownKey, true, now()->addMinutes(15))) {
                    return;
                }
            }

            $recipient = User::query()->select([
                'id', 'role', 'is_active', 'approval_status', 'notification_email_enabled',
                'notification_email_verified_at', 'notification_email',
            ])->find($notice->user_id);
            if (!$recipient) {
                return;
            }

            if ($recipient->isStudent()) {
                if (!in_array($notice->type, ['call', 'appointment'], true)
                    && !($notice->type === 'message' && $appointmentRelatedMessage
                        && $recipient->is_active && $recipient->isApproved()
                        && $recipient->notification_email_enabled && $recipient->notification_email_verified_at
                        && preg_match('/^[^@\s]+@(?:gmail\.com|googlemail\.com)$/i', (string) $recipient->notification_email) === 1)
                ) {
                    return;
                }
            } else {
                if (!$recipient->is_active || !$recipient->isApproved()
                    || !$recipient->notification_email_enabled || !$recipient->notification_email_verified_at
                    || preg_match('/^[^@\s]+@(?:gmail\.com|googlemail\.com)$/i', (string) $recipient->notification_email) !== 1
                ) {
                    return;
                }
                if ($notice->type === 'account_verification') {
                    if (!$recipient->canReviewAccountVerification()) {
                        return;
                    }
                } elseif (in_array($notice->type, ['appointment', 'message'], true)
                    && ($notice->type !== 'message' || $appointmentRelatedMessage)
                    && ($recipient->isCounselor() || $recipient->isAdmin())
                ) {
                    // Deliver only generic notices addressed to authorized guidance staff.
                } else {
                    return;
                }
            }

            SendStudentActivityEmail::dispatch(
                (int) $notice->id,
                now()->addDay()->toIso8601String(),
                $appointmentRelatedMessage,
            );
        } catch (Throwable) {
            // An email queue problem must never roll back an appointment or call.
            Log::warning('Unable to queue student activity email.', ['notification_id' => $notice->id]);
        }
    }
    /**
     * Notify multiple users
     */
    public static function notifyMultiple(
        array $userIds,
        string $type,
        string $title,
        string $message,
        string $priority = 'normal',
        string $link = null,
        string $icon = null
    ): Collection {
        $notifications = collect();
        
        foreach ($userIds as $userId) {
            $notification = self::notify($userId, $type, $title, $message, $priority, $link, $icon);
            $notifications->push($notification);
        }
        
        return $notifications;
    }

    /**
     * Notify all counselors
     */
    public static function notifyAllCounselors(
        string $type,
        string $title,
        string $message,
        string $priority = 'normal',
        string $link = null,
        string $icon = null
    ): Collection {
        $counselorIds = User::where('role', 'counselor')
            ->pluck('id')
            ->toArray();
        
        return self::notifyMultiple($counselorIds, $type, $title, $message, $priority, $link, $icon);
    }

    /**
     * Notify all admins
     */
    public static function notifyAllAdmins(
        string $type,
        string $title,
        string $message,
        string $priority = 'normal',
        string $link = null,
        string $icon = null
    ): Collection {
        $adminIds = User::where('role', 'admin')
            ->pluck('id')
            ->toArray();
        
        return self::notifyMultiple($adminIds, $type, $title, $message, $priority, $link, $icon);
    }

    /**
     * Notify all students
     */
    public static function notifyAllStudents(
        string $type,
        string $title,
        string $message,
        string $priority = 'normal',
        string $link = null,
        string $icon = null
    ): Collection {
        $studentIds = User::where('role', 'student')
            ->pluck('id')
            ->toArray();
        
        return self::notifyMultiple($studentIds, $type, $title, $message, $priority, $link, $icon);
    }

    /**
     * Appointment notification - notify student and counselor
     */
    public static function appointmentScheduled($appointment): void
    {
        // Notify student
        self::notify(
            $appointment->student_id,
            'appointment',
            'Appointment Scheduled',
            "Your appointment with {$appointment->counselor->name} has been scheduled for " . 
            $appointment->appointment_date->format('F d, Y at g:i A'),
            'high',
            route('student.appointments'),
            '📅'
        );

        // Notify counselor
        self::notify(
            $appointment->counselor_id,
            'appointment',
            'New Appointment',
            "You have a new appointment with {$appointment->student->name} on " . 
            $appointment->appointment_date->format('F d, Y at g:i A'),
            'high',
            route('counselor.appointments'),
            '📅'
        );

        // Notify admins
        self::notifyAllAdmins(
            'appointment',
            'Appointment Scheduled',
            "{$appointment->student->name} has scheduled an appointment with {$appointment->counselor->name}",
            'normal',
            route('admin.dashboard'),
            '📅'
        );
    }

    /**
     * Appointment confirmed notification
     */
    public static function appointmentConfirmed($appointment): void
    {
        self::notifyStudentAppointmentTransition($appointment, 'confirmed');

        // Notify counselor
        self::notify(
            $appointment->counselor_id,
            'appointment',
            'Appointment Confirmed',
            'An assigned counseling appointment is now confirmed.',
            'normal',
            self::appointmentLink($appointment, true, 'confirmed'),
            '✅'
        );
    }

    /**
     * Appointment completed notification
     */
    public static function appointmentCompleted($appointment): void
    {
        self::notifyStudentAppointmentTransition($appointment, 'completed');

        // Notify counselor
        self::notify(
            $appointment->counselor_id,
            'appointment',
            'Appointment Completed',
            'The verified outcome for an assigned counseling appointment was recorded.',
            'normal',
            self::appointmentLink($appointment, true, 'completed'),
            '✅'
        );
    }

    /**
     * Appointment cancelled notification
     */
    public static function appointmentCancelled($appointment, $reason = null): void
    {
        self::notifyStudentAppointmentTransition($appointment, 'cancelled');

        // Notify the counselor without disclosing the student's cancellation reason.
        self::notify(
            $appointment->counselor_id,
            'appointment',
            'Appointment Cancelled',
            'An assigned counseling appointment was cancelled.',
            'high',
            self::appointmentLink($appointment, true, 'cancelled'),
            'calendar'
        );
    }

    /**
     * Verified failed/not-held appointment notification.
     */
    public static function appointmentFailed($appointment): void
    {
        self::notifyStudentAppointmentTransition($appointment, 'failed');

        if ($appointment->counselor_id) {
            self::notify(
                $appointment->counselor_id,
                'appointment',
                'Appointment outcome recorded',
                'An assigned counseling appointment was recorded as not held after counselor verification.',
                'normal',
                self::appointmentLink($appointment, true, 'failed'),
                'calendar'
            );
        }
    }
    /**
     * New message notification
     */
    public static function newMessage($senderId, $recipientId, $senderName, $messagePreview): void
    {
        $sender = User::find($senderId);
        $recipient = User::find($recipientId);

        if (!$sender || !$recipient) return;

        $link = in_array($sender->role, ['counselor', 'admin'], true)
            ? route('student.counselor-chat', [], false)
            : route('counselor.chat', ['studentId' => $senderId], false);

        $notice = self::notify(
            $recipientId,
            'message',
            "New message from {$senderName}",
            substr($messagePreview, 0, 100) . (strlen($messagePreview) > 100 ? '...' : ''),
            'normal',
            $link,
            '💬'
        );
        $studentId = $sender->isStudent() ? (int) $sender->id : (int) $recipient->id;
        $counselorId = $sender->isStudent() ? (int) $recipient->id : (int) $sender->id;
        $isGuidanceParticipant = ($sender->isStudent() && ($recipient->isCounselor() || $recipient->isAdmin()))
            || ($recipient->isStudent() && ($sender->isCounselor() || $sender->isAdmin()));
        $hasConfirmedAppointment = $isGuidanceParticipant && Appointment::query()
            ->where('student_id', $studentId)
            ->where('counselor_id', $counselorId)
            ->where('status', 'confirmed')
            ->exists();

        if ($hasConfirmedAppointment) {
            self::queueStudentActivityEmail($notice, true);
        }
    }

    /**
     * Crisis alert notification - notify counselors and admins
     */
    public static function crisisDetected($student, $riskLevel): void
    {
        $riskText = ucfirst($riskLevel);

        // Notify student (informational)
        self::notify(
            $student->id,
            'crisis',
            'Crisis Support Available',
            'We detected signs of distress. Please reach out to our emergency resources or contact a counselor immediately.',
            'urgent',
            route('student.emergency-resources'),
            '🆘'
        );

        // Notify all counselors
        self::notifyAllCounselors(
            'crisis',
            "Crisis Alert - {$riskText} Risk",
            "{$student->name} may need immediate support. Please review their mental health status.",
            'urgent',
            route('counselor.mental-health-monitoring'),
            '🆘'
        );

        // Notify all admins
        self::notifyAllAdmins(
            'crisis',
            "Crisis Alert - {$riskText} Risk",
            "Student {$student->name} has been flagged for {$riskLevel} risk level.",
            'urgent',
            route('admin.dashboard'),
            '🆘'
        );
    }

    /**
     * Mental health alert notification
     */
    public static function mentalHealthAlert($student, string $alertType, string $details): void
    {
        // Notify student
        self::notify(
            $student->id,
            'health-alert',
            'Mental Health Alert',
            $details,
            'high',
            route('student.mental-status'),
            '⚠️'
        );

        // Notify assigned counselors
        $counselors = $student->assignedCounselors ?? [];
        foreach ($counselors as $counselor) {
            self::notify(
                $counselor->id,
                'health-alert',
                "Student Alert: {$alertType}",
                "{$student->name}: {$details}",
                'high',
                route('counselor.mental-health-monitoring'),
                '⚠️'
            );
        }

        // Notify admins
        self::notifyAllAdmins(
            'health-alert',
            "Student Mental Health Alert",
            "{$student->name}: {$details}",
            'high',
            route('admin.dashboard'),
            '⚠️'
        );
    }

    /**
     * Mood check-in reminder
     */
    public static function moodCheckInReminder($student): void
    {
        self::notify(
            $student->id,
            'reminder',
            'Daily Mood Check-in',
            "Don't forget to complete your daily mood check-in!",
            'normal',
            route('student.wellbeing'),
            '😊'
        );
    }

    /**
     * Achievement/milestone notification
     */
    public static function achievementUnlocked($student, string $achievementName, string $description): void
    {
        self::notify(
            $student->id,
            'achievement',
            "🎉 {$achievementName}",
            $description,
            'low',
            route('student.insights'),
            '🏆'
        );
    }

    /**
     * System announcement
     */
    public static function systemAnnouncement(string $title, string $message, array $roles = ['student', 'counselor', 'admin']): Collection
    {
        $notifications = collect();

        foreach ($roles as $role) {
            if ($role === 'student') {
                $notifications = $notifications->merge(self::notifyAllStudents('system', $title, $message, 'normal', null, '📢'));
            } elseif ($role === 'counselor') {
                $notifications = $notifications->merge(self::notifyAllCounselors('system', $title, $message, 'normal', null, '📢'));
            } elseif ($role === 'admin') {
                $notifications = $notifications->merge(self::notifyAllAdmins('system', $title, $message, 'normal', null, '📢'));
            }
        }

        return $notifications;
    }

    /**
     * User registration confirmation
     */
    public static function registrationConfirmation($user): void
    {
        self::notify(
            $user->id,
            'system',
            'Welcome to MAGIREM AI!',
            'Your account has been successfully created. Welcome to our mental wellness community!',
            'low',
            route($user->role . '.dashboard'),
            '👋'
        );

        // Notify admins about new registration
        self::notifyAllAdmins(
            'system',
            'New User Registration',
            "A new {$user->role} account has been created: {$user->name}",
            'normal',
            route('admin.users'),
            '👤'
        );
    }

    /**
     * Get unread count for a user
     */
    public static function getUnreadCount($userId): int
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Get recent notifications for a user
     */
    public static function getRecentNotifications($userId, $limit = 20): Collection
    {
        return Notification::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->take($limit)
            ->get();
    }

    /**
     * Get unread notifications for a user
     */
    public static function getUnreadNotifications($userId): Collection
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Mark notification as read
     */
    public static function markAsRead($notificationId, $userId): bool
    {
        $notification = Notification::where('id', $notificationId)
            ->where('user_id', $userId)
            ->first();

        if (!$notification) return false;

        $notification->update(['is_read' => true]);
        return true;
    }

    /**
     * Mark all as read for a user
     */
    public static function markAllAsRead($userId): bool
    {
        Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return true;
    }

    /**
     * Delete notification
     */
    public static function deleteNotification($notificationId, $userId): bool
    {
        $notification = Notification::where('id', $notificationId)
            ->where('user_id', $userId)
            ->first();

        if (!$notification) return false;

        $notification->delete();
        return true;
    }

    /**
     * Clear old notifications (older than 30 days)
     */
    public static function clearOldNotifications($daysOld = 30): int
    {
        $deleted = Notification::where('created_at', '<', now()->subDays($daysOld))
            ->delete();

        return $deleted;
    }
}
