<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = ['key', 'name', 'price_paise', 'message_limit', 'voice_turn_limit', 'is_active', 'is_popular', 'sort_order'];

    protected function casts(): array
    {
        return [
            'price_paise' => 'integer',
            'message_limit' => 'integer',
            'voice_turn_limit' => 'integer',
            'is_active' => 'boolean',
            'is_popular' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function isVoice(): bool
    {
        return $this->voice_turn_limit > 0;
    }
}
