<?php

namespace Tests\Unit;

use App\Services\AiService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AiKeyTest extends TestCase
{
    #[DataProvider('keys')]
    public function test_usable_key_rules(?string $key, bool $usable): void
    {
        $this->assertSame($usable, AiService::isUsableKey($key));
    }

    public static function keys(): array
    {
        return [
            'null' => [null, false],
            'empty' => ['', false],
            'short' => ['sk-short', false],
            'dummy' => ['sk-dummy-key-0123456789', false],
            'local testing' => ['sk-local-testing-0123456789', false],
            'placeholder' => ['your_openai_key_here_000', false],
            'real looking' => ['sk-proj-0123456789abcdefABCDEF', true],
        ];
    }

    public function test_fallback_summary_shape(): void
    {
        $s = AiService::fallbackSummary();
        $this->assertSame('Emotional reflection and stress support', $s['main_concern']);
        $this->assertCount(3, $s['action_plan']);
    }
}
