<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRolesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'boss@example.com']);
    }

    public function test_create_role_stores_slug_and_audit_row(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/roles', [
            'name' => 'Billing Helper', 'description' => 'x', 'permissions' => ['payments.view', 'users.view'],
        ])->assertRedirect('/admin/roles');

        $role = AdminRole::where('slug', 'billing-helper')->firstOrFail();
        $this->assertEqualsCanonicalizing(['payments.view', 'users.view'], $role->permissions);
        $this->assertFalse($role->is_system);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'role.created', 'user_id' => $admin->id, 'subject_id' => (string) $role->id]);
    }

    public function test_duplicate_name_empty_and_unknown_permissions_are_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/roles', ['name' => 'Finance', 'permissions' => ['users.view']])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post('/admin/roles', ['name' => 'Empty', 'permissions' => []])->assertSessionHasErrors('permissions');
        $this->actingAs($admin)->post('/admin/roles', ['name' => 'Ghost', 'permissions' => ['ghost.key']])->assertSessionHasErrors('permissions.0');
        $this->assertDatabaseMissing('admin_roles', ['name' => 'Ghost']);
    }

    public function test_update_changes_permissions_and_audits_old_and_new(): void
    {
        $admin = $this->admin();
        $role = AdminRole::create(['name' => 'Custom', 'slug' => 'custom', 'permissions' => ['users.view']]);

        $this->actingAs($admin)->put("/admin/roles/{$role->id}", ['name' => 'Custom', 'permissions' => ['users.view', 'audit.view']])
            ->assertRedirect('/admin/roles');

        $this->assertEqualsCanonicalizing(['users.view', 'audit.view'], $role->fresh()->permissions);
        $log = AdminAuditLog::where('action', 'role.updated')->firstOrFail();
        $this->assertSame(['users.view'], $log->meta['old']);
        $this->assertEqualsCanonicalizing(['users.view', 'audit.view'], $log->meta['new']);
    }

    public function test_super_admin_role_cannot_be_edited_or_deleted(): void
    {
        $admin = $this->admin();
        $super = AdminRole::where('slug', AdminRole::SUPER_SLUG)->firstOrFail();

        $this->actingAs($admin)->get("/admin/roles/{$super->id}/edit")->assertStatus(403);
        $this->actingAs($admin)->put("/admin/roles/{$super->id}", ['name' => 'Hacked', 'permissions' => ['users.view']])->assertStatus(403);
        $this->actingAs($admin)->delete("/admin/roles/{$super->id}")->assertStatus(403);
        $this->assertSame('Super Admin', $super->fresh()->name);
    }

    public function test_system_role_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $finance = AdminRole::where('slug', 'finance')->firstOrFail();

        $this->actingAs($admin)->delete("/admin/roles/{$finance->id}")->assertSessionHasErrors();
        $this->assertDatabaseHas('admin_roles', ['id' => $finance->id]);
    }

    public function test_assigned_role_cannot_be_deleted_but_unassigned_can(): void
    {
        $admin = $this->admin();
        $role = AdminRole::create(['name' => 'Temp', 'slug' => 'temp', 'permissions' => ['users.view']]);
        $holder = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($admin)->delete("/admin/roles/{$role->id}")->assertSessionHasErrors();
        $this->assertDatabaseHas('admin_roles', ['id' => $role->id]);

        $holder->forceFill(['role_id' => null])->save();
        $this->actingAs($admin)->delete("/admin/roles/{$role->id}")->assertRedirect('/admin/roles');
        $this->assertDatabaseMissing('admin_roles', ['id' => $role->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'role.deleted']);
    }

    public function test_role_manager_permission_is_required(): void
    {
        config(['innerspace.admin_emails' => []]);
        $role = AdminRole::create(['name' => 'Viewer', 'slug' => 'viewer', 'permissions' => ['users.view']]);
        $staff = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($staff)->get('/admin/roles')->assertStatus(403);
        $this->actingAs($staff)->post('/admin/roles', ['name' => 'X', 'permissions' => ['users.view']])->assertStatus(403);
    }

    public function test_role_name_is_escaped_on_index(): void
    {
        $admin = $this->admin();
        AdminRole::create(['name' => '<script>alert(1)</script>', 'slug' => 'xss', 'permissions' => ['users.view']]);

        $this->actingAs($admin)->get('/admin/roles')
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }
}
