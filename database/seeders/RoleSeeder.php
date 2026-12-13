<?php

namespace Database\Seeders;

use App\Models\AdminRole;
use Illuminate\Database\Seeder;

/** Default staff roles. firstOrCreate: re-running never overwrites edits made in the admin. */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['Super Admin', AdminRole::SUPER_SLUG, 'Full access to everything, including roles and staff.', AdminRole::allKeys()],
            ['Finance', 'finance', 'Payments, refunds and revenue reporting.', ['dashboard.view', 'analytics.view', 'users.view', 'sessions.view', 'payments.view', 'payments.refund']],
            ['Support', 'support', 'Helps users and watches the safety queue.', ['dashboard.view', 'users.view', 'users.manage', 'sessions.view', 'payments.view', 'safety.view']],
            ['Content Editor', 'content-editor', 'Edits website content, banners and media.', ['dashboard.view', 'content.manage', 'media.manage']],
            ['SEO Manager', 'seo-manager', 'Manages search settings and reads analytics.', ['dashboard.view', 'analytics.view', 'seo.manage']],
        ];

        foreach ($roles as [$name, $slug, $description, $permissions]) {
            AdminRole::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description, 'permissions' => $permissions, 'is_system' => true]
            );
        }
    }
}
