<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoodAndConsentTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_checkin_is_created(): void
    {
        $user = User::factory()->create();
        $res = $this->actingAs($user)->postJson('/api/mood-checkin', ['mood_score' => 7, 'emotions' => ['Stressed'], 'is_safe_now' => true])
            ->assertCreated();
        $this->assertNotEmpty($res->json('id'));
        $this->assertSame(1, $user->moodCheckins()->count());
        $this->actingAs($user)->getJson('/api/mood-checkin')->assertOk()->assertJsonCount(1);
    }

    public function test_invalid_checkins_are_422(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/mood-checkin', ['mood_score' => 11, 'emotions' => ['Stressed'], 'is_safe_now' => true])
            ->assertStatus(422)->assertJson(['code' => 'VALIDATION_ERROR']);
        $this->actingAs($user)->postJson('/api/mood-checkin', ['mood_score' => 5, 'emotions' => [], 'is_safe_now' => true])->assertStatus(422);
        $this->actingAs($user)->postJson('/api/mood-checkin', ['mood_score' => 5, 'emotions' => ['Nope'], 'is_safe_now' => true])->assertStatus(422);
    }

    public function test_unsafe_now_returns_112_message_and_saves_nothing(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/mood-checkin', ['mood_score' => 3, 'emotions' => ['Sad'], 'is_safe_now' => false])
            ->assertStatus(400)
            ->assertJson(['code' => 'UNSAFE_NOW', 'error' => 'Please contact emergency services or a trusted person now. In India call 112.']);
        $this->assertSame(0, $user->moodCheckins()->count());
    }

    public function test_consent_batch_inserts_rows(): void
    {
        $user = User::factory()->create();
        $types = ['disclaimer_consent', 'emergency_consent', 'privacy_data_consent', 'terms_privacy_consent'];
        $this->actingAs($user)->postJson('/api/consent', ['consent_types' => $types])->assertCreated()->assertJsonCount(4);
        $this->assertSame(4, $user->consents()->count());
        $this->assertNotNull($user->consents()->first()->ip_address);
    }

    public function test_consent_single_type_and_empty_payload(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/consent', ['consent_type' => 'privacy'])->assertCreated()->assertJsonCount(1);
        $this->actingAs($user)->postJson('/api/consent', [])->assertStatus(422);
        $this->actingAs($user)->postJson('/api/consent', ['consent_types' => ['bogus']])->assertStatus(422);
    }

    public function test_profile_get_and_patch_use_full_name_contract(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);
        $this->actingAs($user)->getJson('/api/me')->assertOk()->assertJsonPath('user.full_name', 'Old Name');
        $this->actingAs($user)->patchJson('/api/me', ['full_name' => 'New Name', 'country' => 'India'])
            ->assertOk()->assertJsonPath('user.full_name', 'New Name')->assertJsonPath('user.country', 'India');
        $this->actingAs($user)->patchJson('/api/me', ['country' => str_repeat('x', 81)])->assertStatus(422);
    }

    public function test_safety_check_is_public(): void
    {
        $this->postJson('/api/ai/safety-check', ['text' => 'I want to end my life'])->assertOk()->assertJson(['isCrisis' => true, 'riskLevel' => 'high']);
        $this->postJson('/api/ai/safety-check', ['text' => 'fine day'])->assertOk()->assertJson(['isCrisis' => false]);
    }
}
