<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminApiController;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentRefunds;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentRefundServiceTest extends TestCase
{
    use RefreshDatabase;

    private function payment(string $status = 'paid', int $amount = 19900, ?string $paymentId = 'pay_1'): Payment
    {
        $user = User::factory()->create();

        return $user->payments()->create([
            'razorpay_order_id' => 'order_'.uniqid(), 'razorpay_payment_id' => $paymentId,
            'amount' => $amount, 'currency' => 'INR', 'status' => $status,
        ]);
    }

    private function actor(): User
    {
        return User::factory()->create();
    }

    private function mockRazorpay(callable $refund): void
    {
        $mock = \Mockery::mock(RazorpayService::class)->makePartial();
        $mock->shouldReceive('refundPayment')->andReturnUsing($refund);
        $this->app->instance(RazorpayService::class, $mock);
    }

    public function test_partial_refund_keeps_paid_and_full_sum_marks_refunded(): void
    {
        $payment = $this->payment();
        $service = app(PaymentRefunds::class);

        $service->refund($this->actor(), $payment, 5000, 'Goodwill');
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(14900, $payment->fresh()->refundableAmount());

        $service->refund($this->actor(), $payment->fresh(), 14900, 'Rest');
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame(0, $payment->fresh()->refundableAmount());
    }

    public function test_over_refund_is_rejected_and_nothing_is_stored(): void
    {
        $payment = $this->payment();
        app(PaymentRefunds::class)->refund($this->actor(), $payment, 19000, 'First');

        try {
            app(PaymentRefunds::class)->refund($this->actor(), $payment->fresh(), 1000, 'Too much');
            $this->fail('expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }
        $this->assertSame(1, $payment->refunds()->count());
    }

    public function test_only_paid_payments_can_be_refunded(): void
    {
        foreach (['created', 'pending', 'failed'] as $status) {
            $payment = $this->payment($status);
            try {
                app(PaymentRefunds::class)->refund($this->actor(), $payment, 100, 'x');
                $this->fail("expected rejection for {$status}");
            } catch (ValidationException) {
                $this->assertSame(0, $payment->refunds()->count());
            }
        }
    }

    public function test_zero_and_negative_amounts_are_rejected(): void
    {
        $payment = $this->payment();
        foreach ([0, -5] as $bad) {
            $this->expectException(ValidationException::class);
            app(PaymentRefunds::class)->refund($this->actor(), $payment, $bad, 'x');
        }
    }

    public function test_live_mode_calls_razorpay_and_stores_refund_id(): void
    {
        $this->liveRazorpay();
        $seen = [];
        $this->mockRazorpay(function ($paymentId, $amount, $notes = []) use (&$seen) {
            $seen = [$paymentId, $amount];

            return ['id' => 'rfnd_123', 'status' => 'processed'];
        });
        $payment = $this->payment();

        $refund = app(PaymentRefunds::class)->refund($this->actor(), $payment, 5000, 'Requested');

        $this->assertSame(['pay_1', 5000], $seen);
        $this->assertSame('rfnd_123', $refund->razorpay_refund_id);
        $this->assertSame('processed', $refund->status);
        $this->assertSame('live', $refund->mode);
    }

    public function test_razorpay_failure_stores_nothing_and_keeps_status(): void
    {
        $this->liveRazorpay();
        $this->mockRazorpay(fn () => throw new \RuntimeException('gateway down'));
        $payment = $this->payment();

        try {
            app(PaymentRefunds::class)->refund($this->actor(), $payment, 5000, 'x');
            $this->fail('expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Razorpay could not process', $e->errors()['amount'][0]);
        }
        $this->assertSame(0, $payment->refunds()->count());
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_live_payment_without_razorpay_payment_id_is_rejected(): void
    {
        $this->liveRazorpay();
        $payment = $this->payment('paid', 19900, null);

        $this->expectException(ValidationException::class);
        app(PaymentRefunds::class)->refund($this->actor(), $payment, 100, 'x');
    }

    public function test_bypass_mode_records_a_test_refund_without_calling_razorpay(): void
    {
        $mock = \Mockery::mock(RazorpayService::class)->makePartial();
        $mock->shouldNotReceive('refundPayment');
        $this->app->instance(RazorpayService::class, $mock);
        $payment = $this->payment('paid', 19900, null);

        $refund = app(PaymentRefunds::class)->refund($this->actor(), $payment, 19900, 'Local test');

        $this->assertSame('bypass', $refund->mode);
        $this->assertSame('processed', $refund->status);
        $this->assertSame('refunded', $payment->fresh()->status);
    }

    public function test_audit_row_is_written_and_revenue_is_net_of_refunds(): void
    {
        $payment = $this->payment();
        $actor = $this->actor();
        $this->actingAs($actor);

        app(PaymentRefunds::class)->refund($actor, $payment, 5000, 'Goodwill');

        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'payment.refunded', 'user_id' => $actor->id]);
        $this->assertSame(14900, AdminApiController::totals()['revenue']);
    }
}
