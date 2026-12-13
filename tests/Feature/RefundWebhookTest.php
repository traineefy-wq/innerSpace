<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefundWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function payment(): Payment
    {
        return User::factory()->create()->payments()->create([
            'razorpay_order_id' => 'order_W1', 'razorpay_payment_id' => 'pay_W1',
            'amount' => 19900, 'currency' => 'INR', 'status' => 'paid',
        ]);
    }

    private function send(string $event, array $entity, ?string $signature = null)
    {
        $this->liveRazorpay();
        $body = json_encode(['event' => $event, 'payload' => ['refund' => ['entity' => $entity]]]);
        $sig = $signature ?? hash_hmac('sha256', $body, 'whsec_abcdef123456');

        return $this->call('POST', '/webhooks/razorpay', [], [], [], ['HTTP_X-Razorpay-Signature' => $sig, 'CONTENT_TYPE' => 'application/json'], $body);
    }

    public function test_processed_event_settles_a_pending_refund(): void
    {
        $payment = $this->payment();
        $refund = $payment->refunds()->create(['amount' => 5000, 'reason' => 'x', 'razorpay_refund_id' => 'rfnd_1', 'status' => 'pending', 'mode' => 'live']);

        $this->send('refund.processed', ['id' => 'rfnd_1', 'payment_id' => 'pay_W1', 'amount' => 5000, 'status' => 'processed'])->assertOk();

        $this->assertSame('processed', $refund->fresh()->status);
    }

    public function test_failed_event_after_full_refund_returns_payment_to_paid(): void
    {
        $payment = $this->payment();
        $payment->refunds()->create(['amount' => 19900, 'reason' => 'x', 'razorpay_refund_id' => 'rfnd_2', 'status' => 'pending', 'mode' => 'live']);
        $payment->forceFill(['status' => 'refunded'])->save();

        $this->send('refund.failed', ['id' => 'rfnd_2', 'payment_id' => 'pay_W1', 'amount' => 19900, 'status' => 'failed'])->assertOk();

        $this->assertSame('failed', PaymentRefund::where('razorpay_refund_id', 'rfnd_2')->first()->status);
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_unknown_refund_from_dashboard_is_recorded_as_external(): void
    {
        $payment = $this->payment();

        $this->send('refund.processed', ['id' => 'rfnd_ext', 'payment_id' => 'pay_W1', 'amount' => 19900, 'status' => 'processed'])->assertOk();

        $this->assertDatabaseHas('payment_refunds', ['payment_id' => $payment->id, 'razorpay_refund_id' => 'rfnd_ext', 'mode' => 'external', 'amount' => 19900, 'status' => 'processed']);
        $this->assertSame('refunded', $payment->fresh()->status);
    }

    public function test_replayed_event_does_not_duplicate(): void
    {
        $this->payment();
        $entity = ['id' => 'rfnd_dup', 'payment_id' => 'pay_W1', 'amount' => 5000, 'status' => 'processed'];

        $this->send('refund.processed', $entity)->assertOk();
        $this->send('refund.processed', $entity)->assertOk();

        $this->assertSame(1, PaymentRefund::where('razorpay_refund_id', 'rfnd_dup')->count());
    }

    public function test_external_refund_larger_than_remaining_is_ignored(): void
    {
        $payment = $this->payment();

        $this->send('refund.processed', ['id' => 'rfnd_big', 'payment_id' => 'pay_W1', 'amount' => 999999, 'status' => 'processed'])->assertOk();

        $this->assertSame(0, $payment->refunds()->count());
    }

    public function test_bad_signature_and_unknown_payment(): void
    {
        $this->payment();

        $this->send('refund.processed', ['id' => 'rfnd_x', 'payment_id' => 'pay_W1', 'amount' => 100, 'status' => 'processed'], 'bad')->assertStatus(400);
        $this->send('refund.processed', ['id' => 'rfnd_y', 'payment_id' => 'pay_NOPE', 'amount' => 100, 'status' => 'processed'])->assertOk();
        $this->assertSame(0, PaymentRefund::count());
    }
}
