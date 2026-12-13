<?php

namespace Tests\Unit;

use App\Support\Plans;
use App\Support\SessionLimits;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class SessionLimitsTest extends TestCase
{
    private function msgs(array $spec): array
    {
        $out = [];
        foreach ($spec as [$role, $type]) {
            $out[] = ['role' => $role, 'input_type' => $type];
        }

        return $out;
    }

    public function test_text_count_ignores_voice_transcripts_and_assistant_rows(): void
    {
        $messages = $this->msgs([['user', 'text'], ['assistant', 'text'], ['user', 'text'], ['user', 'voice_transcript']]);
        $this->assertSame(2, SessionLimits::userMessageCount($messages, 'text'));
        $this->assertSame(8, SessionLimits::remaining(['message_limit' => 10, 'voice_turn_limit' => 0], $messages, 'text'));
    }

    public function test_text_deep_remaining(): void
    {
        $messages = $this->msgs([['user', 'text'], ['user', 'text'], ['user', 'text']]);
        $this->assertSame(22, SessionLimits::remaining(['message_limit' => 25, 'voice_turn_limit' => 0], $messages));
    }

    public function test_limit_reached(): void
    {
        $messages = [];
        for ($i = 0; $i < 10; $i++) {
            $messages[] = ['role' => 'user', 'input_type' => 'text'];
            $messages[] = ['role' => 'assistant', 'input_type' => 'text'];
        }
        $session = ['message_limit' => 10, 'voice_turn_limit' => 0];
        $this->assertTrue(SessionLimits::isLimitReached($session, $messages));
        $this->assertFalse(SessionLimits::canSend($session, $messages));
    }

    public function test_voice_mode_counts_every_user_turn(): void
    {
        $messages = $this->msgs([
            ['user', 'voice_transcript'], ['user', 'voice_transcript'], ['user', 'voice_transcript'],
            ['user', 'text'], ['user', 'text'], ['assistant', 'text'],
        ]);
        $session = ['message_limit' => 0, 'voice_turn_limit' => 5];
        $this->assertSame(5, SessionLimits::userMessageCount($messages, 'voice'));
        $this->assertSame(0, SessionLimits::remaining($session, $messages, 'voice'));
    }

    public function test_remaining_never_negative(): void
    {
        $messages = $this->msgs([['user', 'text'], ['user', 'text']]);
        $this->assertSame(0, SessionLimits::remaining(['message_limit' => 1, 'voice_turn_limit' => 0], $messages));
    }

    public function test_duration_formatting(): void
    {
        $start = Carbon::parse('2026-01-01 10:00:00');
        $this->assertSame('Less than 1 minute', SessionLimits::formatDuration($start, $start->copy()->addSeconds(59)));
        $this->assertSame('1 minute', SessionLimits::formatDuration($start, $start->copy()->addSeconds(60)));
        $this->assertSame(12, SessionLimits::durationMinutes($start, $start->copy()->addMinutes(12)->addSeconds(59)));
        $this->assertSame('12 minutes', SessionLimits::formatDuration($start, $start->copy()->addMinutes(12)->addSeconds(59)));
    }

    public function test_duration_edge_cases(): void
    {
        $start = Carbon::parse('2026-01-01 10:00:00');
        $this->assertSame(0, SessionLimits::durationMinutes(null, $start));
        $this->assertSame(0, SessionLimits::durationMinutes($start, $start->copy()->subMinute()));
        $this->assertSame(0, SessionLimits::durationMinutes('not a date', $start));
        // Active session uses "now"
        $this->assertSame(5, SessionLimits::durationMinutes($start, null, $start->copy()->addMinutes(5)));
    }

    public function test_plan_constants_are_stable(): void
    {
        // Plans need config(); read the file directly for this pure unit test.
        $plans = (require dirname(__DIR__, 2).'/config/innerspace.php')['plans'];
        $this->assertSame([5000, 10, 0], [$plans['text_quick']['price_paise'], $plans['text_quick']['message_limit'], $plans['text_quick']['voice_turn_limit']]);
        $this->assertSame([19900, 25, 0], [$plans['text_deep']['price_paise'], $plans['text_deep']['message_limit'], $plans['text_deep']['voice_turn_limit']]);
        $this->assertSame([29900, 0, 5], [$plans['voice_quick']['price_paise'], $plans['voice_quick']['message_limit'], $plans['voice_quick']['voice_turn_limit']]);
        $this->assertSame([34900, 0, 15], [$plans['voice_deep']['price_paise'], $plans['voice_deep']['message_limit'], $plans['voice_deep']['voice_turn_limit']]);
    }
}
