<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\Plan;
use App\Models\User;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPlansTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'boss@example.com']);
    }

    private function payload(array $over = []): array
    {
        return $over + ['key' => 'text_mega', 'name' => 'Text Mega', 'price_rupees' => '499', 'kind' => 'text', 'limit' => 60, 'sort_order' => 9];
    }

    public function test_index_lists_plans_with_status(): void
    {
        Plan::where('key', 'voice_deep')->update(['is_active' => false]);
        $user = User::factory()->create();
        $this->makeSession($user, 'text_deep');

        $this->actingAs($this->admin())->get('/admin/plans')
            ->assertOk()->assertSee('Text Quick')->assertSee('Voice Deep')->assertSee('Archived')->assertSee('₹199');
    }

    public function test_create_text_plan(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/plans', $this->payload())->assertRedirect('/admin/plans');

        $plan = Plan::where('key', 'text_mega')->firstOrFail();
        $this->assertSame(49900, $plan->price_paise);
        $this->assertSame(60, $plan->message_limit);
        $this->assertSame(0, $plan->voice_turn_limit);
        $this->assertTrue($plan->is_active);
        $this->assertSame(49900, Plans::pricePaise('text_mega'));
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'plan.created', 'user_id' => $admin->id]);
    }

    public function test_create_voice_plan_sets_voice_limit_only(): void
    {
        $this->actingAs($this->admin())->post('/admin/plans', $this->payload(['key' => 'voice_mega', 'kind' => 'voice', 'limit' => 30]))->assertRedirect();

        $plan = Plan::where('key', 'voice_mega')->firstOrFail();
        $this->assertSame(30, $plan->voice_turn_limit);
        $this->assertSame(0, $plan->message_limit);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $admin = $this->admin();
        $cases = [
            ['key' => 'text_quick'],            // duplicate
            ['key' => 'Bad Key!'],              // characters
            ['key' => 'ab'],                    // too short
            ['price_rupees' => '0.50'],         // below Rs 1
            ['price_rupees' => 'abc'],
            ['price_rupees' => '10.123'],
            ['kind' => 'both'],
            ['limit' => 0],
            ['limit' => 501],
            ['name' => ''],
        ];
        foreach ($cases as $bad) {
            $this->actingAs($admin)->post('/admin/plans', $this->payload($bad))->assertSessionHasErrors();
        }
        $this->assertSame(4, Plan::count());
    }

    public function test_update_changes_price_and_audits_old_and_new(): void
    {
        $admin = $this->admin();
        $plan = Plan::where('key', 'text_quick')->firstOrFail();

        $this->actingAs($admin)->put("/admin/plans/{$plan->id}", ['name' => 'Text Quick', 'price_rupees' => '75.50', 'kind' => 'text', 'limit' => 12, 'sort_order' => 1])
            ->assertRedirect('/admin/plans');

        $plan->refresh();
        $this->assertSame(7550, $plan->price_paise);
        $this->assertSame(12, $plan->message_limit);
        $log = AdminAuditLog::where('action', 'plan.updated')->firstOrFail();
        $this->assertSame([5000, 7550], $log->meta['changes']['price_paise']);
        $this->assertSame(7550, Plans::pricePaise('text_quick')); // catalog flushed
    }

    public function test_key_cannot_be_changed_and_kind_switch_zeroes_other_limit(): void
    {
        $plan = Plan::where('key', 'text_quick')->firstOrFail();

        $this->actingAs($this->admin())->put("/admin/plans/{$plan->id}", ['key' => 'hacked', 'name' => 'Now Voice', 'price_rupees' => '50', 'kind' => 'voice', 'limit' => 4, 'sort_order' => 1]);

        $plan->refresh();
        $this->assertSame('text_quick', $plan->key);
        $this->assertSame(4, $plan->voice_turn_limit);
        $this->assertSame(0, $plan->message_limit);
    }

    public function test_only_one_plan_is_popular(): void
    {
        $admin = $this->admin();
        $voice = Plan::where('key', 'voice_quick')->firstOrFail();

        $this->actingAs($admin)->put("/admin/plans/{$voice->id}", ['name' => 'Voice Quick', 'price_rupees' => '299', 'kind' => 'voice', 'limit' => 5, 'sort_order' => 3, 'is_popular' => '1']);

        $this->assertSame(1, Plan::where('is_popular', true)->count());
        $this->assertTrue($voice->fresh()->is_popular);
        $this->assertSame('voice_quick', Plans::popularKey());
    }

    public function test_archive_restore_and_popular_clears(): void
    {
        $admin = $this->admin();
        $popular = Plan::where('key', 'text_deep')->firstOrFail();

        $this->actingAs($admin)->post("/admin/plans/{$popular->id}/archive")->assertRedirect('/admin/plans');
        $this->assertFalse($popular->fresh()->is_active);
        $this->assertFalse($popular->fresh()->is_popular);
        $this->assertNull(Plans::find('text_deep'));
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'plan.archived']);

        $this->actingAs($admin)->post("/admin/plans/{$popular->id}/restore")->assertRedirect('/admin/plans');
        $this->assertTrue($popular->fresh()->is_active);
        $this->assertNotNull(Plans::find('text_deep'));
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'plan.restored']);
    }

    public function test_last_active_plan_cannot_be_archived(): void
    {
        $admin = $this->admin();
        Plan::whereIn('key', ['text_quick', 'text_deep', 'voice_quick'])->update(['is_active' => false]);
        $last = Plan::where('key', 'voice_deep')->firstOrFail();

        $this->actingAs($admin)->post("/admin/plans/{$last->id}/archive")->assertSessionHasErrors();
        $this->assertTrue($last->fresh()->is_active);
    }

    public function test_requires_plans_manage_permission(): void
    {
        config(['innerspace.admin_emails' => []]);
        $role = AdminRole::create(['name' => 'Viewer', 'slug' => 'viewer', 'permissions' => ['users.view']]);
        $staff = User::factory()->create(['role_id' => $role->id]);
        $plan = Plan::first();

        $this->actingAs($staff)->get('/admin/plans')->assertStatus(403);
        $this->actingAs($staff)->post('/admin/plans', $this->payload())->assertStatus(403);
        $this->actingAs($staff)->post("/admin/plans/{$plan->id}/archive")->assertStatus(403);
    }

    public function test_plan_names_are_escaped(): void
    {
        Plan::create(['key' => 'xss_plan', 'name' => '<script>alert(1)</script>', 'price_paise' => 10000, 'message_limit' => 5, 'sort_order' => 9]);

        $this->actingAs($this->admin())->get('/admin/plans')
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_plans_appear_in_sidebar_for_plan_managers(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertSee('Plans');
    }
}
