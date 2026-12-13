<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuditTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'boss@example.com']);
    }

    public function test_staff_login_is_audited_but_normal_login_is_not(): void
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);
        User::factory()->create(['email' => 'boss@example.com', 'password' => 'Secret@1234']);
        User::factory()->create(['email' => 'plain@example.com', 'password' => 'Secret@1234']);

        $this->post('/auth/login', ['email' => 'plain@example.com', 'password' => 'Secret@1234']);
        $this->assertSame(0, AdminAuditLog::where('action', 'admin.login')->count());

        auth()->logout();
        $this->post('/auth/login', ['email' => 'boss@example.com', 'password' => 'Secret@1234']);
        $this->assertSame(1, AdminAuditLog::where('action', 'admin.login')->count());
    }

    public function test_filters_by_action_actor_and_dates(): void
    {
        $admin = $this->admin();
        $other = User::factory()->create(['email' => 'other@example.com']);
        AdminAuditLog::create(['user_id' => $admin->id, 'action' => 'role.created', 'summary' => 'SUMMARY_ROLE_CREATED']);
        AdminAuditLog::create(['user_id' => $other->id, 'action' => 'staff.removed', 'summary' => 'SUMMARY_STAFF_REMOVED']);
        $old = AdminAuditLog::create(['user_id' => $admin->id, 'action' => 'role.deleted', 'summary' => 'SUMMARY_OLD']);
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        $this->actingAs($admin)->get('/admin/audit?action=role.created')
            ->assertSee('SUMMARY_ROLE_CREATED')->assertDontSee('SUMMARY_STAFF_REMOVED');
        $this->actingAs($admin)->get('/admin/audit?actor=other@')
            ->assertSee('SUMMARY_STAFF_REMOVED')->assertDontSee('SUMMARY_ROLE_CREATED');
        $this->actingAs($admin)->get('/admin/audit?from='.now()->subDays(2)->toDateString())
            ->assertSee('SUMMARY_ROLE_CREATED')->assertDontSee('SUMMARY_OLD');
        $this->actingAs($admin)->get('/admin/audit?from='.now()->subDays(12)->toDateString().'&to='.now()->subDays(8)->toDateString())
            ->assertSee('SUMMARY_OLD')->assertDontSee('SUMMARY_ROLE_CREATED');
    }

    public function test_requires_audit_view_permission(): void
    {
        config(['innerspace.admin_emails' => []]);
        $role = AdminRole::create(['name' => 'Viewer', 'slug' => 'viewer', 'permissions' => ['users.view']]);
        $staff = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($staff)->get('/admin/audit')->assertStatus(403);
    }

    public function test_summary_is_escaped(): void
    {
        $admin = $this->admin();
        AdminAuditLog::record('role.created', '<script>alert(1)</script>');

        $this->actingAs($admin)->get('/admin/audit')
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }
}
