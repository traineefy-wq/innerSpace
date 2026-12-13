<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = ['path', 'type', 'mime', 'size', 'original_name', 'alt', 'uploaded_by'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function url(): string
    {
        return asset('uploads/site/'.$this->path);
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    /** Slot keys currently pointing at this file. */
    public function usedBy(): array
    {
        return SiteSlot::where('media_id', $this->id)->pluck('slot_key')->all();
    }
}
