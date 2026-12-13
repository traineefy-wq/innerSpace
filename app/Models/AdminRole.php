<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminRole extends Model
{
    public const SUPER_SLUG = 'super-admin';

    protected $fillable = ['name', 'slug', 'description', 'permissions', 'is_system'];

    protected function casts(): array
    {
        return ['permissions' => 'array', 'is_system' => 'boolean'];
    }

    public function isSuper(): bool
    {
        return $this->slug === self::SUPER_SLUG;
    }

    /** @return array<int, string> every key in the catalogue, flat */
    public static function allKeys(): array
    {
        return array_values(array_merge(...array_map('array_keys', array_values(config('admin.permissions')))));
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }
}
