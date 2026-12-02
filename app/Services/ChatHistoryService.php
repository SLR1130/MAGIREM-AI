<?php

namespace App\Services;

use App\Models\EmotionalEntry;
use App\Models\PersonalNote;
use App\Models\PrivacySetting;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Log;

class ChatHistoryService
{
    /**
     * Store chat message with full context for ML training
     */
    public function storeMessage($studentId, $userMessage, $aiResponse, $emotionData, $sessionId = null, $conversationHistory = [])
    {
        // Legacy compatibility: if the final argument is an array and sessionId is not provided,
        // that array may be the old conversation history parameter.
        if (is_array($sessionId) && empty($conversationHistory)) {
            $conversationHistory = $sessionId;
            $sessionId = null;
        }

        $taxonomyMetadata = app(EmotionTaxonomy::class)->metadata(is_array($emotionData) ? $emotionData : []);

        $hybridMetadata = $this->hybridEmotionMetadata($emotionData);
        $confidence = is_numeric($emotionData['confidence'] ?? null)
            ? (float) $emotionData['confidence']
            : 0.5;
        // Flask's /analyze contract returns percentages; local fallbacks use
        // decimals. Normalize both forms before writing the 0-100 column.
        if ($confidence > 1) {
            $confidence /= 100;
        }
        $confidence = max(0.0, min(1.0, $confidence));

        $entry = EmotionalEntry::create(array_merge([
            'user_id' => $studentId,
            'session_id' => $sessionId,
            'entry_text' => $userMessage,
            'ai_response' => $aiResponse,
            'detected_emotion' => $emotionData['emotion'] ?? 'neutral',
            'confidence_score' => $confidence * 100,
            'crisis_level' => $emotionData['crisis_level'] ?? 'none',
            'needs_counselor' => $emotionData['needs_counselor'] ?? false,
            'crisis_category' => $emotionData['crisis_level'] ?? 'none',
            'detected_contexts' => $emotionData['contexts'] ?? $emotionData['crisis_indicators'] ?? [],
            'conversation_context' => $conversationHistory ?? [],
            'is_anonymous' => false,
            // The model estimate is kept separate from any later student
            // confirmation/correction. This is an evidence label, not a
            // clinical claim and never changes safety routing.
            'emotion_evidence_source' => ($emotionData['uncertain'] ?? false) === true
                ? 'uncertain'
                : 'ai_estimated',
        ], $taxonomyMetadata, $hybridMetadata));
        $this->copyEntryToPrivateNotesIfConsented($entry);

        return $entry;
    }

    public function copyEntryToPrivateNotesIfConsented(EmotionalEntry $entry): void
    {
        $settings = PrivacySetting::where('user_id', $entry->user_id)->first();
        if (! $settings?->hasCurrentConsent('auto_journal_entry')) {
            return;
        }

        $context = is_array($entry->conversation_context) ? $entry->conversation_context : [];
        PersonalNote::firstOrCreate(
            ['user_id' => $entry->user_id, 'source_entry_id' => $entry->id],
            [
                'title' => mb_substr(trim((string) ($context['title'] ?? '')), 0, 120) ?: null,
                'content' => $entry->entry_text,
            ]
        );
    }

