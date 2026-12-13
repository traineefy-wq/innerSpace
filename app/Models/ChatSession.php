<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatSession extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'chat_sessions';

    protected $fillable = [
        'user_id', 'session_type', 'status', 'price', 'message_limit',
        'voice_turn_limit', 'started_at', 'ended_at', 'mood_checkin_id',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'message_limit' => 'integer',
            'voice_turn_limit' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'session_id');
    }

    public function summary(): HasOne
    {
        return $this->hasOne(SessionSummary::class, 'session_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'session_id');
    }

    public function safetyFlags(): HasMany
    {
        return $this->hasMany(SafetyFlag::class, 'session_id');
    }

    public function moodCheckin(): BelongsTo
    {
        return $this->belongsTo(MoodCheckin::class);
    }

    public function isVoice(): bool
    {
        return $this->voice_turn_limit > 0;
    }

    public function hasPaidPayment(): bool
    {
        return $this->payments()->where('status', 'paid')->exists();
    }

    /** Source contract: sessions list embeds `session_summaries`. */
    public function toApi(): array
    {
        $data = $this->toArray();
        if ($this->relationLoaded('summary')) {
            unset($data['summary']);
            $data['session_summaries'] = $this->summary ? [$this->summary->toArray()] : [];
        }

        return $data;
    }
}
