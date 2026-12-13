<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'Boss@Example.com']);
    }

    public function test_non_admin_gets_403_json_and_redirect(): void
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/admin/stats')->assertStatus(403)->assertJson(['code' => 'ADMIN_REQUIRED']);
        $this->actingAs($user)->get('/admin')->assertRedirect('/admin-access-denied');
        $this->actingAs($user)->get('/admin-access-denied')->assertOk()->assertSee('Admin access required');
    }

    public function test_guest_is_sent_to_login_with_next(): void
    {
        $this->get('/admin')->assertRedirect('/auth?mode=login&next=/admin');
        $this->getJson('/api/admin/stats')->assertStatus(401);
    }

    public function test_admin_stats_count_paid_revenue_only(): void
    {
        $admin = $this->admin();
        $u = User::factory()->create();
        $s = $this->makeSession($u);
        $u->payments()->create(['session_id' => $s->id, 'razorpay_order_id' => 'o1', 'amount' => 19900, 'currency' => 'INR', 'status' => 'paid']);
        $u->payments()->create(['razorpay_order_id' => 'o2', 'amount' => 5000, 'currency' => 'INR', 'status' => 'created']);
        $s->safetyFlags()->create(['user_id' => $u->id, 'risk_type' => 'self_harm', 'risk_level' => 'high', 'trigger_text' => 'x', 'action_taken' => 'crisis_message']);

        $this->actingAs($admin)->getJson('/api/admin/stats')->assertOk()->assertExactJson(['users' => 2, 'sessions' => 1, 'revenue' => 19900, 'flags' => 1]);
        foreach (['users', 'sessions', 'payments', 'safety-flags'] as $list) {
            $this->actingAs($admin)->getJson("/api/admin/{$list}")->assertOk();
        }
        $this->actingAs($admin)->getJson('/api/admin/users')->assertJsonMissing(['password']);
    }

    public function test_admin_page_shows_safety_queue(): void
    {
        $admin = $this->admin();
        $u = User::factory()->create();
        $s = $this->makeSession($u);
        $s->safetyFlags()->create(['user_id' => $u->id, 'risk_type' => 'self_harm', 'risk_level' => 'high', 'trigger_text' => 'trigger words here', 'action_taken' => null]);

        $this->actingAs($admin)->get('/admin/safety')->assertOk()->assertSee('Safety queue')->assertSee('trigger words here')->assertSee('Safety response shown');
    }
}
