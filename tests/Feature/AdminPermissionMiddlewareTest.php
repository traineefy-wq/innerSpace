<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $permissions): User
    {
        $role = AdminRole::create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'permissions' => $permissions]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_role_user_is_limited_to_granted_endpoints(): void
    {
        config(['innerspace.admin_emails' => []]);
        $user = $this->staff(['users.view']);

        $this->actingAs($user)->getJson('/api/admin/users')->assertOk();
        $this->actingAs($user)->getJson('/api/admin/payments')->assertStatus(403)->assertJson(['code' => 'PERMISSION_DENIED']);
        $this->actingAs($user)->getJson('/api/admin/stats')->assertStatus(403)->assertJson(['code' => 'PERMISSION_DENIED']);
    }

    public function test_allow_listed_admin_reaches_every_endpoint(): void
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);
        $admin = User::factory()->create(['email' => 'boss@example.com']);

        foreach (['stats', 'users', 'sessions', 'payments', 'safety-flags'] as $endpoint) {
            $this->actingAs($admin)->getJson("/api/admin/{$endpoint}")->assertOk();
        }
    }

    public function test_non_staff_and_guests_keep_existing_errors(): void
    {
        config(['innerspace.admin_emails' => []]);
        $plain = User::factory()->create();

        $this->actingAs($plain)->getJson('/api/admin/users')->assertStatus(403)->assertJson(['code' => 'ADMIN_REQUIRED']);
        auth()->logout();
        $this->getJson('/api/admin/users')->assertStatus(401);
    }
}