    public function hybridEmotionMetadata(array $emotionData): array
    {
        $go = is_array($emotionData['goemotions'] ?? null) ? $emotionData['goemotions'] : [];
        $hybrid = is_array($emotionData['hybrid_emotion'] ?? null) ? $emotionData['hybrid_emotion'] : [];
        if ($go === [] && $hybrid === []) {
            return [];
        }

        $labels = array_values(array_unique(array_filter(array_map(
            static fn ($value): string => is_string($value) ? substr(trim($value), 0, 64) : '',
            (array) ($go['labels'] ?? [])
        ))));
        $scores = [];
        foreach ((array) ($go['scores'] ?? []) as $label => $score) {
            if (! is_string($label) || ! is_numeric($score) || ! in_array($label, $labels, true)) {
                continue;
            }
            $scores[$label] = max(0.0, min(1.0, (float) $score));
        }
        $secondary = array_values(array_unique(array_filter(array_map(
            static fn ($value): string => is_string($value) ? substr(trim($value), 0, 80) : '',
            (array) ($hybrid['secondary'] ?? [])
        ))));
        // Store provider-derived cues with an explicit provenance marker. This
        // keeps contextual candidates available for the student's own history
        // and audit traces without counting them as native GoEmotions labels or
        // treating them as authoritative psychological facts.
        $nativeLabels = array_values(array_filter(array_map(
            static fn ($value): ?string => is_string($value) ? strtolower(trim($value)) : null,
            (array) config('emotion_taxonomy.goemotions.labels', [])
        )));
        $canonicalLabels = array_values(array_filter(array_map(
            static fn ($value): ?string => is_array($value) && is_string($value['key'] ?? null)
                ? strtolower(trim($value['key'])) : null,
            (array) config('emotion_taxonomy.emotions', [])
        )));
        foreach ((array) ($hybrid['contextual_secondary'] ?? []) as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }
            $candidate = strtolower(trim($candidate));
            $native = str_starts_with($candidate, 'goemotions:')
                ? substr($candidate, strlen('goemotions:'))
                : $candidate;
            $isNative = in_array($native, $nativeLabels, true);
            $valid = $isNative || in_array($candidate, $canonicalLabels, true);
            if ($valid) {
                $marked = 'contextual:'.($isNative ? 'goemotions:'.$native : $candidate);
                if (! in_array($marked, $secondary, true)) {
                    $secondary[] = $marked;
                }
            }
        }

