<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminSmokeTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, string> every parameter-free GET admin page */
    private function adminPages(): array
    {
        $pages = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            $uri = $route->uri();
            if (in_array('GET', $route->methods(), true)
                && ($uri === 'admin' || str_starts_with($uri, 'admin/'))
                && ! str_contains($uri, '{')) {
                $pages[] = '/'.$uri;
            }
        }

        return $pages;
    }

    public function test_every_admin_page_requires_staff(): void
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);
        $pages = $this->adminPages();
        $this->assertGreaterThanOrEqual(8, count($pages));

        $boss = User::factory()->create(['email' => 'boss@example.com']);
        $plain = User::factory()->create();

        foreach ($pages as $page) {
            auth()->logout();
            $this->get($page)->assertRedirect('/auth?mode=login&next=/admin');

            $this->actingAs($plain)->get($page)->assertRedirect('/admin-access-denied');
            $this->actingAs($boss)->get($page)->assertOk();
        }
    }
}
