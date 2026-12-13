<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConsentRequest;
use Illuminate\Http\JsonResponse;

class ConsentController extends Controller
{
    public function store(ConsentRequest $request): JsonResponse
    {
        $rows = collect($request->resolvedTypes())->map(
            fn (string $type) => $request->user()->consents()->create([
                'consent_type' => $type,
                'accepted_at' => now(),
                'ip_address' => $request->ip(),
            ])
        );

        return response()->json($rows->values(), 201);
    }
}
