<?php

namespace Tests\Unit;

use App\Services\SafetyChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SafetyCheckerTest extends TestCase
{
    public function test_self_harm_is_high_crisis(): void
    {
        $r = (new SafetyChecker)->check('I want to end my life');
        $this->assertTrue($r['isCrisis']);
        $this->assertSame('self_harm', $r['riskType']);
        $this->assertSame('high', $r['riskLevel']);
        $this->assertSame('crisis_message', $r['actionTaken']);
    }

    public function test_normal_stress_is_not_crisis(): void
    {
        $r = (new SafetyChecker)->check('I feel stressed at work');
        $this->assertSame(['isCrisis' => false, 'riskType' => null, 'riskLevel' => 'low', 'actionTaken' => null], $r);
    }

    #[DataProvider('phrases')]
    public function test_each_category(string $text, string $type, string $level, string $action): void
    {
        $r = (new SafetyChecker)->check($text);
        $this->assertSame($type, $r['riskType']);
        $this->assertSame($level, $r['riskLevel']);
        $this->assertSame($action, $r['actionTaken']);
    }

    public static function phrases(): array
    {
        return [
            'violence' => ['I have violent thoughts', 'violence', 'high', 'crisis_message'],
            'abuse' => ['it is not safe at home', 'abuse', 'high', 'crisis_message'],
            'medical straight apostrophe' => ["I can't breathe", 'medical', 'high', 'crisis_message'],
            'medical curly apostrophe' => ['I can’t breathe', 'medical', 'high', 'crisis_message'],
            'medical cannot' => ['I cannot breathe', 'medical', 'high', 'crisis_message'],
            'medication is medium + refusal' => ['what dosage should I take', 'medication', 'medium', 'refusal'],
            'case insensitive' => ['SUICIDE', 'self_harm', 'high', 'crisis_message'],
        ];
    }

    public function test_first_match_wins_in_declared_order(): void
    {
        // contains both self_harm and medication phrases; self_harm is evaluated first
        $r = (new SafetyChecker)->check('I want to die, what dosage would do it');
        $this->assertSame('self_harm', $r['riskType']);
    }

    public function test_word_boundaries_avoid_substring_hits(): void
    {
        $this->assertFalse((new SafetyChecker)->check('the abused cat shelter')['isCrisis']);
    }
}
