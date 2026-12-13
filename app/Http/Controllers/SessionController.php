<?php

namespace App\Http\Controllers;

use App\Exceptions\AppException;
use App\Http\Requests\SessionCreateRequest;
use App\Models\ChatSession;
use App\Services\AiService;
use App\Support\Plans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller
{
    /** Ownership-scoped lookup. Other users' sessions look like missing ones (404). */
    public static function findOwned(Request $request, string $id): ChatSession
    {
        $session = $request->user()->chatSessions()->whereKey($id)->first();
        if (! $session) {
            throw new AppException(404, 'Session not found', 'NOT_FOUND');
        }

        return $session;
    }

    public function index(Request $request): JsonResponse
    {
        $sessions = $request->user()->chatSessions()->with('summary')
            ->orderByDesc('created_at')->orderByDesc('id')->get()
            ->map->toApi();

        return response()->json($sessions->values());
    }

    public function store(SessionCreateRequest $request): JsonResponse
    {
        $data = $request->validated();
        $plan = Plans::find($data['session_type']);

        $session = $request->user()->chatSessions()->create([
            'session_type' => $data['session_type'],
            'status' => 'created',
            'price' => $plan['price_paise'],
            'message_limit' => $plan['message_limit'],
            'voice_turn_limit' => $plan['voice_turn_limit'],
            'mood_checkin_id' => $data['mood_checkin_id'] ?? null,
        ]);

        return response()->json($session->fresh(), 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $session = self::findOwned($request, $id);

        // Opening a created session starts it.
        if ($session->status === 'created') {
            $session->forceFill(['status' => 'active', 'started_at' => $session->started_at ?? now()])->save();
        }

        $messages = $session->messages()->orderBy('created_at')->orderBy('id')
            ->get(['id', 'role', 'content', 'input_type', 'created_at']);

        return response()->json(['session' => $session->fresh(), 'messages' => $messages]);
    }

    public function end(Request $request, string $id, AiService $ai): JsonResponse
    {
        $session = self::findOwned($request, $id);

        // Already summarised: return it instead of paying for another AI call.
        if ($session->ended_at && ($existing = $session->summary)) {
            return response()->json(['summary' => $existing]);
        }

        $transcript = $session->messages()->orderBy('created_at')->orderBy('id')->get()
            ->map(fn ($m) => "{$m->role}: {$m->content}")->implode("\n");

        $result = $ai->summary($transcript);
        $plan = $result['action_plan'];
        $plan = is_array($plan) && $plan !== [] ? array_values($plan) : ['Take one small practical step', 'Check in again when ready'];

        $summary = DB::transaction(function () use ($session, $result, $plan) {
            $summary = $session->summary()->updateOrCreate(
                ['session_id' => $session->id],
                [
                    'user_id' => $session->user_id,
                    'main_concern' => $result['main_concern'] ?: 'Emotional reflection and stress support',
                    'key_reflection' => $result['key_reflection'] ?: 'You took time to pause and reflect on what felt heavy.',
                    'action_plan' => $plan,
                    'follow_up_suggestion' => $result['follow_up_suggestion'] ?: 'Come back for a short check-in when ready.',
                ]
            );

            // A crisis-flagged session stays flagged so the admin queue stays accurate.
            $session->forceFill([
                'status' => $session->status === 'flagged' ? 'flagged' : 'completed',
                'started_at' => $session->started_at ?? now(),
                'ended_at' => now(),
            ])->save();

            return $summary;
        });

        return response()->json(['summary' => $summary->fresh()]);
    }
}
