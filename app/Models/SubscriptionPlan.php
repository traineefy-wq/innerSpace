<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = ['name', 'price_paise', 'features', 'is_recommended', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'price_paise' => 'integer',
            'features' => 'array',
            'is_recommended' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
