<?php

namespace App\Http\Controllers;

use App\Exceptions\AppException;
use App\Services\RazorpayService;
use App\Services\TranscriptionService;
use App\Support\SessionLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class VoiceController extends Controller
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    private const EXTENSIONS = [
        'audio/webm' => 'webm', 'video/webm' => 'webm', 'audio/mp4' => 'm4a', 'video/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a', 'audio/m4a' => 'm4a', 'audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3',
        'audio/wav' => 'wav', 'audio/x-wav' => 'wav', 'audio/ogg' => 'ogg', 'application/ogg' => 'ogg',
    ];

    public function transcribe(Request $request, TranscriptionService $stt, RazorpayService $razorpay): JsonResponse
    {
        if (! $request->filled('session_id')) {
            throw new AppException(400, 'session_id is required.', 'APP_ERROR');
        }

        $file = $request->file('audio');
        if (! $file || ! $file->isValid() || $file->getSize() === 0) {
            throw new AppException(400, 'Please record a voice note first.', 'APP_ERROR');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            throw new AppException(413, 'Voice note is too large. Please keep it under one minute.', 'APP_ERROR');
        }

        $extension = self::EXTENSIONS[strtolower((string) $file->getMimeType())] ?? null;
        if (! $extension) {
            throw new AppException(400, 'Unsupported audio format. You can continue by typing.', 'APP_ERROR');
        }

        $session = SessionController::findOwned($request, (string) $request->input('session_id'));

        if (! $session->isVoice()) {
            throw new AppException(403, 'Voice input is available only with a voice session package.', 'VOICE_PLAN_REQUIRED');
        }
        ChatController::assertCanChat($session, $razorpay);

        $messages = $session->messages()->get(['role', 'input_type']);
        if (SessionLimits::remaining($session, $messages, SessionLimits::VOICE) <= 0) {
            throw new AppException(402, 'You have used all voice turns in this session.', 'VOICE_LIMIT_REACHED');
        }

        if (! $stt->isConfigured()) {
            throw new AppException(503, 'Voice transcription is not configured on the server.', 'VOICE_NOT_CONFIGURED');
        }

        // OpenAI infers the format from the extension; temp uploads have none. Delete right after use.
        $tmp = rtrim(sys_get_temp_dir(), '\\/').DIRECTORY_SEPARATOR.'innerspace_'.bin2hex(random_bytes(8)).'.'.$extension;
        try {
            copy($file->getRealPath(), $tmp);
            $text = $stt->transcribe($tmp);
        } catch (\Throwable $e) {
            Log::error('Transcription failed: '.get_class($e));
            throw new AppException(502, 'Voice transcription failed. Please try again or type your message.', 'TRANSCRIPTION_FAILED');
        } finally {
            @unlink($tmp);
            @unlink($file->getRealPath());
        }

        if ($text === '') {
            throw new AppException(422, 'No speech was detected. Please try again.', 'APP_ERROR');
        }

        return response()->json(['text' => $text]);
    }

    public function tts(Request $request, TranscriptionService $stt): Response
    {
        $data = $request->validate(['text' => ['required', 'string']]);

        if (! $stt->isConfigured()) {
            throw new AppException(501, 'TTS is not configured', 'APP_ERROR');
        }

        try {
            $audio = $stt->speak($data['text']);
        } catch (\Throwable $e) {
            Log::error('TTS failed: '.get_class($e));
            throw new AppException(502, 'Text-to-speech failed. Please try again.', 'APP_ERROR');
        }

        return response($audio, 200, ['Content-Type' => 'audio/mpeg', 'Cache-Control' => 'no-store']);
    }
}
