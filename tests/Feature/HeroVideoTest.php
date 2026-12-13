<?php

namespace Tests\Feature;

use App\Http\Controllers\PageController;
use Tests\TestCase;

class HeroVideoTest extends TestCase
{
    public function test_without_a_video_the_image_hero_is_used(): void
    {
        config(['innerspace.hero_video_url' => null]);

        $this->get('/')->assertOk()
            ->assertDontSee('<video', false)
            ->assertSee('class="hero-img"', false)
            ->assertSee('hero-safe-box', false);
    }

    public function test_with_a_video_url_the_hero_becomes_a_muted_looping_background_video(): void
    {
        config(['innerspace.hero_video_url' => 'https://cdn.example.com/hero.mp4']);

        $res = $this->get('/')->assertOk()
            ->assertSee('hero-bg-image hero-video', false)
            ->assertSee('<source src="https://cdn.example.com/hero.mp4" type="video/mp4">', false)
            ->assertSee('autoplay muted loop playsinline', false)
            ->assertSee('poster=', false)
            ->assertDontSee('class="hero-img"', false) // right-hand image column is replaced
            ->assertDontSee('hero-safe-box', false);

        // Text, CTAs and the 112 safety note stay in front of the video.
        $res->assertSee('A calm space for')->assertSee('Start your journey')->assertSee('call 112 in India');
        // Accessibility: decorative video, with a pause control and reduced-motion handling.
        $res->assertSee('aria-hidden="true"', false)->assertSee('id="heroVideoToggle"', false)->assertSee('prefers-reduced-motion', false);
    }

    public function test_a_local_file_takes_priority_over_the_url(): void
    {
        config(['innerspace.hero_video_url' => 'https://cdn.example.com/hero.mp4']);
        $dir = public_path('videos');
        $file = $dir.'/hero-bg.mp4';
        $madeDir = ! is_dir($dir);
        if ($madeDir) {
            mkdir($dir);
        }
        file_put_contents($file, 'x');

        try {
            $this->assertSame(asset('videos/hero-bg.mp4'), PageController::heroVideoUrl());
        } finally {
            unlink($file);
            if ($madeDir) {
                rmdir($dir);
            }
        }
        $this->assertSame('https://cdn.example.com/hero.mp4', PageController::heroVideoUrl());
    }
}
