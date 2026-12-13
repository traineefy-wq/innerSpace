<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function signupData(array $over = []): array
    {
        return $over + [
            'full_name' => 'Aarav Mehta',
            'email' => 'Aarav@Example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'disclaimer_consent' => '1',
            'emergency_consent' => '1',
            'privacy_data_consent' => '1',
            'terms_privacy_consent' => '1',
        ];
    }

    public function test_api_requires_auth_with_json_contract(): void
    {
        $this->getJson('/api/me')->assertStatus(401)->assertJson(['code' => 'AUTH_REQUIRED']);
        $this->getJson('/api/sessions')->assertStatus(401);
    }

    public function test_guest_page_redirects_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/auth?mode=login&next=%2Fdashboard');
    }

    public function test_signup_creates_user_consents_with_ip_and_goes_to_mood(): void
    {
        $this->post('/auth/register', $this->signupData(['marketing_consent' => '1']))->assertRedirect('/mood');

        $user = User::firstWhere('email', 'aarav@example.com');
        $this->assertNotNull($user);
        $this->assertSame('Aarav Mehta', $user->name);
        $this->assertAuthenticatedAs($user);
        $this->assertEqualsCanonicalizing(
            ['disclaimer_consent', 'emergency_consent', 'privacy_data_consent', 'terms_privacy_consent', 'marketing_consent'],
            $user->consents()->pluck('consent_type')->all()
        );
        $this->assertNotNull($user->consents()->first()->ip_address);
    }

    public function test_signup_blocked_without_required_consent(): void
    {
        $data = $this->signupData();
        unset($data['emergency_consent']);
        $this->from('/auth')->post('/auth/register', $data)->assertSessionHasErrors('emergency_consent');
        $this->assertSame(0, User::count());
    }

    public function test_signup_validates_passwords(): void
    {
        $this->post('/auth/register', $this->signupData(['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');
        $this->post('/auth/register', $this->signupData(['password_confirmation' => 'different123']))->assertSessionHasErrors('password');
    }

    public function test_login_redirects_to_next_and_blocks_open_redirects(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'password' => 'password123']);

        $this->post('/auth/login', ['email' => 'a@example.com', 'password' => 'password123', 'next' => '/history'])->assertRedirect('/history');
        $this->post('/logout')->assertRedirect('/auth?mode=login');

        $this->post('/auth/login', ['email' => 'a@example.com', 'password' => 'password123', 'next' => '//evil.example'])->assertRedirect('/dashboard');
        $this->post('/logout');
        $this->post('/auth/login', ['email' => 'a@example.com', 'password' => 'password123', 'next' => 'https://evil.example'])->assertRedirect('/dashboard');
    }

    public function test_bad_credentials_show_error(): void
    {
        User::factory()->create(['email' => 'a@example.com']);
        $this->post('/auth/login', ['email' => 'a@example.com', 'password' => 'nope-nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_forgot_password_gives_same_message_for_unknown_email(): void
    {
        $this->post('/auth/forgot', ['email' => 'nobody@example.com'])
            ->assertRedirect('/auth?mode=forgot')
            ->assertSessionHas('status', 'Password reset link sent. Please check your email inbox.');
    }

    public function test_auth_pages_render(): void
    {
        foreach (['signup', 'login', 'forgot'] as $mode) {
            $this->get("/auth?mode={$mode}")->assertOk()->assertSee('InnerSpace');
        }
        $this->get('/')->assertOk()->assertSee('A calm space for', false);
        foreach (['safety', 'privacy', 'terms', 'refund', 'disclaimer', 'help'] as $page) {
            $this->get("/{$page}")->assertOk();
        }
        $this->get('/terms')->assertSee('Text Quick Rs. 50')->assertSee('Voice Deep Rs. 349');
    }

    public function test_change_password_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $this->actingAs($user)->post('/auth/update-password', ['current_password' => 'wrong', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->post('/auth/update-password', ['current_password' => 'password123', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
            ->assertRedirect('/settings');
    }
}
