<?php

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\SiteSlot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Resolves admin-assigned media for landing-page slots (see config/site.php).
 * Falls back to the built-in template files when no active override exists,
 * and never throws if the tables are missing. One query per request.
 */
class SiteMedia
{
    /** @var array<string, SiteSlot>|null */
    private ?array $slots = null;

    private ?array $settings = null;

    /** URL of the image for a slot: override if set and active, else the template default. */
    public function imageUrl(string $key): string
    {
        $slot = $this->active($key);
        if ($slot?->media && ! $slot->media->isVideo()) {
            return $slot->media->url();
        }

        $default = (string) config("site.slots.$key.default", '');

        return $default !== '' ? asset('template/images/'.$default) : '';
    }

    public function imageAlt(string $key): string
    {
        $slot = $this->active($key);

        return $slot?->media && ! $slot->media->isVideo() ? (string) $slot->media->alt : '';
    }

    /** @return array{url: string, mime: string}|null override video, or null to use the caller's default */
    public function video(string $key): ?array
    {
        $slot = $this->active($key);
        if (! $slot) {
            return null;
        }
        if ($slot->media?->isVideo()) {
            return ['url' => $slot->media->url(), 'mime' => $slot->media->mime];
        }
        if ($slot->external_url && self::isSafeVideoUrl($slot->external_url)) {
            return ['url' => $slot->external_url, 'mime' => str_ends_with(strtolower(parse_url($slot->external_url, PHP_URL_PATH) ?? ''), '.webm') ? 'video/webm' : 'video/mp4'];
        }

        return null;
    }

    /** 'auto' = video when one is configured, 'image' = always the image hero. */
    public function heroMode(): string
    {
        return ($this->setting('hero_mode')['mode'] ?? 'auto') === 'image' ? 'image' : 'auto';
    }

    public function hasOverride(string $key): bool
    {
        return $this->active($key) !== null;
    }

    /** @return array{text: string, link_url: ?string, link_label: ?string, starts_at: ?string, ends_at: ?string, is_active: bool} */
    public function announcementSettings(): array
    {
        return ($this->setting('announcement') ?? []) + ['text' => '', 'link_url' => null, 'link_label' => null, 'starts_at' => null, 'ends_at' => null, 'is_active' => false];
    }

    /** The banner to show right now, or null. */
    public function announcement(): ?array
    {
        $a = $this->announcementSettings();
        if (! $a['is_active'] || trim($a['text']) === '') {
            return null;
        }
        $now = now();
        if ($a['starts_at'] && $now->lt(Carbon::parse($a['starts_at']))) {
            return null;
        }
        if ($a['ends_at'] && $now->gt(Carbon::parse($a['ends_at']))) {
            return null;
        }
        if ($a['link_url'] && ! self::isSafeLink($a['link_url'])) {
            $a['link_url'] = null;
        }

        return $a;
    }

    public static function isSafeVideoUrl(string $url): bool
    {
        return (bool) preg_match('#^https://[^\s/]+(/\S*)?$#i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /** Same-site path or https URL only. Blocks javascript:, data:, protocol-relative. */
    public static function isSafeLink(string $url): bool
    {
        if (preg_match('#^/(?!/)\S*$#', $url)) {
            return true;
        }

        return self::isSafeVideoUrl($url);
    }

    public function flush(): void
    {
        $this->slots = null;
        $this->settings = null;
    }

    private function active(string $key): ?SiteSlot
    {
        $slot = $this->loadSlots()[$key] ?? null;

        return $slot && $slot->is_active ? $slot : null;
    }

    /** @return array<string, SiteSlot> */
    private function loadSlots(): array
    {
        if ($this->slots !== null) {
            return $this->slots;
        }
        $this->slots = [];
        try {
            if (Schema::hasTable('site_slots')) {
                $this->slots = SiteSlot::with('media')->get()->keyBy('slot_key')->all();
            }
        } catch (\Throwable) {
            // degrade to defaults
        }

        return $this->slots;
    }

    private function setting(string $key): ?array
    {
        if ($this->settings === null) {
            $this->settings = [];
            try {
                if (Schema::hasTable('site_settings')) {
                    $this->settings = SiteSetting::all()->pluck('value', 'key')->all();
                }
            } catch (\Throwable) {
                // degrade
            }
        }

        return $this->settings[$key] ?? null;
    }
}
