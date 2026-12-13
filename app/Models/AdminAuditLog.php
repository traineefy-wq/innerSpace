<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Who did what in the admin console. Never put secrets in $meta. */
class AdminAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'summary', 'meta', 'ip_address'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function record(string $action, string $summary, ?Model $subject = null, array $meta = []): self
    {
        return self::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'summary' => mb_substr($summary, 0, 255),
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject ? (string) $subject->getKey() : null,
            'meta' => $meta ?: null,
            'ip_address' => request()->ip(),
        ]);
    }
}
