<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_public_pages_only(): void
    {
        $res = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringContainsString('application/xml', $res->headers->get('Content-Type'));

        foreach (['/', '/topics', '/topics/work-stress', '/topics/new-parent-stress', '/exercises/breathing', '/exercises/thought-journal', '/helplines', '/privacy'] as $path) {
            $res->assertSee('<loc>'.url($path).'</loc>', false);
        }
        foreach (['/dashboard', '/mood', '/settings', '/admin', '/auth', '/api'] as $private) {
            $res->assertDontSee('<loc>'.url($private), false);
        }
    }

    public function test_robots_points_to_the_sitemap_and_blocks_private_areas(): void
    {
        $res = $this->get('/robots.txt')->assertOk();
        $this->assertStringContainsString('text/plain', $res->headers->get('Content-Type'));
        $res->assertSee('Sitemap: '.url('/sitemap.xml'), false);
        foreach (['/api/', '/admin', '/session/', '/summary/', '/settings'] as $blocked) {
            $res->assertSee("Disallow: {$blocked}", false);
        }
    }

    public function test_public_pages_have_canonical_and_social_tags_and_are_indexable(): void
    {
        $this->get('/topics/sleep-worry')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/topics/sleep-worry').'">', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:description"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertDontSee('noindex', false);
    }

    public function test_signed_in_and_account_pages_are_noindex(): void
    {
        $this->get('/auth')->assertOk()->assertSee('content="noindex, nofollow"', false);

        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('content="noindex, nofollow"', false);
    }

    public function test_canonical_ignores_query_strings(): void
    {
        $this->get('/topics?utm_source=x')->assertOk()->assertSee('<link rel="canonical" href="'.url('/topics').'">', false);
    }

    public function test_privacy_page_names_the_services_and_the_user_controls(): void
    {
        $this->get('/privacy')->assertOk()
            ->assertSee('OpenAI')->assertSee('Razorpay')
            ->assertSee('Remember my earlier sessions')
            ->assertSee('Check-in reminders are off unless you turn them on')
            ->assertSee('audio file is deleted from our server')
            ->assertSee('/helplines', false)
            ->assertDontSee('should not be permanently stored');
    }

    public function test_flagged_session_banner_links_to_help_lines(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_quick', ['status' => 'flagged']);

        $html = $this->actingAs($user)->get("/session/{$session->id}")->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~paused for your safety.{0,300}href="'.preg_quote(url('/helplines'), '~').'"~s', $html);
    }
}
