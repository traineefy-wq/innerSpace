<?php

namespace App\Http\Controllers;

use App\Services\SafetyChecker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SafetyCheckController extends Controller
{
    public function __invoke(Request $request, SafetyChecker $safety): JsonResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:10000']]);

        return response()->json($safety->check($data['text']));
    }
}
