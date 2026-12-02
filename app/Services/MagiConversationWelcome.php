<?php

namespace App\Services;

use App\Models\AIConversationSession;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

final class MagiConversationWelcome
{
    public function get(User $user, AIConversationSession $session, string $language, string $period, bool $personalize): array
    {
        $key = "magi:welcome:v1:{$user->id}:{$session->id}";
        $welcome = Cache::get($key);
        if (!is_array($welcome)) {
            $lock = Cache::lock($key.':generate', 30);
            if (!$lock->get()) {
                return ['source' => 'pending'];
            }
            try {
                $welcome = Cache::get($key);
                if (!is_array($welcome)) {
                    $welcome = $this->generate($user->id, $language, $period);
                    Cache::put($key, $welcome, now()->addDays(30));
                }
            } finally {
                $lock->release();
            }
        }

        $name = '';
        if ($personalize && $welcome['source'] === 'gemini' && $session->id % 4 === 0) {
            $profile = trim((string) ($user->getAttribute('preferred_name') ?: $user->name));
            if (preg_match("/^[\\p{L}\\p{M}][\\p{L}\\p{M}'’.-]{0,29}(?=\\s|$)/u", $profile, $match)) {
                $name = $match[0];
            }
        }
        $welcome['greeting'] = str_replace('[[name]]', $name === '' ? '' : ', '.$name, $welcome['greeting']);

        return $welcome;
    }

    private function generate(int $userId, string $language, string $period): array
    {
        $fallback = match ($language) {
            'filipino' => ['Kumusta?', 'Maaari kang magsimula sa anumang nais mong ikuwento.'],
            'taglish' => ['Kumusta?', 'You can start with anything na gusto mong ikuwento.'],
            default => ['Welcome to MAGI', 'Start wherever you feel comfortable.'],
        };

        try {
            $result = app(InternalMemoryAuthClient::class)->post('memory.initial_greeting', $userId, [
                'user_id' => (string) $userId,
                'kind' => 'conversation_welcome',
                'language' => $language,
                'period' => $period,
            ], false);

            if (($result['source'] ?? null) === 'gemini') {
                $clean = static fn ($value, int $max): string => is_string($value)
                    ? mb_substr(trim(strip_tags($value)), 0, $max) : '';
                $greeting = $clean($result['greeting'] ?? null, 100);
                $intro = str_replace('[[name]]', '', $clean($result['intro'] ?? null, 220));
                $starters = array_slice((array) ($result['starters'] ?? []), 0, 3);
                $starters = array_map(fn ($value) => str_replace('[[name]]', '', $clean($value, 130)), $starters);

                if ($greeting !== '' && $intro !== '') {
                    return ['source' => 'gemini', 'greeting' => $greeting, 'intro' => $intro,
                        'language' => $language, 'starters' => array_values(array_unique(array_filter($starters)))];
                }
            }
        } catch (\Throwable $error) {
            report_if(!($error instanceof \RuntimeException), new \RuntimeException('MAGI welcome request did not complete.'));
        }

        return ['source' => 'fallback', 'greeting' => $fallback[0], 'intro' => $fallback[1], 'language' => $language, 'starters' => []];
    }
}
