<?php

namespace Tests;

use App\Models\ChatSession;
use App\Models\User;
use App\Support\Plans;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function makeSession(User $user, string $type = 'text_quick', array $attrs = []): ChatSession
    {
        $plan = Plans::find($type);

        $session = new ChatSession;
        $session->forceFill($attrs + [
            'user_id' => $user->id,
            'session_type' => $type,
            'status' => 'created',
            'price' => $plan['price_paise'],
            'message_limit' => $plan['message_limit'],
            'voice_turn_limit' => $plan['voice_turn_limit'],
        ])->save();

        return $session;
    }

    /** Pretend a usable OpenAI key is configured (calls must then be faked by the test). */
    protected function useOpenAiKey(): void
    {
        config(['openai.api_key' => 'sk-test-0123456789abcdef0123456789']);
    }

    protected function liveRazorpay(): void
    {
        config([
            'innerspace.payments.mode' => 'live',
            'innerspace.payments.key_id' => 'rzp_test_abcdef123456',
            'innerspace.payments.key_secret' => 'secret_abcdef123456',
            'innerspace.payments.webhook_secret' => 'whsec_abcdef123456',
        ]);
    }
}
