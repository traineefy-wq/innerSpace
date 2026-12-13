<?php

namespace App\Support;

use App\Models\ChatSession;
use App\Models\MoodCheckin;
use Illuminate\Support\Collection;

/** Pure-ish helpers that turn mood check-ins into chart data and trend labels. */
class MoodInsights
{
    public const CHART_WIDTH = 640;

    public const CHART_HEIGHT = 220;

    private const PAD_X = 32;

    private const PAD_TOP = 16;

    private const PAD_BOTTOM = 28;

    /**
     * Line-chart geometry for an SVG viewBox. Scores run 1-10 (10 at the top).
     *
     * @param  Collection<int, MoodCheckin>  $checkins  any order
     * @return array{points: array<int, array{x: float, y: float, score: int, date: string}>, path: string}
     */
    public static function chart(Collection $checkins): array
    {
        $ordered = $checkins->sortBy(fn ($c) => [$c->created_at?->getTimestamp() ?? 0, (string) $c->id])->values();
        $count = $ordered->count();
        if ($count === 0) {
            return ['points' => [], 'path' => ''];
        }

        $innerW = self::CHART_WIDTH - 2 * self::PAD_X;
        $innerH = self::CHART_HEIGHT - self::PAD_TOP - self::PAD_BOTTOM;

        $points = $ordered->map(function ($c, $i) use ($count, $innerW, $innerH) {
            $score = max(1, min(10, (int) $c->mood_score));

            return [
                'x' => round(self::PAD_X + ($count === 1 ? $innerW / 2 : $innerW * $i / ($count - 1)), 1),
                'y' => round(self::PAD_TOP + $innerH * (10 - $score) / 9, 1),
                'score' => $score,
                'date' => $c->created_at?->format('j M') ?? '',
            ];
        })->all();

        $path = '';
        foreach ($points as $i => $p) {
            $path .= ($i === 0 ? 'M' : ' L').$p['x'].' '.$p['y'];
        }

        return ['points' => $points, 'path' => $path];
    }

    /** Y coordinate of a score gridline (used for the 2/4/6/8/10 guides). */
    public static function yFor(int $score): float
    {
        $innerH = self::CHART_HEIGHT - self::PAD_TOP - self::PAD_BOTTOM;

        return round(self::PAD_TOP + $innerH * (10 - $score) / 9, 1);
    }

    /**
     * Most frequent emotions across check-ins.
     *
     * @param  Collection<int, MoodCheckin>  $checkins
     * @return array<int, array{name: string, count: int, pct: int}>
     */
    public static function emotionFrequency(Collection $checkins, int $limit = 5): array
    {
        $counts = [];
        foreach ($checkins as $c) {
            foreach ((array) $c->emotions as $emotion) {
                $counts[$emotion] = ($counts[$emotion] ?? 0) + 1;
            }
        }
        if ($counts === []) {
            return [];
        }

        // Stable order: count desc, then name.
        uksort($counts, fn ($a, $b) => [$counts[$b], $a] <=> [$counts[$a], $b]);
        $max = max($counts);

        $rows = [];
        foreach (array_slice($counts, 0, $limit, true) as $name => $count) {
            $rows[] = ['name' => (string) $name, 'count' => $count, 'pct' => (int) round($count / $max * 100)];
        }

        return $rows;
    }

    /**
     * How the mood logged for this session compares with the check-in before it.
     * Null when the session has no linked check-in or there is nothing earlier to compare with.
     *
     * @return array{delta: int, label: string}|null
     */
    public static function sessionTrend(ChatSession $session): ?array
    {
        $current = $session->moodCheckin;
        if (! $current) {
            return null;
        }

        $previous = MoodCheckin::query()
            ->where('user_id', $session->user_id)
            ->where('created_at', '<', $current->created_at)
            ->orderByDesc('created_at')
            ->first();
        if (! $previous) {
            return null;
        }

        $delta = $current->mood_score - $previous->mood_score;

        return ['delta' => $delta, 'label' => self::trendLabel($delta)];
    }

    public static function trendLabel(int $delta): string
    {
        return match (true) {
            $delta > 0 => "Up {$delta} since last check-in",
            $delta < 0 => 'Down '.abs($delta).' since last check-in',
            default => 'Same as last check-in',
        };
    }
}
