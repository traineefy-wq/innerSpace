<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\SiteSlot;
use App\Services\SiteMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteSectionController extends Controller
{
    public function index(SiteMedia $site): View
    {
        return view('admin.site-sections.index', [
            'slots' => config('site.slots'),
            'assigned' => SiteSlot::with('media')->get()->keyBy('slot_key'),
            'images' => Media::where('type', 'image')->latest('id')->get(),
            'videos' => Media::where('type', 'video')->latest('id')->get(),
            'announcement' => $site->announcementSettings(),
            'heroMode' => $site->heroMode(),
        ]);
    }

    public function update(Request $request, string $slot, SiteMedia $site): RedirectResponse
    {
        $def = config("site.slots.$slot");
        abort_unless($def, 404);
        $isVideo = $def['type'] === 'video';

        $data = $request->validate([
            'media_id' => ['nullable', Rule::exists('media', 'id')->where('type', $def['type'])],
            'external_url' => $isVideo
                ? ['nullable', 'string', 'max:500', function ($a, $v, $fail) {
                    if ($v !== null && $v !== '' && ! SiteMedia::isSafeVideoUrl($v)) {
                        $fail('Enter a full https:// video address.');
                    }
                }]
                : ['prohibited'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $mediaId = $data['media_id'] ?? null;
        $external = $isVideo ? ($data['external_url'] ?? null) : null;
        if (! $mediaId && ! $external) {
            return back()->withErrors(["slot_$slot" => 'Pick a file'.($isVideo ? ' or enter a video address' : '').', or use Reset to go back to the default.']);
        }
        if ($mediaId) {
            $external = null; // an uploaded file wins over a pasted URL
        }

        $row = SiteSlot::firstOrNew(['slot_key' => $slot]);
        $before = ['media_id' => $row->media_id, 'external_url' => $row->external_url, 'is_active' => $row->is_active];
        $row->fill(['media_id' => $mediaId, 'external_url' => $external, 'is_active' => $request->boolean('is_active', true)])->save();
        $site->flush();

        AdminAuditLog::record('site_slot.updated', "Updated site section {$def['label']}", $row, ['slot' => $slot, 'before' => $before, 'after' => $row->only(['media_id', 'external_url', 'is_active'])]);

        return redirect('/admin/site-sections')->with('status', "{$def['label']} updated.");
    }

    public function reset(string $slot, SiteMedia $site): RedirectResponse
    {
        $def = config("site.slots.$slot");
        abort_unless($def, 404);

        if (SiteSlot::where('slot_key', $slot)->delete()) {
            $site->flush();
            AdminAuditLog::record('site_slot.reset', "Reset site section {$def['label']} to default", null, ['slot' => $slot]);
        }

        return redirect('/admin/site-sections')->with('status', "{$def['label']} is back to the default.");
    }

    public function heroMode(Request $request, SiteMedia $site): RedirectResponse
    {
        $data = $request->validate(['mode' => ['required', 'in:auto,image']]);
        $setting = SiteSetting::firstOrNew(['key' => 'hero_mode']);
        $setting->value = ['mode' => $data['mode']];
        $setting->save();
        $site->flush();

        AdminAuditLog::record('hero_mode.updated', 'Hero layout set to '.($data['mode'] === 'image' ? 'image only' : 'video when available'), $setting, ['mode' => $data['mode']]);

        return redirect('/admin/site-sections')->with('status', 'Hero layout saved.');
    }

    public function announcement(Request $request, SiteMedia $site): RedirectResponse
    {
        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:200', 'required_if:is_active,1'],
            'link_url' => ['nullable', 'string', 'max:300', function ($a, $v, $fail) {
                if ($v && ! SiteMedia::isSafeLink($v)) {
                    $fail('Use a path like /pricing or a full https:// address.');
                }
            }],
            'link_label' => ['nullable', 'string', 'max:40'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ], ['text.required_if' => 'Add the banner text before switching it on.']);

        $value = [
            'text' => trim((string) ($data['text'] ?? '')),
            'link_url' => $data['link_url'] ?? null,
            'link_label' => $data['link_label'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
        $setting = SiteSetting::firstOrNew(['key' => 'announcement']);
        $setting->value = $value;
        $setting->save();
        $site->flush();

        AdminAuditLog::record('announcement.updated', $value['is_active'] ? 'Announcement banner updated (on)' : 'Announcement banner updated (off)', $setting, ['is_active' => $value['is_active']]);

        return redirect('/admin/site-sections')->with('status', 'Announcement banner saved.');
    }
}
