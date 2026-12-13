<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionSummary extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['session_id', 'user_id', 'main_concern', 'key_reflection', 'action_plan', 'follow_up_suggestion'];

    protected function casts(): array
    {
        return ['action_plan' => 'array'];
    }
}
