<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use App\Services\PlanCatalog;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_table_is_seeded_from_config(): void
    {
        $this->assertSame(array_keys(config('innerspace.plans')), array_keys(Plans::all()));
        $this->assertSame(19900, Plans::pricePaise('text_deep'));
        $this->assertSame('text_deep', Plans::popularKey());
        $this->assertSame(4, Plan::count());
    }

    public function test_sort_order_is_respected(): void
    {
        Plan::where('key', 'voice_deep')->update(['sort_order' => 0]);
        Plan::where('key', 'text_quick')->update(['sort_order' => 50]);

        $keys = array_keys(Plans::all());
        $this->assertSame('voice_deep', $keys[0]);
        $this->assertSame('text_quick', end($keys));
    }

    public function test_archived_plan_is_hidden_but_still_named(): void
    {
        Plan::where('key', 'voice_quick')->update(['is_active' => false]);
        app(PlanCatalog::class)->flush();

        $this->assertArrayNotHasKey('voice_quick', Plans::all());
        $this->assertNotContains('voice_quick', Plans::keys());
        $this->assertNull(Plans::find('voice_quick'));
        $this->assertNull(Plans::pricePaise('voice_quick'));
        $this->assertSame(29900, Plans::findAny('voice_quick')['price_paise']);
        $this->assertSame('Voice Quick', Plans::name('voice_quick'));
        $this->assertContains('voice_quick', Plans::allKeys());
        $this->assertSame('ghost_plan', Plans::name('ghost_plan'));
    }

    public function test_empty_table_falls_back_to_config(): void
    {
        Plan::query()->delete();
        app(PlanCatalog::class)->flush();

        $this->assertSame(array_keys(config('innerspace.plans')), array_keys(Plans::all()));
        $this->assertSame('text_deep', Plans::popularKey());
        $this->get('/pricing')->assertRedirect(); // guests are sent to login, no crash
        $this->get('/')->assertOk()->assertSee('Text Deep');
        $this->get('/terms')->assertOk()->assertSee('Rs. 199');
    }

    public function test_popular_only_counts_when_active(): void
    {
        Plan::where('key', 'text_deep')->update(['is_active' => false]);
        app(PlanCatalog::class)->flush();

        $this->assertNull(Plans::popularKey());
    }

    public function test_session_creation_with_archived_plan_is_rejected(): void
    {
        Plan::where('key', 'text_quick')->update(['is_active' => false]);
        app(PlanCatalog::class)->flush();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/sessions', ['session_type' => 'text_quick'])->assertStatus(422);
        $this->actingAs($user)->postJson('/api/sessions', ['session_type' => 'text_deep'])->assertStatus(201);
    }

    public function test_new_plan_key_can_be_used_for_a_session(): void
    {
        Plan::create(['key' => 'text_mega', 'name' => 'Text Mega', 'price_paise' => 49900, 'message_limit' => 60, 'voice_turn_limit' => 0, 'sort_order' => 9]);
        app(PlanCatalog::class)->flush();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/sessions', ['session_type' => 'text_mega'])
            ->assertStatus(201)->assertJson(['session_type' => 'text_mega', 'price' => 49900, 'message_limit' => 60]);
    }

    public function test_pricing_page_lists_active_plans_with_popular_badge(): void
    {
        Plan::where('key', 'voice_deep')->update(['is_active' => false]);
        app(PlanCatalog::class)->flush();

        $this->actingAs(User::factory()->create())->get('/pricing')
            ->assertOk()->assertSee('Text Deep')->assertSee('Most popular')->assertDontSee('Voice Deep');
    }

    public function test_landing_handles_plans_without_hardcoded_copy(): void
    {
        Plan::create(['key' => 'voice_mega', 'name' => 'Voice Mega', 'price_paise' => 49900, 'message_limit' => 0, 'voice_turn_limit' => 30, 'sort_order' => 9]);
        app(PlanCatalog::class)->flush();

        $this->get('/')->assertOk()->assertSee('Voice Mega')->assertSee('30 voice-turn');
    }
}
