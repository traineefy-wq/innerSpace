<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\User;
use App\Support\AdminNav;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShellTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $permissions): User
    {
        $role = AdminRole::create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'permissions' => $permissions]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_items_only_include_permitted_links_grouped(): void
    {
        config(['innerspace.admin_emails' => []]);
        $items = AdminNav::items($this->staff(['users.view', 'audit.view']));

        $this->assertSame(['Records', 'Access'], array_keys($items));
        $this->assertSame(['Users'], array_column($items['Records'], 'label'));
        $this->assertSame(['Audit log'], array_column($items['Access'], 'label'));
    }

    public function test_home_is_first_permitted_path(): void
    {
        config(['innerspace.admin_emails' => []]);

        $this->assertSame('/admin/users', AdminNav::home($this->staff(['users.view', 'audit.view'])));
    }

    public function test_super_admin_sees_all_items(): void
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);
        $admin = User::factory()->create(['email' => 'boss@example.com']);
        $count = array_sum(array_map('count', AdminNav::items($admin)));

        $this->assertSame(count(config('admin.nav')), $count);
        $this->assertSame('/admin', AdminNav::home($admin));
    }

    public function test_role_without_any_section_has_no_home(): void
    {
        config(['innerspace.admin_emails' => []]);

        $this->assertNull(AdminNav::home($this->staff([])));
    }
}
