<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MoodCheckin extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'mood_score', 'emotions', 'note', 'is_safe_now'];

    protected function casts(): array
    {
        return [
            'emotions' => 'array',
            'is_safe_now' => 'boolean',
            'mood_score' => 'integer',
        ];
    }
}
