<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\User;
use App\Services\AdminAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'boss@example.com']);
    }

    private function staff(array $permissions): User
    {
        config(['innerspace.admin_emails' => []]);
        $role = AdminRole::create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'permissions' => $permissions]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_series_are_zero_filled_and_ordered(): void
    {
        $u = User::factory()->create();
        $u->payments()->create(['razorpay_order_id' => 'o1', 'amount' => 19900, 'currency' => 'INR', 'status' => 'paid']);
        $u->payments()->create(['razorpay_order_id' => 'o2', 'amount' => 5000, 'currency' => 'INR', 'status' => 'created']);

        $revenue = (new AdminAnalytics)->revenuePerDay();
        $signups = (new AdminAnalytics)->signupsPerDay();

        $this->assertCount(30, $revenue);
        $this->assertSame(now()->toDateString(), end($revenue)['date']);
        $this->assertSame(19900, end($revenue)['value']);
        $this->assertSame(0, $revenue[0]['value']);
        $this->assertSame(1, end($signups)['value']);
        $this->assertTrue($revenue[0]['date'] < end($revenue)['date']);
    }

    public function test_sessions_by_type_has_all_four_keys(): void
    {
        $u = User::factory()->create();
        $this->makeSession($u, 'text_deep');

        $byType = (new AdminAnalytics)->sessionsByType();

        $this->assertSame(['text_quick', 'text_deep', 'voice_quick', 'voice_deep'], array_keys($byType));
        $this->assertSame(1, $byType['text_deep']);
        $this->assertSame(0, $byType['voice_deep']);
    }

    public function test_dashboard_renders_on_empty_database(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('Total users')->assertSee('Dashboard');
    }

    public function test_dashboard_hides_revenue_without_payments_permission(): void
    {
        $this->actingAs($this->staff(['dashboard.view']))->get('/admin')
            ->assertOk()->assertSee('Total users')->assertDontSee('Revenue');
    }

    public function test_staff_without_dashboard_permission_is_redirected_to_first_section(): void
    {
        $this->actingAs($this->staff(['users.view']))->get('/admin')->assertRedirect('/admin/users');
    }

    public function test_role_with_no_sections_gets_denied_view(): void
    {
        $this->actingAs($this->staff([]))->get('/admin')->assertStatus(403)->assertSee('Admin access required');
    }
}
