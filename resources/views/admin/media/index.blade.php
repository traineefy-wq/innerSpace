<x-admin-layout title="Media library" active="/admin/media">
    <form method="POST" action="{{ url('/admin/media') }}" enctype="multipart/form-data" class="adm-card" x-data="{ type: '{{ old('type', 'image') }}' }">
        @csrf
        <h2>Upload a file</h2>
        <div class="adm-field">
            <label>Type</label>
            <label style="display:inline-flex; gap:6px; font-weight:400; margin-right:18px;"><input type="radio" name="type" value="image" x-model="type"> Image (jpg, png, webp, up to 5 MB)</label>
            <label style="display:inline-flex; gap:6px; font-weight:400;"><input type="radio" name="type" value="video" x-model="type"> Video (mp4, webm, up to 50 MB)</label>
        </div>
        <div class="adm-field"><label for="file">File</label><input id="file" type="file" name="file" required :accept="type === 'image' ? '.jpg,.jpeg,.png,.webp' : '.mp4,.webm'"></div>
        <div class="adm-field" x-show="type === 'image'"><label for="alt">Alt text (describe the image)</label><input id="alt" type="text" name="alt" value="{{ old('alt') }}" maxlength="200" style="min-width:320px;"></div>
        <button type="submit" class="adm-btn"><x-icon name="plus" /> Upload</button>
    </form>

    <div class="adm-card">
        <h2>Files</h2>
        @if ($media->isEmpty())
            <p class="mb-0">Nothing uploaded yet. The site uses its built-in images until you assign your own under Site sections.</p>
        @else
            <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(210px,1fr)); gap:16px;">
                @foreach ($media as $item)
                    <div style="border:1px solid #e6dfd2; border-radius:12px; overflow:hidden; background:#fff;">
                        <div style="height:130px; background:#f3efe6; display:flex; align-items:center; justify-content:center;">
                            @if ($item->isVideo())
                                <video src="{{ $item->url() }}" style="max-width:100%; max-height:130px;" muted preload="metadata"></video>
                            @else
                                <img src="{{ $item->url() }}" alt="{{ $item->alt }}" style="max-width:100%; max-height:130px;">
                            @endif
                        </div>
                        <div style="padding:10px 12px; font-size:13px;">
                            <strong style="display:block; overflow-wrap:anywhere;">{{ $item->original_name }}</strong>
                            <span>{{ ucfirst($item->type) }} · {{ number_format($item->size / 1048576, 2) }} MB</span>
                            @if ($item->alt)<br><small>{{ $item->alt }}</small>@endif
                            @if (isset($used[$item->id]))<br><span class="adm-badge">In use: {{ $used[$item->id]->map(fn ($s) => config("site.slots.{$s->slot_key}.label", $s->slot_key))->implode(', ') }}</span>@endif
                            <form method="POST" action="{{ url("/admin/media/{$item->id}") }}" onsubmit="return confirm('Delete this file?')" style="margin-top:8px;">@csrf @method('DELETE')<button type="submit" class="adm-btn outline sm">Delete</button></form>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-3">{{ $media->links() }}</div>
        @endif
    </div>
</x-admin-layout>
