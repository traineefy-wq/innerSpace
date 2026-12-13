<?php

namespace Tests\Unit;

use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(array $permissions): User
    {
        $role = AdminRole::create([
            'name' => 'Custom '.uniqid(),
            'slug' => 'custom-'.uniqid(),
            'permissions' => $permissions,
        ]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_allow_listed_email_is_super_admin_case_insensitively(): void
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);
        $user = User::factory()->create(['email' => 'Boss@Example.com']);

        $this->assertTrue($user->isAdmin());
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue($user->hasPermission('roles.manage'));
    }

    public function test_role_user_only_has_listed_permissions(): void
    {
        $user = $this->userWithRole(['users.view']);

        $this->assertTrue($user->hasPermission('users.view'));
        $this->assertFalse($user->hasPermission('payments.refund'));
        $this->assertTrue($user->isAdmin());
        $this->assertFalse($user->isSuperAdmin());
    }

    public function test_unknown_keys_in_role_are_ignored(): void
    {
        $user = $this->userWithRole(['users.view', 'ghost.key']);

        $this->assertSame(['users.view'], $user->permissions());
        $this->assertFalse($user->hasPermission('ghost.key'));
    }

    public function test_super_admin_role_has_every_catalogue_key(): void
    {
        $role = AdminRole::where('slug', AdminRole::SUPER_SLUG)->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->assertTrue($user->isSuperAdmin());
        $this->assertEqualsCanonicalizing(AdminRole::allKeys(), $user->permissions());
    }

    public function test_plain_user_is_not_admin(): void
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);
        $user = User::factory()->create();

        $this->assertFalse($user->isAdmin());
        $this->assertSame([], $user->permissions());
    }

    public function test_role_id_cannot_be_mass_assigned(): void
    {
        $role = AdminRole::where('slug', AdminRole::SUPER_SLUG)->firstOrFail();
        $user = User::factory()->create();
        $user->update(['name' => 'Changed', 'role_id' => $role->id]);

        $this->assertNull($user->fresh()->role_id);
        $this->assertSame('Changed', $user->fresh()->name);
    }

    public function test_default_roles_are_seeded(): void
    {
        $slugs = AdminRole::orderBy('slug')->pluck('slug')->all();

        $this->assertSame(['content-editor', 'finance', 'seo-manager', 'super-admin', 'support'], $slugs);
        $this->assertSame(0, AdminRole::where('is_system', false)->count());
    }
}
