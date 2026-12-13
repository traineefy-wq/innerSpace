<?php

namespace Tests\Feature;

use App\Models\ChatSession;
use App\Models\User;
use App\Services\SessionMemory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Resources\Chat;
use OpenAI\Responses\Chat\CreateResponse;
use Tests\TestCase;

class SessionMemoryTest extends TestCase
{
    use RefreshDatabase;

    private function completed(User $user, string $concern, string $endedAt, string $status = 'completed'): ChatSession
    {
        $session = $this->makeSession($user, 'text_quick', ['status' => $status, 'ended_at' => $endedAt, 'started_at' => $endedAt]);
        $session->summary()->create([
            'user_id' => $user->id,
            'main_concern' => $concern,
            'key_reflection' => "Reflection about {$concern}",
            'action_plan' => ['step'],
            'follow_up_suggestion' => "Follow up on {$concern}",
        ]);

        return $session;
    }

    public function test_context_lists_newest_completed_summaries_up_to_the_limit(): void
    {
        config(['innerspace.memory.max_sessions' => 2]);
        $user = User::factory()->create();
        $this->completed($user, 'oldest worry', '2026-01-01 10:00:00');
        $this->completed($user, 'middle worry', '2026-02-01 10:00:00');
        $this->completed($user, 'newest worry', '2026-03-01 10:00:00');

        $context = app(SessionMemory::class)->contextFor($user);

        $this->assertStringContainsString('newest worry', $context);
        $this->assertStringContainsString('middle worry', $context);
        $this->assertStringNotContainsString('oldest worry', $context);
        $this->assertLessThan(strpos($context, 'middle worry'), strpos($context, 'newest worry'));
    }

    public function test_context_skips_flagged_sessions_other_users_and_the_current_session(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->completed($user, 'flagged worry', '2026-01-01 10:00:00', 'flagged');
        $this->completed($other, 'someone elses worry', '2026-01-02 10:00:00');
        $current = $this->completed($user, 'current worry', '2026-01-03 10:00:00');

        $this->assertNull(app(SessionMemory::class)->contextFor($user, $current->id));
    }

    public function test_context_is_null_when_user_turned_memory_off_or_has_no_history(): void
    {
        $user = User::factory()->create();
        $this->assertNull(app(SessionMemory::class)->contextFor($user));

        $this->completed($user, 'a worry', '2026-01-01 10:00:00');
        $user->forceFill(['memory_enabled' => false])->save();
        $this->assertNull(app(SessionMemory::class)->contextFor($user->fresh()));
    }

    public function test_chat_sends_memory_in_system_prompt_only_when_enabled(): void
    {
        $this->useOpenAiKey();
        $fake = fn () => OpenAI::fake([CreateResponse::fake(['choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => 'ok'], 'finish_reason' => 'stop']]])]);
        $user = User::factory()->create();
        $this->completed($user, 'job pressure', '2026-01-01 10:00:00');

        $fake();
        $session = $this->makeSession($user);
        $this->actingAs($user)->postJson('/api/ai/chat', ['session_id' => $session->id, 'content' => 'hello'])->assertOk();
        OpenAI::assertSent(Chat::class, fn (string $m, array $p) => str_contains($p['messages'][0]['content'], 'job pressure')
            && str_contains($p['messages'][0]['content'], 'InnerSpace Global'));

        $user->forceFill(['memory_enabled' => false])->save();
        $fake();
        $session2 = $this->makeSession($user);
        $this->actingAs($user->fresh())->postJson('/api/ai/chat', ['session_id' => $session2->id, 'content' => 'hello'])->assertOk();
        OpenAI::assertSent(Chat::class, fn (string $m, array $p) => ! str_contains($p['messages'][0]['content'], 'job pressure'));
    }

    /** Blade's @js escapes quotes as " so the JSON is safe inside an HTML attribute. */
    private function escapedJson(string $key, string $value): string
    {
        return '\\u0022'.$key.'\\u0022:'.$value;
    }

    public function test_settings_page_renders_the_toggle_with_current_state(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/settings')->assertOk()->assertSee('Remember my earlier sessions')->assertSee($this->escapedJson('memory_enabled', 'true'), false);

        $user->forceFill(['memory_enabled' => false])->save();
        $this->actingAs($user->fresh())->get('/settings')->assertOk()->assertSee($this->escapedJson('memory_enabled', 'false'), false);
    }

    public function test_memory_toggle_is_saved_through_profile_api(): void
    {
        $user = User::factory()->create();
        $this->assertTrue($user->fresh()->memory_enabled);

        $this->actingAs($user)->patchJson('/api/me', ['memory_enabled' => false])
            ->assertOk()->assertJsonPath('user.memory_enabled', false);
        $this->assertFalse($user->fresh()->memory_enabled);

        $this->actingAs($user)->patchJson('/api/me', ['memory_enabled' => 'banana'])->assertStatus(422);
    }
}
