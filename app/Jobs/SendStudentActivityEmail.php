<?php

namespace App\Jobs;

use App\Mail\StudentActivityMail;
use App\Models\Notification;
use App\Models\User;
use App\Services\AccountVerificationEmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendStudentActivityEmail implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 25;
    public int $tries = 0;
    public array $backoff = [60, 300, 900];

    // Keep only the routing information needed by the generic email. A user
    // deleting their in-app notification must not cancel an already queued email.
    // Defaults preserve compatibility with jobs queued before this change.
    public ?int $recipientUserId = null;
    public ?string $activityType = null;
    public ?string $notificationLink = null;
    public bool $appointmentRelatedMessage = false;
    public int $uniqueFor = 86400;

    public function __construct(
        public readonly int $notificationId,
        public readonly string $expiresAt,
        bool $appointmentRelatedMessage = false,
    )
    {
        $notice = Notification::query()->find($notificationId, ['id', 'user_id', 'type', 'link']);
        $this->recipientUserId = $notice ? (int) $notice->user_id : null;
        $this->activityType = $notice?->type;
        $this->notificationLink = $notice?->link;
        $this->appointmentRelatedMessage = $appointmentRelatedMessage;
        $this->onConnection('database')->onQueue('student-alerts')->afterCommit();
    }

    public function uniqueId(): string
    {
        return 'magirem-activity-email-'.$this->notificationId;
    }

    public function retryUntil(): \DateTimeInterface
    {
        return \Carbon\Carbon::parse($this->expiresAt);
    }

    public function handle(AccountVerificationEmailService $emailService): void
    {
        // Older queued jobs do not contain the routing snapshot.
        $notice = $this->recipientUserId === null || $this->activityType === null
            ? Notification::query()->find($this->notificationId, ['user_id', 'type', 'link']) : null;
        $userId = $this->recipientUserId ?? $notice?->user_id;
        $type = $this->activityType ?? $notice?->type;
        $user = $userId ? User::query()->find($userId) : null;
        if (!$this->isEligibleRecipient($user, $type)
            || !$user->notification_email_enabled || !$user->notification_email_verified_at
            || !filter_var((string) $user->notification_email, FILTER_VALIDATE_EMAIL)
            || preg_match('/^[^@\s]+@(?:gmail\.com|googlemail\.com)$/i', (string) $user->notification_email) !== 1
        ) {
            return;
        }

        if (!$emailService->transportConfigured()) {
            $this->release(300);
            return;
        }

        $actionUrl = $this->secureActionUrl($this->notificationLink ?? $notice?->link);
        if ($actionUrl === null) {
            Log::warning('Activity email not sent because its application link is not HTTPS and same-origin.', ['notification_id' => $this->notificationId]);
            return;
        }

        try {
            Mail::to($user->notification_email)->send(new StudentActivityMail($type, $actionUrl));
        } catch (Throwable $exception) {
            // Do not include addresses or SMTP responses in logs and failed jobs.
            Log::warning('Student activity email delivery failed.', ['notification_id' => $this->notificationId]);
            throw new \RuntimeException('Student activity email transport failed.');
        }
    }

    private function isEligibleRecipient(?User $user, ?string $type): bool
    {
        if (!$user || !$user->is_active || !$user->isApproved()) {
            return false;
        }

        if ($user->isStudent()) {
            return in_array($type, ['call', 'appointment'], true)
                || ($type === 'message' && $this->appointmentRelatedMessage);
        }

        if ($user->isCounselor()) {
            return in_array($type, ['appointment', 'message'], true)
                && ($type !== 'message' || $this->appointmentRelatedMessage);
        }

        if ($user->isAdmin()) {
            if ($type === 'account_verification') {
                return $user->canReviewAccountVerification();
            }

            return in_array($type, ['appointment', 'message'], true)
                && ($type !== 'message' || $this->appointmentRelatedMessage)
                && ($user->isCounselor() || $user->isAdmin());
        }

        return false;
    }

    /** Rebuild a queued notification path against configured HTTPS APP_URL; never mail an external host. */
    private function secureActionUrl(?string $link): ?string
    {
        $configured = parse_url((string) config('app.url'));
        if (($configured['scheme'] ?? null) !== 'https' || empty($configured['host'])) {
            return null;
        }

        if (blank($link)) {
            return $this->secureActionUrl(route('login', [], false));
        }

        $parts = parse_url($link);
        if ($parts === false) {
            return null;
        }

        if (isset($parts['host']) && strtolower($parts['host']) !== strtolower($configured['host'])) {
            return null;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $path = $parts['path'] ?? '';
        if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        $relative = $path
            . (isset($parts['query']) ? '?'.$parts['query'] : '')
            . (isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
        $url = rtrim((string) config('app.url'), '/').$relative;
        $resolved = parse_url($url);

        return ($resolved['scheme'] ?? null) === 'https'
            && strtolower((string) ($resolved['host'] ?? '')) === strtolower($configured['host'])
            ? $url
            : null;
    }
}
