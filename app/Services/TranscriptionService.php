<?php

namespace App\Services;

use OpenAI\Laravel\Facades\OpenAI;

/** Speech-to-text and TTS. Audio is processed from the temp upload path and never stored. */
class TranscriptionService
{
    public function __construct(private AiService $ai) {}

    public function isConfigured(): bool
    {
        return $this->ai->isConfigured();
    }

    /** @throws \Throwable on provider failure */
    public function transcribe(string $path): string
    {
        $handle = fopen($path, 'r');
        try {
            $response = OpenAI::audio()->transcribe([
                'model' => config('innerspace.openai.transcription_model'),
                'file' => $handle,
                'response_format' => 'json',
            ]);

            return trim((string) $response->text);
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }
    }

    /** @return string raw audio/mpeg bytes */
    public function speak(string $text): string
    {
        return OpenAI::audio()->speech([
            'model' => config('innerspace.openai.tts_model'),
            'voice' => 'alloy',
            'input' => mb_substr($text, 0, 2000),
        ]);
    }
}
