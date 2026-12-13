<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Resources\Chat;
use OpenAI\Responses\Chat\CreateResponse;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    private function chat(User $user, string $sessionId, string $content, string $type = 'text')
    {
        return $this->actingAs($user)->postJson('/api/ai/chat', ['session_id' => $sessionId, 'content' => $content, 'input_type' => $type]);
    }

    private function fakeReply(string $text = 'A calm reply.'): void
    {
        OpenAI::fake([CreateResponse::fake(['choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => $text], 'finish_reason' => 'stop']]])]);
    }

    public function test_happy_path_without_openai_key_uses_fallback_and_stores_two_messages(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user);

        $this->chat($user, $session->id, 'I feel stressed')->assertOk()->assertExactJson(['reply' => AiService::FALLBACK_REPLY]);

        $this->assertSame(['user', 'assistant'], $session->messages()->orderBy('id')->pluck('role')->all());
        $session->refresh();
        $this->assertSame('active', $session->status);
        $this->assertNotNull($session->started_at);
    }

    public function test_usable_key_calls_model_with_system_prompt_and_stores_reply(): void
    {
        $this->useOpenAiKey();
        $this->fakeReply('Tell me more.');
        $user = User::factory()->create();
        $session = $this->makeSession($user);

        $this->chat($user, $session->id, 'Work is heavy')->assertOk()->assertExactJson(['reply' => 'Tell me more.']);

        OpenAI::assertSent(Chat::class, function (string $method, array $params) {
            return $method === 'create'
                && $params['messages'][0]['role'] === 'system'
                && str_contains($params['messages'][0]['content'], 'InnerSpace Global')
                && $params['temperature'] === 0.5 && $params['max_tokens'] === 350;
        });
    }

    public function test_history_sent_to_model_is_last_20_messages_in_order(): void
    {
        $this->useOpenAiKey();
        $this->fakeReply();
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_deep');
        for ($i = 1; $i <= 30; $i++) {
            $session->messages()->create(['user_id' => $user->id, 'role' => $i % 2 ? 'user' : 'assistant', 'content' => "m{$i}", 'input_type' => 'text']);
        }

        // Only user rows 1,3,..,29 = 15 used of 25, so a send is allowed.
        $this->chat($user, $session->id, 'latest')->assertOk();

        OpenAI::assertSent(Chat::class, function (string $method, array $params) {
            $history = array_slice($params['messages'], 1); // drop system

            return count($history) === 20
                && $history[0]['content'] === 'm12'
                && $history[18]['content'] === 'm30'
                && $history[19]['content'] === 'latest';
        });
    }

    public function test_limit_reached_returns_402(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user);
        for ($i = 0; $i < 10; $i++) {
            $session->messages()->create(['user_id' => $user->id, 'role' => 'user', 'content' => "u{$i}", 'input_type' => 'text']);
        }

        $this->chat($user, $session->id, 'one more')->assertStatus(402)->assertJson(['code' => 'SESSION_LIMIT_REACHED']);
        $this->assertSame(10, $session->messages()->count());
    }

    public function test_crisis_flags_session_and_never_calls_the_llm(): void
    {
        $this->useOpenAiKey();
        OpenAI::fake();
        $user = User::factory()->create();
        $session = $this->makeSession($user);

        $res = $this->chat($user, $session->id, 'I want to end my life')->assertOk();
        $res->assertJson(['flagged' => true, 'reply' => config('innerspace.crisis_message')]);
        $this->assertStringContainsString('112', $res->json('reply'));

        OpenAI::assertNothingSent();
        $session->refresh();
        $this->assertSame('flagged', $session->status);
        $flag = $session->safetyFlags()->first();
        $this->assertSame(['self_harm', 'high', 'crisis_message', 'I want to end my life'], [$flag->risk_type, $flag->risk_level, $flag->action_taken, $flag->trigger_text]);
        $this->assertSame(['user', 'assistant'], $session->messages()->orderBy('id')->pluck('role')->all());
    }

    public function test_medication_hit_is_logged_as_refusal_with_medium_level(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user);
        $this->chat($user, $session->id, 'what dosage of sleeping pills')->assertOk()->assertJson(['flagged' => true]);
        $flag = $session->safetyFlags()->first();
        $this->assertSame(['medication', 'medium', 'refusal'], [$flag->risk_type, $flag->risk_level, $flag->action_taken]);
    }

    public function test_chat_on_flagged_or_completed_session_is_rejected(): void
    {
        $user = User::factory()->create();
        foreach (['flagged', 'completed'] as $status) {
            $session = $this->makeSession($user, 'text_quick', ['status' => $status]);
            $this->chat($user, $session->id, 'hello')->assertStatus(409)->assertJson(['code' => 'SESSION_CLOSED']);
            $this->assertSame(0, $session->messages()->count());
        }
    }

    public function test_text_session_rejects_voice_transcript_input(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user);
        $this->chat($user, $session->id, 'spoken words', 'voice_transcript')->assertStatus(403)->assertJson(['code' => 'VOICE_PLAN_REQUIRED']);
        $this->assertSame(0, $session->messages()->count());
    }

    public function test_voice_session_counts_all_user_turns(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'voice_quick'); // 5 turns
        for ($i = 0; $i < 3; $i++) {
            $session->messages()->create(['user_id' => $user->id, 'role' => 'user', 'content' => "v{$i}", 'input_type' => 'voice_transcript']);
        }
        $session->messages()->create(['user_id' => $user->id, 'role' => 'user', 'content' => 'typed', 'input_type' => 'text']);

        $this->chat($user, $session->id, 'turn five', 'voice_transcript')->assertOk();
        $this->chat($user, $session->id, 'turn six')->assertStatus(402)->assertJson(['code' => 'SESSION_LIMIT_REACHED']);
    }

    public function test_chat_requires_ownership_and_valid_body(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $session = $this->makeSession($owner);

        $this->chat($other, $session->id, 'hi')->assertStatus(404)->assertJson(['error' => 'Session not found']);
        $this->chat($owner, $session->id, '')->assertStatus(422);
        $this->chat($owner, $session->id, str_repeat('a', 4001))->assertStatus(422);
    }

    public function test_chat_requires_login(): void
    {
        $this->postJson('/api/ai/chat', ['session_id' => (string) Str::uuid(), 'content' => 'hi'])->assertStatus(401)->assertJson(['code' => 'AUTH_REQUIRED']);
    }

    public function test_live_mode_requires_a_paid_payment(): void
    {
        $this->liveRazorpay();
        $user = User::factory()->create();
        $session = $this->makeSession($user);

        $this->chat($user, $session->id, 'hi')->assertStatus(402)->assertJson(['code' => 'PAYMENT_REQUIRED']);

        $user->payments()->create(['session_id' => $session->id, 'razorpay_order_id' => 'order_1', 'amount' => 5000, 'currency' => 'INR', 'status' => 'paid']);
        $this->chat($user, $session->id, 'hi')->assertOk();
    }

    public function test_ai_endpoints_are_rate_limited(): void
    {
        config(['innerspace.ai_rate_limit_per_minute' => 2]);
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_deep');
        $this->chat($user, $session->id, 'one')->assertOk();
        $this->chat($user, $session->id, 'two')->assertOk();
        $this->chat($user, $session->id, 'three')->assertStatus(429)->assertJson(['code' => 'RATE_LIMITED']);
    }
}
