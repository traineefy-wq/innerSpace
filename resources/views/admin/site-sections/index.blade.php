<x-admin-layout title="Site sections" active="/admin/site-sections">
    <form method="POST" action="{{ url('/admin/site-sections/hero-mode') }}" class="adm-card">
        @csrf
        <h2>Hero layout</h2>
        <p>Choose what the top of the landing page shows.</p>
        <div class="adm-field">
            <label style="display:block; font-weight:400;"><input type="radio" name="mode" value="auto" @checked($heroMode === 'auto')> Background video when one is available, otherwise the hero image</label>
            <label style="display:block; font-weight:400;"><input type="radio" name="mode" value="image" @checked($heroMode === 'image')> Image only: never show a video (uses the Hero image below)</label>
        </div>
        <button type="submit" class="adm-btn">Save layout</button>
    </form>

    <form method="POST" action="{{ url('/admin/site-sections/announcement') }}" class="adm-card">
        @csrf
        <h2>Announcement banner</h2>
        <p>A thin strip at the top of every public page. Leave it off when you have nothing to say.</p>
        <div class="adm-field"><label for="text">Text (up to 200 characters)</label><input id="text" type="text" name="text" value="{{ old('text', $announcement['text']) }}" maxlength="200" style="width:100%; max-width:640px;"></div>
        <div class="adm-field"><label for="link_url">Link (optional: /pricing or https://…)</label><input id="link_url" type="text" name="link_url" value="{{ old('link_url', $announcement['link_url']) }}" maxlength="300" style="width:100%; max-width:480px;"></div>
        <div class="adm-field"><label for="link_label">Link label</label><input id="link_label" type="text" name="link_label" value="{{ old('link_label', $announcement['link_label']) }}" maxlength="40"></div>
        <div class="adm-field">
            <label for="starts_at">Show from (optional)</label><input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at', $announcement['starts_at'] ? \Illuminate\Support\Carbon::parse($announcement['starts_at'])->format('Y-m-d\TH:i') : '') }}">
            <label for="ends_at" style="margin-top:10px;">Hide after (optional)</label><input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', $announcement['ends_at'] ? \Illuminate\Support\Carbon::parse($announcement['ends_at'])->format('Y-m-d\TH:i') : '') }}">
        </div>
        <div class="adm-field"><input type="hidden" name="is_active" value="0"><label style="display:inline-flex; gap:8px; font-weight:400;"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $announcement['is_active'])) > Show the banner</label></div>
        <button type="submit" class="adm-btn">Save banner</button>
    </form>

    @foreach ($slots as $key => $def)
        @php $row = $assigned[$key] ?? null; $options = $def['type'] === 'video' ? $videos : $images; @endphp
        <form method="POST" action="{{ url("/admin/site-sections/{$key}") }}" class="adm-card">
            @csrf
            <h2>{{ $def['label'] }} @if ($row)<span class="adm-badge">Custom</span>@else<span class="adm-badge muted">Default</span>@endif</h2>
            <p>{{ $def['help'] }}</p>
            @if ($row?->media && ! $row->media->isVideo())<p><img src="{{ $row->media->url() }}" alt="" style="max-height:110px; border-radius:8px;"></p>@endif
            <div class="adm-field">
                <label for="media_{{ $key }}">Choose from the media library</label>
                <select id="media_{{ $key }}" name="media_id">
                    <option value="">None</option>
                    @foreach ($options as $m)<option value="{{ $m->id }}" @selected((string) old('media_id', $row?->media_id) === (string) $m->id)>{{ $m->original_name }}{{ $m->alt ? ' — '.$m->alt : '' }}</option>@endforeach
                </select>
                @if ($options->isEmpty())<small>No {{ $def['type'] }} files yet. Upload one in the Media library first.</small>@endif
            </div>
            @if ($def['type'] === 'video')
                <div class="adm-field"><label for="ext_{{ $key }}">Or a video address (https only, mp4 or webm)</label><input id="ext_{{ $key }}" type="text" name="external_url" value="{{ old('external_url', $row?->external_url) }}" maxlength="500" style="width:100%; max-width:560px;"></div>
            @endif
            <div class="adm-field"><input type="hidden" name="is_active" value="0"><label style="display:inline-flex; gap:8px; font-weight:400;"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $row?->is_active ?? true))> Use this instead of the default</label></div>
            <div class="d-flex gap-2">
                <button type="submit" class="adm-btn">Save</button>
                @if ($row)<button type="submit" form="reset_{{ $key }}" class="adm-btn outline">Reset to default</button>@endif
            </div>
        </form>
        @if ($row)<form id="reset_{{ $key }}" method="POST" action="{{ url("/admin/site-sections/{$key}") }}" onsubmit="return confirm('Go back to the default?')">@csrf @method('DELETE')</form>@endif
    @endforeach
</x-admin-layout>
