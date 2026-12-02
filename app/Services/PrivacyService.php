<?php

namespace App\Services;

use App\Models\PrivacySetting;
use App\Models\PrivacyConsentEvent;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PrivacyService
{
    /**
     * Get privacy settings for a user
     */
    public function getSettings($userId)
    {
        return PrivacySetting::getOrCreateForUser($userId);
    }

    /**
     * Update privacy settings
     */
    public function updateSettings($userId, $data)
    {
        return DB::transaction(function () use ($userId, $data) {
            PrivacySetting::getOrCreateForUser($userId);
            $settings = PrivacySetting::where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $currentPolicy = (string) config('privacy.consent_policy_version');
            $consentChoices = collect(PrivacySetting::OPTIONAL_CONSENTS)
                ->keys()
                ->filter(fn (string $permission) => array_key_exists($permission, $data))
                ->mapWithKeys(fn (string $permission) => [
                    $permission => filter_var($data[$permission], FILTER_VALIDATE_BOOLEAN),
                ])
                ->all();
            $hasConsentSubmission = $consentChoices !== [];
            $policyChanged = (string) $settings->consent_policy_version !== $currentPolicy;
            $renewAnalyticsConsent = filter_var(
                $data['renew_analytics_consent'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );
            $renewalPermissions = ['share_analytics', 'share_emotion_data'];

            if ($hasConsentSubmission && (string) ($data['consent_policy_version'] ?? '') !== $currentPolicy) {
                throw new InvalidArgumentException('The privacy notice changed. Please review it and submit your choices again.');
            }
            if ($renewAnalyticsConsent
                && (!array_key_exists('share_analytics', $data) || !array_key_exists('share_emotion_data', $data))) {
                throw new InvalidArgumentException('Review both analytics choices before confirming them.');
            }
            if ($hasConsentSubmission && $policyChanged) {
                foreach (array_keys(PrivacySetting::OPTIONAL_CONSENTS) as $permission) {
                    $consentChoices[$permission] = $consentChoices[$permission] ?? false;
                }
            }

            $updates = collect($data)->only([
                'allow_reminders',
                'data_retention_days',
                'ai_preference_mode',
                'share_emotion_data',
                'auto_journal_entry',
                'wellness_reminders_enabled',
                'reminder_frequency_hours',
            ])->all();

            $analyticsEnabled = $consentChoices['share_analytics'] ?? (bool) $settings->share_analytics;
            $emotionAnalyticsEnabled = $consentChoices['share_emotion_data'] ?? (bool) $settings->share_emotion_data;
            if ($emotionAnalyticsEnabled && ! $analyticsEnabled) {
                throw new InvalidArgumentException('Share Emotion Analytics also requires Share Analytics.');
            }

            $recordedAt = now();
            $consentEvents = [];
            foreach (PrivacySetting::OPTIONAL_CONSENTS as $permission => $timestamp) {
                if (! array_key_exists($permission, $consentChoices)) {
                    continue;
                }

                $enabled = $consentChoices[$permission];
                $latestEvent = PrivacyConsentEvent::query()
                    ->where('user_id', $userId)
                    ->where('permission', $permission)
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id')
                    ->first();
                $recordEvent = (bool) $settings->getAttribute($permission) !== $enabled
                    || $latestEvent === null
                    || $policyChanged
                    || ($latestEvent !== null && (
                        (bool) $latestEvent->granted !== $enabled
                        || (string) $latestEvent->policy_version !== $currentPolicy
                    ))
                    || ($renewAnalyticsConsent && in_array($permission, $renewalPermissions, true));

                $updates[$permission] = $enabled;
                $updates[$timestamp] = $enabled
                    ? (($recordEvent || ! $settings->getAttribute($timestamp)) ? $recordedAt : $settings->getAttribute($timestamp))
                    : null;

                if ($recordEvent) {
                    $consentEvents[] = [
                        'user_id' => $userId,
                        'permission' => $permission,
                        'granted' => $enabled,
                        'policy_version' => $currentPolicy,
                        'source' => $renewAnalyticsConsent && in_array($permission, $renewalPermissions, true)
                            ? 'explicit_analytics_consent_review'
                            : (array_key_exists($permission, $data)
                                ? 'self_service_privacy_page'
                                : 'policy_reconfirmation_required'),
                        'recorded_at' => $recordedAt,
                    ];
                }
            }

            if ($hasConsentSubmission) {
                $updates['consent_policy_version'] = $currentPolicy;
                $updates['consent_source'] = 'self_service_privacy_page';
            }

            // Crisis safeguards are independent of optional sharing preferences.
            $updates['allow_crisis_alerts'] = true;
            $settings->update($updates);
            foreach ($consentEvents as $event) {
                PrivacyConsentEvent::create($event);
            }
            if (array_key_exists('allow_ai_recommendations', $updates) && !$updates['allow_ai_recommendations']) {
                MagiResourceRecommendationService::forgetForUser((int) $userId);
            }

            return $settings->refresh();
        });
    }

    /**
     * Check if data can be shared with counselor
     */
    public function canShareWithCounselor($userId)
    {
        $settings = $this->getSettings($userId);
        return $settings->hasCurrentConsent('share_with_counselor');
    }

    /**
     * Check if analytics can be shared
     */
    public function canShareAnalytics($userId)
    {
        $settings = $this->getSettings($userId);
        return $settings->hasCurrentConsent('share_analytics');
    }

    /**
     * Check if community participation is allowed
     */
    public function canUseCommunity($userId)
    {
        $settings = $this->getSettings($userId);
        return $settings->hasCurrentConsent('allow_anonymous_community');
    }

    /**
     * Check if AI recommendations are allowed
     */
    public function canUseAI($userId)
    {
        $settings = $this->getSettings($userId);
        return $settings->hasCurrentConsent('allow_ai_recommendations');
    }

    /**
     * Check if crisis alerts are allowed
     */
    public function canReceiveCrisisAlerts($userId)
    {
        $settings = $this->getSettings($userId);
        return $settings->allow_crisis_alerts;
    }

    /**
     * Check if reminders are allowed
     */
    public function canReceiveReminders($userId)
    {
        $settings = $this->getSettings($userId);
        return $settings->allow_reminders;
    }

    /**
     * Get data retention period
     */
    public function getDataRetentionDays($userId)
    {
        $settings = $this->getSettings($userId);
        return $settings->data_retention_days;
    }

    /**
     * Reset privacy settings to defaults
     */
    public function resetToDefaults($userId)
    {
        MagiResourceRecommendationService::forgetForUser((int) $userId);
        return DB::transaction(function () use ($userId) {
            $settings = PrivacySetting::getOrCreateForUser($userId);
            $recordedAt = now();
            foreach (PrivacySetting::OPTIONAL_CONSENTS as $permission => $timestamp) {
                $latestEvent = PrivacyConsentEvent::query()
                    ->where('user_id', $userId)
                    ->where('permission', $permission)
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id')
                    ->first();
                if ((bool) $settings->getAttribute($permission) || ($latestEvent?->granted ?? false)) {
                    PrivacyConsentEvent::create([
                        'user_id' => $userId,
                        'permission' => $permission,
                        'granted' => false,
                        'policy_version' => (string) config('privacy.consent_policy_version'),
                        'source' => 'privacy_settings_reset',
                        'recorded_at' => $recordedAt,
                    ]);
                }
            }

            $settings->update([
                'share_with_counselor' => false,
                'share_analytics' => false,
                'allow_anonymous_community' => false,
                'allow_ai_recommendations' => false,
                'share_emotion_data' => false,
                'auto_journal_entry' => false,
                'allow_crisis_alerts' => true,
                'allow_reminders' => true,
                'data_retention_days' => 365,
                'counselor_sharing_consented_at' => null,
                'analytics_consented_at' => null,
                'community_consented_at' => null,
                'ai_recommendations_consented_at' => null,
                'share_emotion_data_consented_at' => null,
                'auto_journal_entry_consented_at' => null,
                'consent_policy_version' => null,
                'consent_source' => null,
            ]);

            return $settings->refresh();
        });
    }
}
