<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRecordsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'boss@example.com', 'name' => 'Boss Person']);
    }

    public function test_safety_page_shows_trigger_text_and_default_action(): void
    {
        $u = User::factory()->create();
        $s = $this->makeSession($u);
        $s->safetyFlags()->create(['user_id' => $u->id, 'risk_type' => 'self_harm', 'risk_level' => 'high', 'trigger_text' => 'trigger words here', 'action_taken' => null]);

        $this->actingAs($this->admin())->get('/admin/safety')
            ->assertOk()->assertSee('Safety queue')->assertSee('trigger words here')->assertSee('Safety response shown');
    }

    public function test_safety_risk_filter(): void
    {
        $u = User::factory()->create();
        $s = $this->makeSession($u);
        $s->safetyFlags()->create(['user_id' => $u->id, 'risk_type' => 'self_harm', 'risk_level' => 'high', 'trigger_text' => 'HIGHTEXT']);
        $s->safetyFlags()->create(['user_id' => $u->id, 'risk_type' => 'medication', 'risk_level' => 'medium', 'trigger_text' => 'MEDTEXT']);

        $this->actingAs($this->admin())->get('/admin/safety?risk=medium')
            ->assertSee('MEDTEXT')->assertDontSee('HIGHTEXT');
    }

    public function test_users_search_filters_by_name_or_email(): void
    {
        User::factory()->create(['name' => 'Annabel Lee', 'email' => 'anna@example.com']);
        User::factory()->create(['name' => 'Zed Zebra', 'email' => 'zed@example.com']);

        $this->actingAs($this->admin())->get('/admin/users?q=ann')
            ->assertSee('Annabel Lee')->assertDontSee('Zed Zebra');
    }

    public function test_search_treats_percent_and_underscore_literally(): void
    {
        User::factory()->create(['name' => '50% Done', 'email' => 'pct@example.com']);
        User::factory()->create(['name' => 'Plain Name', 'email' => 'plain@example.com']);

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/users?q=%25')
            ->assertSee('50% Done')->assertDontSee('Plain Name');
        $this->actingAs($admin)->get('/admin/users?q=_')
            ->assertDontSee('Plain Name');
    }

    public function test_payments_status_filter(): void
    {
        $u = User::factory()->create();
        $u->payments()->create(['razorpay_order_id' => 'order_PAIDONE', 'amount' => 19900, 'currency' => 'INR', 'status' => 'paid']);
        $u->payments()->create(['razorpay_order_id' => 'order_MADEONE', 'amount' => 5000, 'currency' => 'INR', 'status' => 'created']);

        $this->actingAs($this->admin())->get('/admin/payments?status=paid')
            ->assertSee('order_PAIDONE')->assertDontSee('order_MADEONE');
    }

    public function test_pagination_and_out_of_range_page(): void
    {
        User::factory()->count(26)->create();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/users?page=2')->assertOk();
        $this->actingAs($admin)->get('/admin/users?page=99')->assertOk()->assertSee('No users found');
    }

    public function test_sessions_page_lists_sessions(): void
    {
        $u = User::factory()->create(['email' => 'sess@example.com']);
        $this->makeSession($u, 'voice_deep');

        $this->actingAs($this->admin())->get('/admin/sessions')->assertOk()->assertSee('Voice Deep')->assertSee('sess@example.com');
    }

    public function test_permission_gates_each_records_page(): void
    {
        config(['innerspace.admin_emails' => []]);
        $role = AdminRole::create(['name' => 'Viewer', 'slug' => 'viewer', 'permissions' => ['users.view']]);
        $staff = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($staff)->get('/admin/users')->assertOk();
        $this->actingAs($staff)->get('/admin/payments')->assertStatus(403);
        $this->actingAs($staff)->get('/admin/safety')->assertStatus(403);
    }

    public function test_user_names_are_escaped(): void
    {
        User::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($this->admin())->get('/admin/users')
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }
}
