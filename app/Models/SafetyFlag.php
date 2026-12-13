<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafetyFlag extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['session_id', 'user_id', 'risk_type', 'risk_level', 'trigger_text', 'action_taken'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
