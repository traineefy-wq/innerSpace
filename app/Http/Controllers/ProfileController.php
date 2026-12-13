<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()->toApi()]);
    }

    public function update(ProfileRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        if (array_key_exists('full_name', $data)) {
            $user->name = $data['full_name'];
        }
        foreach (['country', 'preferred_language'] as $field) {
            if (array_key_exists($field, $data)) {
                $user->{$field} = $data[$field];
            }
        }
        foreach (['memory_enabled', 'reminders_enabled'] as $flag) {
            if (array_key_exists($flag, $data)) {
                $user->{$flag} = (bool) $data[$flag];
            }
        }
        if (array_key_exists('ai_tone', $data)) {
            $user->ai_tone = $data['ai_tone'];
        }
        if (array_key_exists('reminder_hour', $data)) {
            $user->reminder_hour = (int) $data['reminder_hour'];
        }
        $user->save();

        return response()->json(['user' => $user->toApi()]);
    }
}
