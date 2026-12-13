<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'boss@example.com']);
    }

    private function role(string $slug): AdminRole
    {
        return AdminRole::where('slug', $slug)->firstOrFail();
    }

    private function staffManager(): User
    {
        $role = AdminRole::create(['name' => 'Staff Mgr', 'slug' => 'staff-mgr', 'permissions' => ['staff.manage']]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_assign_role_by_email_makes_user_staff_and_audits(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['email' => 'helper@example.com']);

        $this->actingAs($admin)->post('/admin/staff', ['email' => 'Helper@Example.com', 'role_id' => $this->role('support')->id])
            ->assertRedirect('/admin/staff');

        $this->assertTrue($target->fresh()->isAdmin());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'staff.assigned', 'user_id' => $admin->id, 'subject_id' => (string) $target->id]);
    }

    public function test_unknown_email_gives_validation_error(): void
    {
        $this->actingAs($this->admin())->post('/admin/staff', ['email' => 'nobody@example.com', 'role_id' => $this->role('support')->id])
            ->assertSessionHasErrors('email');
    }

    public function test_allow_listed_account_cannot_be_given_a_role(): void
    {
        $admin = $this->admin();
        $other = User::factory()->create(['email' => 'second@example.com']);
        config(['innerspace.admin_emails' => ['boss@example.com', 'second@example.com']]);

        $this->actingAs($admin)->post('/admin/staff', ['email' => 'second@example.com', 'role_id' => $this->role('support')->id])
            ->assertSessionHasErrors('email');
        $this->assertNull($other->fresh()->role_id);
    }

    public function test_cannot_change_own_role(): void
    {
        $this->admin();
        $manager = $this->staffManager();

        $this->actingAs($manager)->patch("/admin/staff/{$manager->id}", ['role_id' => $this->role('support')->id])
            ->assertSessionHasErrors('email');
        $this->assertNotSame($this->role('support')->id, $manager->fresh()->role_id);
    }

    public function test_change_and_remove_role(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['role_id' => $this->role('support')->id]);

        $this->actingAs($admin)->patch("/admin/staff/{$target->id}", ['role_id' => $this->role('finance')->id])->assertRedirect('/admin/staff');
        $this->assertSame($this->role('finance')->id, $target->fresh()->role_id);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'staff.changed']);

        $this->actingAs($admin)->delete("/admin/staff/{$target->id}")->assertRedirect('/admin/staff');
        $this->assertNull($target->fresh()->role_id);
        $this->assertFalse($target->fresh()->isAdmin());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'staff.removed']);
    }

    public function test_last_super_admin_cannot_be_removed_or_demoted(): void
    {
        config(['innerspace.admin_emails' => ['ghost@example.com']]); // allow-listed, but no account exists
        $onlySuper = User::factory()->create(['role_id' => $this->role(AdminRole::SUPER_SLUG)->id]);
        $manager = $this->staffManager();

        $this->actingAs($manager)->delete("/admin/staff/{$onlySuper->id}")->assertSessionHasErrors('email');
        $this->actingAs($manager)->patch("/admin/staff/{$onlySuper->id}", ['role_id' => $this->role('support')->id])->assertSessionHasErrors('email');
        $this->assertSame($this->role(AdminRole::SUPER_SLUG)->id, $onlySuper->fresh()->role_id);
    }

    public function test_super_role_holder_can_be_demoted_when_another_super_admin_exists(): void
    {
        $boss = $this->admin(); // allow-listed account exists
        $superHolder = User::factory()->create(['role_id' => $this->role(AdminRole::SUPER_SLUG)->id]);

        $this->actingAs($boss)->delete("/admin/staff/{$superHolder->id}")->assertRedirect('/admin/staff');
        $this->assertNull($superHolder->fresh()->role_id);
    }

    public function test_only_super_admin_can_grant_or_revoke_super_admin_role(): void
    {
        $boss = $this->admin();
        $manager = $this->staffManager();
        $victim = User::factory()->create();
        $superHolder = User::factory()->create(['role_id' => $this->role(AdminRole::SUPER_SLUG)->id]);

        $this->actingAs($manager)->post('/admin/staff', ['email' => $victim->email, 'role_id' => $this->role(AdminRole::SUPER_SLUG)->id])
            ->assertSessionHasErrors('email');
        $this->actingAs($manager)->delete("/admin/staff/{$superHolder->id}")->assertSessionHasErrors('email');
        $this->assertNull($victim->fresh()->role_id);

        $this->actingAs($boss)->post('/admin/staff', ['email' => $victim->email, 'role_id' => $this->role(AdminRole::SUPER_SLUG)->id])
            ->assertRedirect('/admin/staff');
        $this->assertTrue($victim->fresh()->isSuperAdmin());
    }

    public function test_staff_list_escapes_role_names_and_shows_allow_listed(): void
    {
        $admin = $this->admin();
        $role = AdminRole::create(['name' => '<b>bold</b>', 'slug' => 'bold', 'permissions' => ['users.view']]);
        User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($admin)->get('/admin/staff')
            ->assertOk()->assertSee('boss@example.com')->assertSee('Super Admin')
            ->assertDontSee('<b>bold</b>', false)->assertSee('&lt;b&gt;bold&lt;/b&gt;', false);
    }

    public function test_requires_staff_manage_permission(): void
    {
        config(['innerspace.admin_emails' => []]);
        $role = AdminRole::create(['name' => 'Viewer', 'slug' => 'viewer', 'permissions' => ['users.view']]);
        $staff = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($staff)->get('/admin/staff')->assertStatus(403);
    }
}
