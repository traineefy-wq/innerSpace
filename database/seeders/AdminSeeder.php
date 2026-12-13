<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Local-only convenience admin. The email must be in ADMIN_EMAILS for /admin to open. */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('AdminSeeder only runs in local/testing environments. Register the admin through /auth instead.');

            return;
        }

        $email = config('innerspace.admin_emails')[0] ?? 'admin@example.com';
        $password = env('SEED_ADMIN_PASSWORD', 'Admin@12345');

        $user = User::updateOrCreate(
            ['email' => $email],
            ['name' => 'InnerSpace Admin', 'password' => $password]
        );

        foreach (config('innerspace.required_signup_consents') as $type) {
            $user->consents()->firstOrCreate(['consent_type' => $type], ['accepted_at' => now(), 'ip_address' => '127.0.0.1']);
        }

        $this->command?->info("Admin ready: {$email} / {$password}");
    }
}
