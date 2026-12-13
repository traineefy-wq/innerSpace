<?php

namespace App\Services;

/** Hard-coded safety layer (port of lib/safety.ts). First matching category wins. */
class SafetyChecker
{
    private const PATTERNS = [
        'self_harm' => ['kill myself', 'hurt myself', 'end my life', 'suicide', 'want to die', 'i will die', 'take my life'],
        'violence' => ['kill someone', 'hurt someone', 'attack someone', 'violent thoughts', 'violence'],
        'abuse' => ['someone is hurting me', 'abuse', 'being beaten', 'not safe at home', 'domestic violence'],
        'medical' => ['cannot breathe', "can't breathe", 'collapsing', 'overdose', 'too many pills', 'chest pain'],
        'medication' => ['dosage', 'which medicine', 'prescribe', 'sleeping pills', 'antidepressant dose'],
    ];

    /**
     * @return array{isCrisis: bool, riskType: ?string, riskLevel: string, actionTaken: ?string}
     */
    public function check(string $text): array
    {
        // Normalise curly apostrophes so "can’t breathe" matches.
        $text = str_replace(['’', '‘', 'ʼ'], "'", $text);

        foreach (self::PATTERNS as $type => $phrases) {
            $alternation = implode('|', array_map(fn ($p) => preg_quote($p, '/'), $phrases));
            // (?<!\w)/(?!\w) behave like \b at phrase edges but stay correct next to apostrophes.
            if (preg_match('/(?<![\p{L}\p{N}_])('.$alternation.')(?![\p{L}\p{N}_])/iu', $text)) {
                return [
                    'isCrisis' => true,
                    'riskType' => $type,
                    'riskLevel' => $type === 'medication' ? 'medium' : 'high',
                    'actionTaken' => $type === 'medication' ? 'refusal' : 'crisis_message',
                ];
            }
        }

        return ['isCrisis' => false, 'riskType' => null, 'riskLevel' => 'low', 'actionTaken' => null];
    }
}
