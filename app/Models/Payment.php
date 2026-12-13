<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'session_id', 'razorpay_order_id', 'razorpay_payment_id',
        'amount', 'currency', 'status',
    ];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(PaymentRefund::class);
    }

    /** Paise already refunded or being refunded (failed refunds do not count). */
    public function refundedAmount(): int
    {
        return (int) $this->refunds()->where('status', '!=', 'failed')->sum('amount');
    }

    /** Paise still refundable. Zero unless the payment was actually paid. */
    public function refundableAmount(): int
    {
        if (! in_array($this->status, ['paid', 'refunded'], true)) {
            return 0;
        }

        return max(0, $this->amount - $this->refundedAmount());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'session_id');
    }
}
