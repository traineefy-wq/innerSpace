<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSubscriptionPlansTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'boss@example.com']);
    }

    private function payload(array $over = []): array
    {
        return $over + ['name' => 'Yearly Max', 'price_rupees' => '2999', 'features' => "Unlimited chat\nPriority support", 'sort_order' => 9, 'is_active' => 1];
    }

    public function test_migration_seeds_config_cards(): void
    {
        $this->assertSame(3, SubscriptionPlan::count());
        $this->assertSame(49900, SubscriptionPlan::where('name', 'Monthly Lite')->value('price_paise'));
        $this->assertSame(159900, SubscriptionPlan::where('name', 'Monthly Premium')->value('price_paise'));
        $this->assertTrue(SubscriptionPlan::where('name', 'Monthly Plus')->value('is_recommended'));
    }

    public function test_pricing_page_shows_active_cards_in_order_with_recommended(): void
    {
        SubscriptionPlan::query()->delete();
        SubscriptionPlan::create(['name' => 'Second Card', 'price_paise' => 70000, 'features' => ['B'], 'sort_order' => 2, 'is_active' => true, 'is_recommended' => true]);
        SubscriptionPlan::create(['name' => 'First Card', 'price_paise' => 30000, 'features' => ['A'], 'sort_order' => 1, 'is_active' => true, 'is_recommended' => false]);
        SubscriptionPlan::create(['name' => 'Hidden Card', 'price_paise' => 10000, 'features' => ['C'], 'sort_order' => 3, 'is_active' => false, 'is_recommended' => false]);

        $this->actingAs(User::factory()->create())->get('/pricing')
            ->assertOk()->assertSeeInOrder(['First Card', 'Second Card'])->assertDontSee('Hidden Card')
            ->assertSee('₹700')->assertSee('Recommended');
    }

    public function test_empty_table_falls_back_to_config_cards(): void
    {
        SubscriptionPlan::query()->delete();

        $this->actingAs(User::factory()->create())->get('/pricing')->assertOk()->assertSee('Monthly Lite')->assertSee('Monthly Premium');
    }

    public function test_create_update_delete_with_audit(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/subscription-plans', $this->payload())->assertRedirect('/admin/subscription-plans');
        $plan = SubscriptionPlan::where('name', 'Yearly Max')->firstOrFail();
        $this->assertSame(299900, $plan->price_paise);
        $this->assertSame(['Unlimited chat', 'Priority support'], $plan->features);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'subscription_plan.created']);

        $this->actingAs($admin)->put("/admin/subscription-plans/{$plan->id}", $this->payload(['price_rupees' => '1999']))->assertRedirect('/admin/subscription-plans');
        $log = AdminAuditLog::where('action', 'subscription_plan.updated')->firstOrFail();
        $this->assertSame([299900, 199900], $log->meta['changes']['price_paise']);

        $this->actingAs($admin)->delete("/admin/subscription-plans/{$plan->id}")->assertRedirect('/admin/subscription-plans');
        $this->assertModelMissing($plan);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'subscription_plan.deleted']);
    }

    public function test_only_one_recommended(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/subscription-plans', $this->payload(['is_recommended' => 1]))->assertRedirect();

        $this->assertSame(1, SubscriptionPlan::where('is_recommended', true)->count());
        $this->assertTrue(SubscriptionPlan::where('name', 'Yearly Max')->value('is_recommended'));
    }

    public function test_feature_markup_is_escaped_on_pricing_page(): void
    {
        SubscriptionPlan::create(['name' => 'Xss', 'price_paise' => 10000, 'features' => ['<script>alert(1)</script>'], 'sort_order' => 50, 'is_active' => true, 'is_recommended' => false]);

        $this->actingAs(User::factory()->create())->get('/pricing')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_validation(): void
    {
        $admin = $this->admin();
        $cases = [
            'no features' => ['features' => ''],
            'blank lines only' => ['features' => "\n  \n"],
            'nine features' => ['features' => implode("\n", range(1, 9))],
            'long line' => ['features' => str_repeat('x', 101)],
            'price under 1' => ['price_rupees' => '0.5'],
            'bad price' => ['price_rupees' => 'abc'],
            'empty name' => ['name' => ''],
        ];
        foreach ($cases as $over) {
            $this->actingAs($admin)->post('/admin/subscription-plans', $this->payload($over))->assertSessionHasErrors(array_keys($over));
        }
        $this->assertSame(3, SubscriptionPlan::count());
    }

    public function test_requires_plans_manage_permission(): void
    {
        $role = AdminRole::create(['name' => 'Viewer', 'slug' => 'viewer', 'permissions' => ['users.view']]);
        $staff = User::factory()->create();
        $staff->forceFill(['role_id' => $role->id])->save();

        $this->actingAs($staff)->get('/admin/subscription-plans')->assertForbidden();
        $this->actingAs($staff)->post('/admin/subscription-plans', $this->payload())->assertForbidden();
    }

    public function test_index_lists_cards_and_nav(): void
    {
        $this->actingAs($this->admin())->get('/admin/subscription-plans')->assertOk()->assertSee('Monthly Plus')->assertSee('Recommended')->assertSee('Subscriptions');
    }
}
