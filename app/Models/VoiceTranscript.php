<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoiceTranscript extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['session_id', 'user_id', 'transcript', 'audio_url', 'duration_seconds'];
}
