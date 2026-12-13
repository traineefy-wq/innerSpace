<?php

namespace App\Http\Controllers;

use App\Exceptions\AppException;
use App\Http\Requests\MoodCheckinRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MoodCheckinController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->moodCheckins()->orderByDesc('created_at')->orderByDesc('id')->get()
        );
    }

    public function store(MoodCheckinRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Not saved: the person needs real-world help, not a wellness session.
        if (! $data['is_safe_now']) {
            throw new AppException(400, config('innerspace.unsafe_now_message'), 'UNSAFE_NOW');
        }

        $checkin = $request->user()->moodCheckins()->create([
            'mood_score' => $data['mood_score'],
            'emotions' => array_values($data['emotions']),
            'note' => $data['note'] ?? null,
            'is_safe_now' => true,
        ]);

        return response()->json($checkin->fresh(), 201);
    }
}
