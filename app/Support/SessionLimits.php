<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Port of lib/session-utils.ts. Messages may be arrays or objects with
 * `role` and `input_type`; the session needs `message_limit` / `voice_turn_limit`.
 */
class SessionLimits
{
    public const TEXT = 'text';

    public const VOICE = 'voice';

    /** @param iterable<array|object> $messages */
    public static function userMessageCount(iterable $messages, string $mode = self::TEXT): int
    {
        $count = 0;
        foreach ($messages as $message) {
            $role = self::field($message, 'role');
            $inputType = self::field($message, 'input_type') ?? 'text';
            if ($role !== 'user') {
                continue;
            }
            if ($mode === self::VOICE || $inputType !== 'voice_transcript') {
                $count++;
            }
        }

        return $count;
    }

    public static function limitFor(array|object $session, string $mode): int
    {
        return (int) ($mode === self::VOICE
            ? self::field($session, 'voice_turn_limit')
            : self::field($session, 'message_limit'));
    }

    public static function remaining(array|object $session, iterable $messages, string $mode = self::TEXT): int
    {
        return max(self::limitFor($session, $mode) - self::userMessageCount($messages, $mode), 0);
    }

    public static function canSend(array|object $session, iterable $messages, string $mode = self::TEXT): bool
    {
        return self::remaining($session, $messages, $mode) > 0;
    }

    public static function isLimitReached(array|object $session, iterable $messages, string $mode = self::TEXT): bool
    {
        return ! self::canSend($session, $messages, $mode);
    }

    public static function durationMinutes(CarbonInterface|string|null $started, CarbonInterface|string|null $ended = null, ?CarbonInterface $now = null): int
    {
        if (! $started) {
            return 0;
        }
        try {
            $start = $started instanceof CarbonInterface ? $started : Carbon::parse($started);
            $end = $ended ? ($ended instanceof CarbonInterface ? $ended : Carbon::parse($ended)) : ($now ?? Carbon::now());
        } catch (\Throwable) {
            return 0;
        }
        $seconds = $end->getTimestamp() - $start->getTimestamp();
        if ($seconds <= 0) {
            return 0;
        }

        return intdiv($seconds, 60);
    }

    public static function formatDuration(CarbonInterface|string|null $started, CarbonInterface|string|null $ended = null, ?CarbonInterface $now = null): string
    {
        $minutes = self::durationMinutes($started, $ended, $now);
        if ($minutes < 1) {
            return 'Less than 1 minute';
        }

        return $minutes === 1 ? '1 minute' : "{$minutes} minutes";
    }

    private static function field(array|object $subject, string $key): mixed
    {
        return is_array($subject) ? ($subject[$key] ?? null) : ($subject->{$key} ?? null);
    }
}
