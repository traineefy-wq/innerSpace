<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'country', 'preferred_language',
        'memory_enabled', 'ai_tone', 'reminders_enabled', 'reminder_hour',
    ];

    protected $hidden = ['password', 'remember_token'];

    /** Mirrors the DB default so a freshly created model reads the same as a reloaded one. */
    protected $attributes = [
        'memory_enabled' => true,
        'ai_tone' => 'gentle',
        'reminders_enabled' => false,
        'reminder_hour' => 20,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'memory_enabled' => 'boolean',
            'reminders_enabled' => 'boolean',
            'reminder_hour' => 'integer',
            'last_reminder_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    public function chatSessions(): HasMany
    {
        return $this->hasMany(ChatSession::class);
    }

    public function moodCheckins(): HasMany
    {
        return $this->hasMany(MoodCheckin::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(UserConsent::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(AdminRole::class, 'role_id');
    }

    /** Email is in ADMIN_EMAILS: permanent Super Admin, cannot be assigned a role. */
    public function isAllowListed(): bool
    {
        return in_array(strtolower($this->email), config('innerspace.admin_emails', []), true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->isAllowListed() || ($this->role_id !== null && $this->role?->isSuper() === true);
    }

    /** Staff = allow-listed or assigned a role. */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function isAdmin(): bool
    {
        return $this->isAllowListed() || $this->role_id !== null;
    }

    public function hasPermission(string $key): bool
    {
        return $this->isSuperAdmin() || in_array($key, $this->permissions(), true);
    }

    /** @return array<int, string> */
    public function permissions(): array
    {
        if ($this->isSuperAdmin()) {
            return AdminRole::allKeys();
        }
        if ($this->role_id === null || ! $this->role) {
            return [];
        }

        // Keys removed from the catalogue since the role was saved are ignored.
        return array_values(array_intersect($this->role->permissions ?? [], AdminRole::allKeys()));
    }

    public function firstName(): string
    {
        $name = trim((string) $this->name);
        if ($name !== '') {
            return explode(' ', $name)[0];
        }

        return explode('@', (string) $this->email)[0] ?: 'there';
    }

    /** Shape used by /api/me (keeps the source `full_name` contract). */
    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'full_name' => $this->name,
            'country' => $this->country,
            'preferred_language' => $this->preferred_language,
            'memory_enabled' => (bool) $this->memory_enabled,
            'ai_tone' => $this->ai_tone,
            'reminders_enabled' => (bool) $this->reminders_enabled,
            'reminder_hour' => (int) $this->reminder_hour,
            'created_at' => $this->created_at,
        ];
    }
}
