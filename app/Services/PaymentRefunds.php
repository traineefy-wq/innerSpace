<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\User;
use App\Support\Plans;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Admin refunds: full or partial, never more than what is left, safe against double submits. */
class PaymentRefunds
{
    public function __construct(private RazorpayService $razorpay) {}

    public function refund(User $actor, Payment $payment, int $amount, string $reason): PaymentRefund
    {
        return DB::transaction(function () use ($actor, $payment, $amount, $reason) {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'paid') {
                $this->fail('Only paid payments with an amount left can be refunded.');
            }
            if ($amount < 1) {
                $this->fail('Enter an amount of at least ₹0.01.');
            }
            $refundable = $locked->refundableAmount();
            if ($amount > $refundable) {
                $this->fail('The most you can refund is '.Plans::formatRupees($refundable).'.');
            }

            $live = ! $this->razorpay->isBypass();
            $razorpayId = null;
            $status = 'processed';

            if ($live) {
                if (! $locked->razorpay_payment_id) {
                    $this->fail('This payment has no Razorpay payment id, so it cannot be refunded.');
                }
                try {
                    $result = $this->razorpay->refundPayment($locked->razorpay_payment_id, $amount, ['reason' => mb_substr($reason, 0, 200)]);
                } catch (\Throwable $e) {
                    Log::error('Razorpay refund failed: '.get_class($e));
                    $this->fail('Razorpay could not process this refund. Please try again later.');
                }
                $razorpayId = $result['id'];
                $status = $result['status'] === 'processed' ? 'processed' : 'pending';
            }

            $refund = $locked->refunds()->create([
                'refunded_by' => $actor->id,
                'amount' => $amount,
                'reason' => $reason,
                'razorpay_refund_id' => $razorpayId,
                'status' => $status,
                'mode' => $live ? 'live' : 'bypass',
            ]);

            $this->syncStatus($locked);

            AdminAuditLog::record(
                'payment.refunded',
                'Refunded '.Plans::formatRupees($amount)." on payment #{$locked->id}",
                $locked,
                ['amount' => $amount, 'reason' => $reason, 'mode' => $refund->mode, 'razorpay_refund_id' => $razorpayId]
            );

            return $refund;
        });
    }

    /** Razorpay refund.processed / refund.failed. Unknown refunds (made in the Razorpay dashboard) are recorded as external. */
    public function applyWebhook(string $event, array $entity): void
    {
        $status = $event === 'refund.failed' ? 'failed' : 'processed';
        $refundId = $entity['id'] ?? null;
        $razorpayPaymentId = $entity['payment_id'] ?? null;
        if (! $refundId || ! $razorpayPaymentId) {
            return;
        }

        DB::transaction(function () use ($status, $refundId, $razorpayPaymentId, $entity) {
            $payment = Payment::query()->where('razorpay_payment_id', $razorpayPaymentId)->lockForUpdate()->first();
            if (! $payment) {
                return;
            }

            $refund = $payment->refunds()->where('razorpay_refund_id', $refundId)->first();
            if ($refund) {
                if ($refund->status !== $status) {
                    $refund->update(['status' => $status]);
                }
            } elseif ($status === 'processed') {
                $amount = (int) ($entity['amount'] ?? 0);
                if ($amount >= 1 && $amount <= $payment->refundableAmount()) {
                    $payment->refunds()->create([
                        'amount' => $amount,
                        'reason' => 'Refunded in Razorpay dashboard',
                        'razorpay_refund_id' => $refundId,
                        'status' => 'processed',
                        'mode' => 'external',
                    ]);
                }
            }

            $this->syncStatus($payment);
        });
    }

    /** `refunded` when nothing is left to refund, back to `paid` when something is. Other statuses are untouched. */
    public function syncStatus(Payment $payment): void
    {
        $payment->refresh();
        if (! in_array($payment->status, ['paid', 'refunded'], true)) {
            return;
        }
        $target = $payment->refundableAmount() === 0 ? 'refunded' : 'paid';
        if ($payment->status !== $target) {
            $payment->forceFill(['status' => $target])->save();
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['amount' => $message]);
    }
}
