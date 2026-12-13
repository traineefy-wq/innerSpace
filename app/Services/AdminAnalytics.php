<?php

namespace App\Services;

use App\Models\ChatSession;
use App\Models\Payment;
use App\Models\User;
use App\Support\Plans;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Dashboard series. Every series is zero-filled, oldest day first, last day = today. */
class AdminAnalytics
{
    /** @return array<int, array{date: string, value: int}> */
    public function signupsPerDay(int $days = 30): array
    {
        return $this->perDay(User::query(), $days);
    }

    /** @return array<int, array{date: string, value: int}> */
    public function sessionsPerDay(int $days = 30): array
    {
        return $this->perDay(ChatSession::query(), $days);
    }

    /** Paid payments only, in paise. @return array<int, array{date: string, value: int}> */
    public function revenuePerDay(int $days = 30): array
    {
        return $this->perDay(Payment::query()->where('status', 'paid'), $days, 'amount');
    }

    /** @return array<string, int> all plan keys, zero when none */
    public function sessionsByType(): array
    {
        $counts = ChatSession::query()->selectRaw('session_type, COUNT(*) as c')->groupBy('session_type')->pluck('c', 'session_type');
        $result = [];
        foreach (Plans::keys() as $key) {
            $result[$key] = (int) ($counts[$key] ?? 0);
        }

        return $result;
    }

    private function perDay(Builder $query, int $days, ?string $sumColumn = null): array
    {
        $start = Carbon::today()->subDays($days - 1);
        $aggregate = $sumColumn ? "SUM({$sumColumn})" : 'COUNT(*)';
        $rows = $query->where('created_at', '>=', $start)
            ->selectRaw("DATE(created_at) as d, {$aggregate} as v")
            ->groupBy('d')
            ->pluck('v', 'd');

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $series[] = ['date' => $date, 'value' => (int) ($rows[$date] ?? 0)];
        }

        return $series;
    }
}
