<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatSession;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\SafetyFlag;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AdminApiController extends Controller
{
    private const LIMIT = 100;

    public static function totals(): array
    {
        return [
            'users' => User::count(),
            'sessions' => ChatSession::count(),
            'revenue' => self::netRevenue(), // paise
            'flags' => SafetyFlag::count(),
        ];
    }

    /** Paid payments minus pending/processed refunds on them. Fully refunded payments are not 'paid'. */
    public static function netRevenue(): int
    {
        $gross = (int) Payment::where('status', 'paid')->sum('amount');
        $refunded = (int) PaymentRefund::query()
            ->where('status', '!=', 'failed')
            ->whereHas('payment', fn ($q) => $q->where('status', 'paid'))
            ->sum('amount');

        return max(0, $gross - $refunded);
    }

    public function stats(): JsonResponse
    {
        return response()->json(self::totals());
    }

    public function users(): JsonResponse
    {
        return response()->json(
            User::query()->orderByDesc('created_at')->orderByDesc('id')->limit(self::LIMIT)
                ->get(['id', 'name', 'email', 'country', 'preferred_language', 'created_at'])
        );
    }

    public function sessions(): JsonResponse
    {
        return response()->json(ChatSession::query()->orderByDesc('created_at')->orderByDesc('id')->limit(self::LIMIT)->get());
    }

    public function payments(): JsonResponse
    {
        return response()->json(Payment::query()->orderByDesc('created_at')->orderByDesc('id')->limit(self::LIMIT)->get());
    }

    public function safetyFlags(): JsonResponse
    {
        return response()->json(SafetyFlag::query()->orderByDesc('created_at')->orderByDesc('id')->limit(self::LIMIT)->get());
    }
}
