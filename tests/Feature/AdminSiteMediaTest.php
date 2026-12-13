<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\Media;
use App\Models\SiteSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSiteMediaTest extends TestCase
{
    use RefreshDatabase;

    private ?User $admin = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['innerspace.hero_video_url' => null]);
    }

    /** A real temp file, so the server sniffs actual bytes instead of trusting the fake's reported type. */
    private function realFile(string $name, string $bytes): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, null, null, true);
    }

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return $this->admin ??= User::factory()->create(['email' => 'boss@example.com']);
    }

    private function mp4(): UploadedFile
    {
        return $this->realFile('clip.mp4', "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64));
    }

    private function image(string $alt = 'A calm lake'): Media
    {
        Storage::fake('site_media');
        $this->actingAs($this->admin())->post('/admin/media', ['type' => 'image', 'alt' => $alt, 'file' => UploadedFile::fake()->image('lake.jpg', 40, 40)])->assertRedirect('/admin/media');

        return Media::firstOrFail();
    }

    public function test_upload_image_stores_random_name_and_audits(): void
    {
        $media = $this->image();

        $this->assertSame('image', $media->type);
        $this->assertSame('A calm lake', $media->alt);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{40}\.jpg$/', $media->path);
        $this->assertStringNotContainsString('lake', $media->path);
        Storage::disk('site_media')->assertExists($media->path);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'media.uploaded']);
    }

    public function test_upload_video(): void
    {
        Storage::fake('site_media');
        $this->actingAs($this->admin())->post('/admin/media', ['type' => 'video', 'file' => $this->mp4()])->assertRedirect('/admin/media');

        $media = Media::firstOrFail();
        $this->assertSame('video', $media->type);
        $this->assertStringEndsWith('.mp4', $media->path);
    }

    public function test_upload_rejections(): void
    {
        Storage::fake('site_media');
        $admin = $this->admin();
        $svg = $this->realFile('logo.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $php = $this->realFile('shell.jpg', '<?php echo 1;');
        $big = UploadedFile::fake()->image('big.jpg')->size(6000);

        $this->actingAs($admin)->post('/admin/media', ['type' => 'image', 'alt' => 'x', 'file' => $svg])->assertSessionHasErrors('file');
        $this->actingAs($admin)->post('/admin/media', ['type' => 'image', 'alt' => 'x', 'file' => $php])->assertSessionHasErrors('file');
        $this->actingAs($admin)->post('/admin/media', ['type' => 'image', 'alt' => 'x', 'file' => $big])->assertSessionHasErrors('file');
        $this->actingAs($admin)->post('/admin/media', ['type' => 'image', 'file' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasErrors('alt');
        $this->actingAs($admin)->post('/admin/media', ['type' => 'video', 'file' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasErrors('file');
        $this->actingAs($admin)->post('/admin/media', ['type' => 'image', 'alt' => 'x'])->assertSessionHasErrors('file');
        $this->assertSame(0, Media::count());
    }

    public function test_delete_unused_removes_file_and_row(): void
    {
        $media = $this->image();

        $this->actingAs($this->admin())->delete("/admin/media/{$media->id}")->assertRedirect('/admin/media');

        $this->assertModelMissing($media);
        Storage::disk('site_media')->assertMissing($media->path);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'media.deleted']);
    }

    public function test_delete_blocked_while_in_use(): void
    {
        $media = $this->image();
        SiteSlot::create(['slot_key' => 'hero_image', 'media_id' => $media->id, 'is_active' => true]);

        $this->actingAs($this->admin())->delete("/admin/media/{$media->id}")->assertSessionHasErrors('media');

        $this->assertModelExists($media);
        Storage::disk('site_media')->assertExists($media->path);
    }

    public function test_assign_slot_and_landing_uses_it_with_alt(): void
    {
        $media = $this->image('Lake at dawn');

        $this->actingAs($this->admin())->post('/admin/site-sections/hero_image', ['media_id' => $media->id, 'is_active' => 1])->assertRedirect('/admin/site-sections');

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'site_slot.updated']);
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('uploads/site/'.$media->path, false)->assertSee('alt="Lake at dawn"', false);
    }

    public function test_reset_returns_default(): void
    {
        $media = $this->image();
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/site-sections/faq_image', ['media_id' => $media->id]);

        $this->actingAs($admin)->delete('/admin/site-sections/faq_image')->assertRedirect('/admin/site-sections');

        $this->assertSame(0, SiteSlot::count());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'site_slot.reset']);
        $this->get('/')->assertSee('template/images/faq-image.jpg', false);
    }

    public function test_inactive_slot_uses_default(): void
    {
        $media = $this->image();
        $this->actingAs($this->admin())->post('/admin/site-sections/faq_image', ['media_id' => $media->id, 'is_active' => 0]);

        $this->get('/')->assertSee('template/images/faq-image.jpg', false)->assertDontSee($media->path);
    }

    public function test_slot_validation(): void
    {
        $media = $this->image();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/site-sections/nope', ['media_id' => $media->id])->assertNotFound();
        $this->actingAs($admin)->post('/admin/site-sections/hero_image', [])->assertSessionHasErrors('slot_hero_image');
        $this->actingAs($admin)->post('/admin/site-sections/hero_image', ['media_id' => 9999])->assertSessionHasErrors('media_id');
        $this->actingAs($admin)->post('/admin/site-sections/hero_video', ['media_id' => $media->id])->assertSessionHasErrors('media_id'); // image in a video slot
        $this->actingAs($admin)->post('/admin/site-sections/hero_image', ['media_id' => $media->id, 'external_url' => 'https://x.test/a.mp4'])->assertSessionHasErrors('external_url');
        foreach (['http://x.test/a.mp4', 'javascript:alert(1)', '//x.test/a.mp4', 'https://'] as $bad) {
            $this->actingAs($admin)->post('/admin/site-sections/hero_video', ['external_url' => $bad])->assertSessionHasErrors('external_url');
        }
        $this->assertSame(0, SiteSlot::count());
    }

    public function test_hero_video_from_upload_and_external_url(): void
    {
        Storage::fake('site_media');
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/media', ['type' => 'video', 'file' => $this->mp4()]);
        $video = Media::firstOrFail();

        $this->actingAs($admin)->post('/admin/site-sections/hero_video', ['media_id' => $video->id])->assertRedirect();
        $this->get('/')->assertSee('hero-bg-image hero-video', false)->assertSee('uploads/site/'.$video->path, false)->assertSee('type="video/mp4"', false);

        $this->actingAs($admin)->post('/admin/site-sections/hero_video', ['external_url' => 'https://cdn.example.com/h.webm'])->assertRedirect();
        $this->get('/')->assertSee('https://cdn.example.com/h.webm', false)->assertSee('type="video/webm"', false);
    }

    public function test_announcement_shows_within_dates_and_blocks_bad_links(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/site-sections/announcement', ['text' => 'Diwali <b>offer</b>', 'link_url' => '/pricing', 'link_label' => 'See plans', 'is_active' => 1])->assertRedirect('/admin/site-sections');
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'announcement.updated']);

        $this->get('/')->assertSee('Diwali &lt;b&gt;offer&lt;/b&gt;', false)->assertSee('See plans')->assertSee('href="/pricing"', false);

        $this->actingAs($admin)->post('/admin/site-sections/announcement', ['text' => 'x', 'link_url' => 'javascript:alert(1)', 'is_active' => 1])->assertSessionHasErrors('link_url');
        $this->actingAs($admin)->post('/admin/site-sections/announcement', ['text' => 'x', 'link_url' => '//evil.test', 'is_active' => 1])->assertSessionHasErrors('link_url');
        $this->actingAs($admin)->post('/admin/site-sections/announcement', ['text' => '', 'is_active' => 1])->assertSessionHasErrors('text');

        $this->actingAs($admin)->post('/admin/site-sections/announcement', ['text' => 'Old news', 'ends_at' => now()->subDay()->toDateTimeString(), 'starts_at' => now()->subDays(3)->toDateTimeString(), 'is_active' => 1]);
        $this->get('/')->assertDontSee('Old news');

        $this->actingAs($admin)->post('/admin/site-sections/announcement', ['text' => 'Future', 'starts_at' => now()->addDay()->toDateTimeString(), 'is_active' => 1]);
        $this->get('/')->assertDontSee('Future');

        $this->actingAs($admin)->post('/admin/site-sections/announcement', ['text' => 'Switched off', 'is_active' => 0]);
        $this->get('/')->assertDontSee('Switched off');
    }

    public function test_requires_media_manage_permission(): void
    {
        $role = AdminRole::create(['name' => 'Viewer', 'slug' => 'viewer', 'permissions' => ['users.view']]);
        $staff = User::factory()->create();
        $staff->forceFill(['role_id' => $role->id])->save();

        $this->actingAs($staff)->get('/admin/media')->assertForbidden();
        $this->actingAs($staff)->get('/admin/site-sections')->assertForbidden();
        $this->actingAs($staff)->post('/admin/media', [])->assertForbidden();
    }

    public function test_pages_render_and_nav_shows_entries(): void
    {
        $this->image();
        $this->actingAs($this->admin())->get('/admin/media')->assertOk()->assertSee('lake.jpg')->assertSee('Site sections');
        $this->actingAs($this->admin())->get('/admin/site-sections')->assertOk()->assertSee('Hero background video')->assertSee('Announcement banner');
    }

    public function test_landing_works_with_no_overrides(): void
    {
        $this->get('/')->assertOk()->assertSee('template/images/hero-image.png', false)->assertSee('template/images/about-us-img-1.jpg', false);
    }

    public function test_hero_background_image_applies_in_video_mode(): void
    {
        config(['innerspace.hero_video_url' => 'https://cdn.example.com/hero.mp4']);
        $media = $this->image();
        $this->actingAs($this->admin())->post('/admin/site-sections/hero_poster', ['media_id' => $media->id])->assertRedirect();

        $this->get('/')->assertSee('hero-bg-image hero-video', false)->assertSee("background-image: url('".asset('uploads/site/'.$media->path)."')", false);
    }

    public function test_hero_layout_image_only_hides_video_and_shows_hero_image(): void
    {
        config(['innerspace.hero_video_url' => 'https://cdn.example.com/hero.mp4']);
        $media = $this->image('Banner');
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/site-sections/hero_image', ['media_id' => $media->id]);

        $this->actingAs($admin)->post('/admin/site-sections/hero-mode', ['mode' => 'image'])->assertRedirect('/admin/site-sections');

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'hero_mode.updated']);
        $this->get('/')->assertDontSee('hero-bg-image hero-video', false)->assertDontSee('cdn.example.com/hero.mp4')->assertSee('uploads/site/'.$media->path, false);

        $this->actingAs($admin)->post('/admin/site-sections/hero-mode', ['mode' => 'auto']);
        $this->get('/')->assertSee('hero-bg-image hero-video', false);
        $this->actingAs($admin)->post('/admin/site-sections/hero-mode', ['mode' => 'bogus'])->assertSessionHasErrors('mode');
    }
}
