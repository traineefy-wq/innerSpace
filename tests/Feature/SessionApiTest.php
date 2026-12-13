<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_snapshots_plan_and_stores_mood_id(): void
    {
        $user = User::factory()->create();
        $mood = $user->moodCheckins()->create(['mood_score' => 6, 'emotions' => ['Calm'], 'is_safe_now' => true]);

        $res = $this->actingAs($user)->postJson('/api/sessions', ['session_type' => 'text_deep', 'mood_checkin_id' => $mood->id])->assertCreated();
        $res->assertJson(['status' => 'created', 'price' => 19900, 'message_limit' => 25, 'voice_turn_limit' => 0, 'mood_checkin_id' => $mood->id]);
    }

    public function test_create_rejects_bad_type_and_foreign_mood(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $foreign = $other->moodCheckins()->create(['mood_score' => 6, 'emotions' => ['Calm'], 'is_safe_now' => true]);

        $this->actingAs($user)->postJson('/api/sessions', ['session_type' => 'free'])->assertStatus(422);
        $this->actingAs($user)->postJson('/api/sessions', ['session_type' => 'text_quick', 'mood_checkin_id' => $foreign->id])->assertStatus(422);
    }

    public function test_other_users_session_is_404(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $session = $this->makeSession($owner);

        $this->actingAs($intruder)->getJson("/api/sessions/{$session->id}")->assertStatus(404)->assertJson(['error' => 'Session not found']);
        $this->actingAs($intruder)->postJson("/api/sessions/{$session->id}/end")->assertStatus(404);
        $this->actingAs($intruder)->get("/session/{$session->id}")->assertStatus(404);
        $this->actingAs($intruder)->get("/summary/{$session->id}")->assertStatus(404);
    }

    public function test_show_activates_created_session_and_returns_messages(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user);

        $res = $this->actingAs($user)->getJson("/api/sessions/{$session->id}")->assertOk();
        $res->assertJsonPath('session.status', 'active')->assertJsonPath('messages', []);
        $this->assertNotNull($session->fresh()->started_at);
    }

    public function test_index_embeds_summaries_newest_first(): void
    {
        $user = User::factory()->create();
        $old = $this->makeSession($user, 'text_quick', ['created_at' => now()->subDay()]);
        $new = $this->makeSession($user, 'text_deep');
        $new->summary()->create(['user_id' => $user->id, 'main_concern' => 'x', 'key_reflection' => 'y', 'action_plan' => ['a']]);

        $res = $this->actingAs($user)->getJson('/api/sessions')->assertOk();
        $this->assertSame($new->id, $res->json('0.id'));
        $this->assertCount(1, $res->json('0.session_summaries'));
        $this->assertSame([], $res->json('1.session_summaries'));
    }

    public function test_end_creates_summary_once_and_completes(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_quick', ['status' => 'active']);
        $session->messages()->create(['user_id' => $user->id, 'role' => 'user', 'content' => 'hello', 'input_type' => 'text']);

        $res = $this->actingAs($user)->postJson("/api/sessions/{$session->id}/end")->assertOk();
        $res->assertJsonPath('summary.session_id', $session->id)->assertJsonPath('summary.main_concern', 'Emotional reflection and stress support');
        $this->assertCount(3, $res->json('summary.action_plan'));

        $session->refresh();
        $this->assertSame('completed', $session->status);
        $this->assertNotNull($session->ended_at);
        $this->assertNotNull($session->started_at);

        $this->actingAs($user)->postJson("/api/sessions/{$session->id}/end")->assertOk();
        $this->assertSame(1, $session->summary()->count());
    }

    public function test_ending_a_flagged_session_keeps_it_flagged(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_quick', ['status' => 'flagged']);
        $this->actingAs($user)->postJson("/api/sessions/{$session->id}/end")->assertOk();
        $this->assertSame('flagged', $session->fresh()->status);
        $this->assertNotNull($session->fresh()->ended_at);
    }

    public function test_page_rendering_for_authenticated_user(): void
    {
        $user = User::factory()->create(['name' => 'Aarav Mehta']);
        $session = $this->makeSession($user);
        $user->moodCheckins()->create(['mood_score' => 6, 'emotions' => ['Calm', 'Hopeful'], 'is_safe_now' => true]);

        foreach (['/dashboard', '/mood', '/pricing', '/history', '/insights', '/journal', '/settings', '/help', "/session/{$session->id}", "/summary/{$session->id}"] as $path) {
            $this->actingAs($user)->get($path)->assertOk();
        }
        $this->actingAs($user)->get('/dashboard')->assertSee('Welcome back to your calm space')->assertSee('Aarav');
        $this->actingAs($user)->get('/insights')->assertSee('6.0');
    }

    public function test_dashboard_first_visit_copy(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertSee('Welcome to your calm space')->assertDontSee('Welcome back');
    }
}
