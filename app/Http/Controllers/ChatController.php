<?php

namespace App\Http\Controllers;

use App\Exceptions\AppException;
use App\Http\Requests\ChatRequest;
use App\Models\ChatSession;
use App\Services\AiService;
use App\Services\RazorpayService;
use App\Services\SafetyChecker;
use App\Services\SessionMemory;
use App\Support\SessionLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    public function store(ChatRequest $request, SafetyChecker $safety, AiService $ai, RazorpayService $razorpay, SessionMemory $memory): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $session = SessionController::findOwned($request, $data['session_id']);

        self::assertCanChat($session, $razorpay);

        $isVoice = $session->isVoice();
        $mode = $isVoice ? SessionLimits::VOICE : SessionLimits::TEXT;

        // A transcript in a text session would bypass the limit counter.
        if ($data['input_type'] === 'voice_transcript' && ! $isVoice) {
            throw new AppException(403, 'Voice input is available only with a voice session package.', 'VOICE_PLAN_REQUIRED');
        }
        if (SessionLimits::limitFor($session, $mode) === 0) {
            throw $data['input_type'] === 'voice_transcript'
                ? new AppException(403, 'Voice input is available only with a voice session package.', 'VOICE_PLAN_REQUIRED')
                : new AppException(403, 'Text input is not included in this session.', 'TEXT_PLAN_REQUIRED');
        }

        // Lock the session row so concurrent sends cannot exceed the limit.
        DB::transaction(function () use ($session, $mode, $data, $user) {
            $locked = ChatSession::query()->lockForUpdate()->findOrFail($session->id);
            $used = SessionLimits::userMessageCount($locked->messages()->get(['role', 'input_type']), $mode);
            if ($used >= SessionLimits::limitFor($locked, $mode)) {
                throw new AppException(402, 'You have used all messages in this session. You can end the session to generate your summary, or start another session.', 'SESSION_LIMIT_REACHED');
            }

            if ($locked->status === 'created') {
                $locked->status = 'active';
            }
            $locked->started_at ??= now();
            $locked->save();

            $locked->messages()->create([
                'user_id' => $user->id,
                'role' => 'user',
                'content' => $data['content'],
                'input_type' => $data['input_type'],
            ]);
        });

        // Safety layer runs BEFORE any model call. A hit never reaches the LLM.
        $result = $safety->check($data['content']);
        if ($result['isCrisis']) {
            $crisis = config('innerspace.crisis_message');
            DB::transaction(function () use ($session, $user, $result, $data, $crisis) {
                $session->safetyFlags()->create([
                    'user_id' => $user->id,
                    'risk_type' => $result['riskType'],
                    'risk_level' => $result['riskLevel'],
                    'trigger_text' => $data['content'],
                    'action_taken' => $result['actionTaken'],
                ]);
                $session->forceFill(['status' => 'flagged'])->save();
                $session->messages()->create([
                    'user_id' => $user->id,
                    'role' => 'assistant',
                    'content' => $crisis,
                    'input_type' => 'text',
                ]);
            });

            return response()->json(['reply' => $crisis, 'flagged' => true]);
        }

        // Last 20 messages, chronological.
        $history = $session->messages()->orderByDesc('created_at')->orderByDesc('id')->limit(20)->get()
            ->reverse()->values()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])->all();

        $reply = $ai->reply($history, $memory->contextFor($user, $session->id), $user->ai_tone);

        $session->messages()->create([
            'user_id' => $user->id,
            'role' => 'assistant',
            'content' => $reply,
            'input_type' => 'text',
        ]);

        return response()->json(['reply' => $reply]);
    }

    /** Shared by chat + transcribe: closed sessions and (in live mode) unpaid sessions are rejected. */
    public static function assertCanChat(ChatSession $session, RazorpayService $razorpay): void
    {
        if (in_array($session->status, ['completed', 'flagged'], true)) {
            throw new AppException(409, $session->status === 'flagged'
                ? 'This session was paused for your safety. You can end it to see your summary.'
                : 'This session has ended. You can start a new session any time.', 'SESSION_CLOSED');
        }

        if (! $razorpay->isBypass() && ! $session->hasPaidPayment()) {
            throw new AppException(402, 'Payment is required before starting this session.', 'PAYMENT_REQUIRED');
        }
    }
}
