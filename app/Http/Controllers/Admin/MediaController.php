<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Media;
use App\Models\SiteSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class MediaController extends Controller
{
    public function index(): View
    {
        $media = Media::query()->latest('id')->paginate(24);
        $used = SiteSlot::whereIn('media_id', $media->pluck('id'))->get()->groupBy('media_id');

        return view('admin.media.index', ['media' => $media, 'used' => $used]);
    }

    public function store(Request $request): RedirectResponse
    {
        $limits = config('site.limits');
        $request->validate([
            'type' => ['required', 'in:image,video'],
            'file' => ['required', 'file', function ($attribute, $file, $fail) use ($request, $limits) {
                $isImage = $request->input('type') === 'image';
                $mimes = $isImage ? $limits['image_mimes'] : $limits['video_mimes'];
                $max = $isImage ? $limits['image_kb'] : $limits['video_kb'];
                // Extension is guessed from the file's real contents, not the client-supplied name.
                $ext = strtolower((string) $file->guessExtension());
                if (! in_array($ext, $mimes, true)) {
                    $fail('Upload a '.implode(', ', $mimes).' file.');
                } elseif ($file->getSize() > $max * 1024) {
                    $fail('The file is too large (maximum '.round($max / 1024).' MB).');
                }
            }],
            'alt' => ['nullable', 'string', 'max:200', 'required_if:type,image'],
        ], [
            'alt.required_if' => 'Describe the image in a few words (alt text).',
            'file.uploaded' => 'The server refused this file. It allows uploads up to '.round(UploadedFile::getMaxFilesize() / 1048576).' MB (PHP upload_max_filesize / post_max_size).',
            'file.required' => 'Choose a file. If you did, it may be larger than the server upload limit ('.round(UploadedFile::getMaxFilesize() / 1048576).' MB).',
            'type.required' => 'The upload was empty. The file may be larger than the server limit ('.round(UploadedFile::getMaxFilesize() / 1048576).' MB).',
        ]);

        $file = $request->file('file');
        $ext = strtolower((string) $file->guessExtension());
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        $name = Str::lower(Str::random(40)).'.'.$ext;
        Storage::disk('site_media')->putFileAs('', $file, $name);

        $media = Media::create([
            'path' => $name,
            'type' => $request->input('type'),
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'original_name' => Str::limit(basename((string) $file->getClientOriginalName()), 140, ''),
            'alt' => $request->input('type') === 'image' ? $request->input('alt') : null,
            'uploaded_by' => $request->user()->id,
        ]);

        AdminAuditLog::record('media.uploaded', "Uploaded {$media->type} {$media->original_name}", $media, ['size' => $media->size]);

        return redirect('/admin/media')->with('status', 'File uploaded.');
    }

    public function destroy(Media $medium): RedirectResponse
    {
        if ($slots = $medium->usedBy()) {
            $labels = collect($slots)->map(fn ($k) => config("site.slots.$k.label", $k))->implode(', ');

            return back()->withErrors(['media' => "This file is in use by: {$labels}. Pick another file for those sections first."]);
        }

        Storage::disk('site_media')->delete($medium->path);
        $medium->delete();
        AdminAuditLog::record('media.deleted', "Deleted {$medium->type} {$medium->original_name}", null, ['path' => $medium->path]);

        return redirect('/admin/media')->with('status', 'File deleted.');
    }
}