        return [
            'goemotions_labels' => $labels ?: null,
            'goemotions_scores' => $scores ?: null,
            'goemotions_model_version' => is_string($go['model_version'] ?? null) ? substr($go['model_version'], 0, 80) : null,
            'goemotions_status' => is_string($go['status'] ?? null) ? substr($go['status'], 0, 24) : null,
            'goemotions_input_language' => in_array($go['language'] ?? null, ['english', 'filipino', 'taglish', 'unknown'], true)
                ? $go['language'] : null,
            'goemotions_language_compatibility' => in_array($go['language_compatibility'] ?? null, ['english', 'experimental_non_english', 'unknown'], true)
                ? $go['language_compatibility'] : null,
            'base_emotion_label' => in_array($hybrid['base']['label'] ?? null, ['sadness', 'joy', 'anxiety', 'anger', 'neutral', 'grief'], true)
                ? $hybrid['base']['label'] : null,
            'base_emotion_source' => is_string($hybrid['base']['source'] ?? null)
                ? substr($hybrid['base']['source'], 0, 40) : null,
            'goemotions_inference_ms' => is_numeric($go['inference_time_ms'] ?? null) ? max(0, (float) $go['inference_time_ms']) : null,
            'hybrid_emotion_primary' => is_string($hybrid['primary'] ?? null) ? substr($hybrid['primary'], 0, 80) : null,
            'hybrid_emotion_secondary' => $secondary ?: null,
            'hybrid_emotion_source' => is_string($hybrid['primary_source'] ?? null) ? substr($hybrid['primary_source'], 0, 40) : null,
            'hybrid_emotion_disagreement' => (bool) ($hybrid['disagreement'] ?? false),
            'hybrid_emotion_classified_at' => ($go['status'] ?? null) === 'ok' ? now() : null,
        ];
    }

    /**
     * Get conversation history for a specific session
     */
    public function getConversationHistoryBySession($sessionId, $limit = 10)
    {
        $entries = EmotionalEntry::where('session_id', $sessionId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->reverse();

        $history = [];
        foreach ($entries as $entry) {
            $history[] = [
                'user' => $entry->entry_text,
                'ai' => $entry->ai_response,
                'emotion' => $entry->detected_emotion,
                'evidence_source' => $entry->emotion_evidence_source
                    ?: (($entry->emotion_uncertainty !== null && (float) $entry->emotion_uncertainty >= 0.45)
                        ? 'uncertain' : 'ai_estimated'),
                'reported_emotion' => $entry->student_reported_emotion,
                'timestamp' => $entry->created_at
            ];
        }

        return $history;
    }

    /**
     * Get general conversation history for a user (across all sessions)
     * NOTE: This should NOT be used for AI chat context - use getConversationHistoryBySession instead
     */
    public function getConversationHistory($studentId, $limit = 10)
    {
        $entries = EmotionalEntry::where('user_id', $studentId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->reverse();

        $history = [];
        foreach ($entries as $entry) {
            $history[] = [
                'user' => $entry->entry_text,
                'ai' => $entry->ai_response,
                'emotion' => $entry->detected_emotion,
                'evidence_source' => $entry->emotion_evidence_source
                    ?: (($entry->emotion_uncertainty !== null && (float) $entry->emotion_uncertainty >= 0.45)
                        ? 'uncertain' : 'ai_estimated'),
                'reported_emotion' => $entry->student_reported_emotion,
                'timestamp' => $entry->created_at
            ];
        }

        return $history;
    }

    /**
     * Raw conversations are not exportable under general analytics consent.
     * A separately governed model-training authorization must be implemented
     * before this legacy pathway can be re-enabled.
     */
    public function getTrainingBatch($limit = 100)
    {
        throw new AuthorizationException(
            'Raw conversation export requires separate model-training authorization.'
        );
    }

    /**
     * Get conversation summary
     */
    public function getConversationSummary($userId)
    {
        $entries = EmotionalEntry::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        $emotions = [];
        $totalMessages = $entries->count();
        
        foreach ($entries as $entry) {
            $emotion = $entry->detected_emotion;
            if (!isset($emotions[$emotion])) {
                $emotions[$emotion] = 0;
            }
            $emotions[$emotion]++;
        }

        return [
            'total_messages' => $totalMessages,
            'emotions' => $emotions,
            'last_conversation' => $entries->first() ? $entries->first()->created_at : null
        ];
    }

    /**
     * Clear conversation history
     */
    public function clearConversation($userId)
    {
        EmotionalEntry::where('user_id', $userId)->delete();
    }

    /**
     * Save feedback on AI response
     */
    public function saveFeedback($messageId, $rating, $feedback = null)
    {
        $entry = EmotionalEntry::where('id', $messageId)->where('user_id', auth()->id())->first();
        if ($entry) {
            $entry->feedback_rating = $rating;
            $entry->feedback_text = $feedback;
            $entry->save();
        }
    }

    /**
     * Store optional student-reported evidence without overwriting the AI
     * estimate. The caller validates the action and emotion against the
     * centralized taxonomy before invoking this method.
     */
    public function recordEmotionFeedback(int $messageId, string $action, ?string $emotion = null): ?EmotionalEntry
    {
        $entry = EmotionalEntry::where('id', $messageId)
            ->where('user_id', auth()->id())
            ->first();

        if (! $entry) {
            return null;
        }

        $values = match ($action) {
            'confirm' => [
                'emotion_evidence_source' => 'student_confirmed',
                'student_emotion_feedback_status' => 'confirmed',
                'student_reported_emotion' => $entry->detailed_emotion_key ?: $entry->detected_emotion,
            ],
            'correct' => [
                'emotion_evidence_source' => 'student_reported',
                'student_emotion_feedback_status' => 'corrected',
                'student_reported_emotion' => $emotion,
            ],
            'unclear' => [
                'emotion_evidence_source' => 'student_uncertain',
                'student_emotion_feedback_status' => 'unclear',
                'student_reported_emotion' => null,
            ],
            default => null,
        };

        if ($values === null) {
            return null;
        }

        $entry->forceFill(array_merge($values, [
            'student_emotion_feedback_at' => now(),
        ]))->save();

        return $entry->fresh();
    }

    /**
     * Log crisis event
     */
    public function logCrisisEvent($userId, $message, $crisisLevel)
    {
        Log::critical("CRISIS EVENT - User {$userId}: {$crisisLevel}", [
            'user_id' => $userId,
            'message_length' => strlen($message),
            'crisis_level' => $crisisLevel,
            'timestamp' => now()
        ]);
    }
}
