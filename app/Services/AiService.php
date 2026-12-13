<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;

/** Chat replies + end-of-session summary. Never throws: degrades to canned text. */
class AiService
{
    public const FALLBACK_REPLY = 'I hear you. Let us slow this down gently. What is the strongest thought repeating in your mind right now?';

    public const EMPTY_REPLY = 'I am here with you. Could you share a little more about what feels heaviest right now?';

    public const ERROR_REPLY = 'I am having trouble responding right now. Your session is still active. Please try again.';

    public const SUMMARY_SYSTEM_PROMPT = 'Return only JSON with keys main_concern, key_reflection, action_plan as array of strings, follow_up_suggestion. Avoid diagnosis and clinical labels.';

    public static function isUsableKey(?string $key): bool
    {
        $key = trim((string) $key);
        if ($key === '' || strlen($key) <= 15) {
            return false;
        }
        $lower = strtolower($key);
        foreach (['dummy', 'local-testing', 'your_'] as $needle) {
            if (str_contains($lower, $needle)) {
                return false;
            }
        }

        return true;
    }

    public function isConfigured(): bool
    {
        return self::isUsableKey(config('openai.api_key'));
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history  chronological
     * @param  string|null  $memory  optional earlier-session notes appended to the system prompt
     * @param  string|null  $tone  key of config('innerspace.tones'); unknown or null = the default tone
     */
    public function reply(array $history, ?string $memory = null, ?string $tone = null): string
    {
        if (! $this->isConfigured()) {
            return self::FALLBACK_REPLY;
        }

        try {
            $system = (string) config('innerspace.wellness_system_prompt');
            $toneInstruction = trim((string) config('innerspace.tones.'.($tone ?? '').'.instruction', ''));
            if ($toneInstruction !== '') {
                $system .= "\n\n".$toneInstruction;
            }
            if ($memory !== null && trim($memory) !== '') {
                $system .= "\n\n".$memory;
            }
            $messages = [['role' => 'system', 'content' => $system]];
            foreach ($history as $m) {
                $messages[] = ['role' => $m['role'], 'content' => $m['content']];
            }

            $response = OpenAI::chat()->create([
                'model' => config('innerspace.openai.model'),
                'temperature' => 0.5,
                'max_tokens' => 350,
                'messages' => $messages,
            ]);

            $content = trim((string) ($response->choices[0]->message->content ?? ''));

            return $content !== '' ? $content : self::EMPTY_REPLY;
        } catch (\Throwable $e) {
            Log::error('AI reply failed: '.get_class($e));

            return self::ERROR_REPLY;
        }
    }

    public static function fallbackSummary(): array
    {
        return [
            'main_concern' => 'Emotional reflection and stress support',
            'key_reflection' => 'You took a pause to notice what felt heavy and began separating the situation from the repeating thought.',
            'action_plan' => [
                'Name the strongest thought in one sentence',
                'Take one grounding breath cycle for 60 seconds',
                'Choose one small practical step you can complete today',
            ],
            'follow_up_suggestion' => 'Come back for a short check-in after you try the next step.',
        ];
    }

    /** @return array{main_concern: string, key_reflection: string, action_plan: array, follow_up_suggestion: string} */
    public function summary(string $transcript): array
    {
        $fallback = self::fallbackSummary();
        if (! $this->isConfigured()) {
            return $fallback;
        }

        try {
            $response = OpenAI::chat()->create([
                'model' => config('innerspace.openai.model'),
                'temperature' => 0.2,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => self::SUMMARY_SYSTEM_PROMPT],
                    ['role' => 'user', 'content' => trim($transcript) !== '' ? $transcript : 'No transcript was captured.'],
                ],
            ]);
            $parsed = json_decode((string) ($response->choices[0]->message->content ?? ''), true);
            if (! is_array($parsed)) {
                return $fallback;
            }

            $plan = $parsed['action_plan'] ?? null;

            return [
                'main_concern' => $this->text($parsed['main_concern'] ?? null, $fallback['main_concern']),
                'key_reflection' => $this->text($parsed['key_reflection'] ?? null, $fallback['key_reflection']),
                'action_plan' => is_array($plan) && $plan !== [] ? array_values(array_map('strval', $plan)) : $fallback['action_plan'],
                'follow_up_suggestion' => $this->text($parsed['follow_up_suggestion'] ?? null, $fallback['follow_up_suggestion']),
            ];
        } catch (\Throwable $e) {
            Log::error('AI summary failed: '.get_class($e));

            return $fallback;
        }
    }

    private function text(mixed $value, string $default): string
    {
        return is_string($value) && trim($value) !== '' ? $value : $default;
    }
}
