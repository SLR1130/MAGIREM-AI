@php
    $activityName = (string) data_get($activity, 'name', 'Coping activity');
    $activityCategory = ($categoryLabel)(data_get($activity, 'category', 'mindfulness'));
    $activityDuration = (int) data_get($activity, 'duration_minutes', data_get($activity, 'duration', 0));
    $copy = ($activityCopy)($activity);
    $activityDescription = trim((string) ($copy['description'] ?? data_get($activity, 'description', '')));
    $activityInstructions = trim((string) ($copy['instructions'] ?? data_get($activity, 'instructions', '')));
    $activityTutorialDetails = ($activityTutorial)($activity);
    $canStartActivity = $activityInstructions !== '';
@endphp

<article
    class="activity-card"
    data-activity-card
    data-activity-launch
    data-practice-launch
    data-activity-name="{{ $activityName }}"
    data-activity-kind="{{ data_get($activity, 'category', 'guided') }}"
    data-activity-duration="{{ $activityDuration }}"
    data-activity-instructions="{{ $activityInstructions }}"
    @if (is_array($activityTutorialDetails) && !empty($activityTutorialDetails['id']))
        data-activity-tutorial-id="{{ $activityTutorialDetails['id'] }}"
        data-activity-tutorial-title="{{ $activityTutorialDetails['title'] ?? '' }}"
    @endif
    role="button"
    tabindex="0"
    aria-label="Begin {{ $activityName }}"
>
    <div class="activity-card-art" data-activity-preview aria-hidden="true">
        <img data-activity-preview-image alt="" loading="eager" decoding="async" hidden>
    </div>

    <div class="activity-card-content">
        <div class="activity-card-heading">
            <div class="activity-card-title-group">
                <span class="activity-card-category">{{ $activityCategory }}</span>
                <h3 class="activity-card-title">{{ $activityName }}</h3>
            </div>
            @if ($activityDuration > 0)
                <span class="activity-card-duration">{{ $activityDuration }} min</span>
            @endif
        </div>

        <span class="activity-card-media-label" data-activity-media-label>Activity guidance</span>

        @if ($activityDescription !== '')
            <p class="activity-card-description">{{ $activityDescription }}</p>
        @endif

        @if ($canStartActivity)
            <span class="activity-start-button" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M9 5.75v12.5L19 12 9 5.75Z" fill="currentColor"/>
                </svg>
                <span>Start practice</span>
            </span>
        @else
            <p class="activity-card-unavailable">Guidance is not available for this activity yet.</p>
        @endif
    </div>
</article>
