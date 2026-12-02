<?php

return [
    /* Increment only after the student-facing consent notice has been reviewed. */
    'consent_policy_version' => env('PRIVACY_CONSENT_POLICY_VERSION', '2026-10-18'),

    // Category aggregates with fewer consenting students are withheld by default.
    'analytics_min_group_size' => max(1, (int) env('PRIVACY_ANALYTICS_MIN_GROUP_SIZE', 5)),

    'emotional_analytics_demo' => [
        'enabled' => env('EMOTION_ANALYTICS_DEMO_ENABLED', false),
    ],

    /*
     * The institutional path and developer-authorized synthetic test path are
     * separate. Synthetic mode is limited to an explicit user-ID allowlist and
     * must never be treated as institutional approval.
     */
    'legacy_emotion_analytics' => [
        'enabled' => env('LEGACY_EMOTION_ANALYTICS_ENABLED', false),
        'approval_reference' => env('LEGACY_EMOTION_ANALYTICS_APPROVAL_REFERENCE'),
        'approved_policy_version' => env('LEGACY_EMOTION_ANALYTICS_POLICY_VERSION'),
        'scope_ends_at' => env('LEGACY_EMOTION_ANALYTICS_SCOPE_ENDS_AT'),
        'synthetic_test' => [
            'enabled' => env('LEGACY_EMOTION_ANALYTICS_SYNTHETIC_TEST_MODE', false),
            'developer_authorization_reference' => env('LEGACY_EMOTION_ANALYTICS_DEVELOPER_TEST_REFERENCE'),
            'user_ids' => array_values(array_filter(array_map(
                'intval',
                explode(',', (string) env('LEGACY_EMOTION_ANALYTICS_SYNTHETIC_USER_IDS', ''))
            ), static fn (int $id): bool => $id > 0)),
            'policy_version' => env('LEGACY_EMOTION_ANALYTICS_SYNTHETIC_POLICY_VERSION'),
            'scope_ends_at' => env('LEGACY_EMOTION_ANALYTICS_SYNTHETIC_SCOPE_ENDS_AT'),
        ],
    ],

    /*
     * No default is invented here. Crisis safeguards remain technically enabled,
     * but deployment stays blocked until an institutional policy version is set.
     */
    'crisis_safeguard_policy_version' => env('CRISIS_SAFEGUARD_POLICY_VERSION'),

    // Fail closed: a policy version requires explicitly authorized active recipients too.
    'institutional_escalation' => [
        'authorized_counselor_ids' => array_values(array_filter(array_map('intval', explode(',', env('CRISIS_AUTHORIZED_COUNSELOR_IDS', ''))))),
    ],
];
