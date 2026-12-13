<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuspensionTest extends TestCase
{
    use RefreshDatabase;

    private function suspended(array $attrs = []): User
    {
        $user = User::factory()->create($attrs);
        $user->forceFill(['suspended_at' => now()])->save();

        return $user;
    }

    public function test_suspended_user_is_logged_out_and_redirected_on_pages(): void
    {
        $user = $this->suspended();

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/auth?mode=login');
        $this->assertGuest();
    }

    public function test_suspended_user_gets_403_json_on_api(): void
    {
        $user = $this->suspended();

        $this->actingAs($user)->getJson('/api/me')->assertStatus(403)->assertJson(['code' => 'ACCOUNT_SUSPENDED']);
        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $this->suspended(['email' => 'sus@example.com', 'password' => 'Secret@1234']);

        $this->post('/auth/login', ['email' => 'sus@example.com', 'password' => 'Secret@1234'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_restored_and_normal_users_are_unaffected(): void
    {
        $user = $this->suspended();
        $user->forceFill(['suspended_at' => null])->save();

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->get('/')->assertOk();
    }

    public function test_is_suspended_helper_and_mass_assignment_guard(): void
    {
        $user = User::factory()->create();
        $user->update(['suspended_at' => now()]);

        $this->assertFalse($user->fresh()->isSuspended());
        $this->assertTrue($this->suspended()->isSuspended());
    }
}
