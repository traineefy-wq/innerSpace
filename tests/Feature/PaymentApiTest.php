<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentApiTest extends TestCase
{
    use RefreshDatabase;

    private function sign(string $order, string $payment, string $secret = 'secret_abcdef123456'): string
    {
        return hash_hmac('sha256', "{$order}|{$payment}", $secret);
    }

    private function fakeOrders(string $orderId = 'order_test_1'): void
    {
        $mock = \Mockery::mock(RazorpayService::class)->makePartial();
        $mock->shouldReceive('createOrder')->andReturnUsing(function (int $amount) use ($orderId) {
            $this->amountSeen = $amount;

            return ['id' => $orderId];
        });
        $this->app->instance(RazorpayService::class, $mock);
    }

    public ?int $amountSeen = null;

    public function test_bypass_mode_when_keys_missing(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_deep');
        $this->actingAs($user)->postJson('/api/payments/create-order', ['session_type' => 'text_deep', 'session_id' => $session->id])
            ->assertOk()->assertJson(['order_id' => null, 'amount' => 19900, 'key' => null, 'mode' => 'bypass']);
        $this->assertSame(0, Payment::count());
    }

    public function test_dummy_key_is_bypass_even_in_auto_mode(): void
    {
        config(['innerspace.payments.key_id' => 'rzp_dummy_key', 'innerspace.payments.key_secret' => 'dummy_secret']);
        $this->assertTrue(app(RazorpayService::class)->isBypass());
    }

    public function test_create_order_uses_server_side_price_not_client_value(): void
    {
        $this->liveRazorpay();
        $this->fakeOrders();
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'voice_quick');

        // Client claims the cheap plan; the session's own plan decides.
        $res = $this->actingAs($user)->postJson('/api/payments/create-order', ['session_type' => 'text_quick', 'session_id' => $session->id, 'amount' => 1])
            ->assertOk()->assertJson(['order_id' => 'order_test_1', 'amount' => 29900, 'key' => 'rzp_test_abcdef123456', 'mode' => 'live']);

        $this->assertSame(29900, $this->amountSeen);
        $this->assertDatabaseHas('payments', ['razorpay_order_id' => 'order_test_1', 'amount' => 29900, 'currency' => 'INR', 'status' => 'created', 'session_id' => $session->id]);
        $this->assertArrayNotHasKey('key_secret', $res->json());
    }

    public function test_create_order_rejects_foreign_session(): void
    {
        $this->liveRazorpay();
        $this->fakeOrders();
        $session = $this->makeSession(User::factory()->create());
        $this->actingAs(User::factory()->create())->postJson('/api/payments/create-order', ['session_type' => 'text_quick', 'session_id' => $session->id])->assertStatus(404);
    }

    private function orderFor(User $user, string $type = 'text_quick', int $amount = 5000): array
    {
        $session = $this->makeSession($user, $type);
        $payment = $user->payments()->create(['session_id' => $session->id, 'razorpay_order_id' => 'order_X', 'amount' => $amount, 'currency' => 'INR', 'status' => 'created']);

        return [$session, $payment];
    }

    public function test_verify_marks_paid(): void
    {
        $this->liveRazorpay();
        $user = User::factory()->create();
        [$session, $payment] = $this->orderFor($user);

        $this->actingAs($user)->postJson('/api/payments/verify', [
            'razorpay_order_id' => 'order_X', 'razorpay_payment_id' => 'pay_X',
            'razorpay_signature' => $this->sign('order_X', 'pay_X'), 'session_type' => 'text_quick', 'session_id' => $session->id,
        ])->assertOk()->assertJson(['status' => 'paid', 'razorpay_payment_id' => 'pay_X']);

        $this->assertTrue($session->hasPaidPayment());
    }

    public function test_verify_rejects_bad_signature(): void
    {
        $this->liveRazorpay();
        $user = User::factory()->create();
        $this->orderFor($user);
        $this->actingAs($user)->postJson('/api/payments/verify', [
            'razorpay_order_id' => 'order_X', 'razorpay_payment_id' => 'pay_X', 'razorpay_signature' => 'deadbeef', 'session_type' => 'text_quick',
        ])->assertStatus(400)->assertJson(['error' => 'Invalid payment signature']);
        $this->assertSame('created', Payment::first()->status);
    }

    public function test_verify_rejects_missing_secret(): void
    {
        $this->liveRazorpay();
        config(['innerspace.payments.key_secret' => '']);
        $user = User::factory()->create();
        $this->orderFor($user);
        $this->actingAs($user)->postJson('/api/payments/verify', [
            'razorpay_order_id' => 'order_X', 'razorpay_payment_id' => 'pay_X', 'razorpay_signature' => $this->sign('order_X', 'pay_X', ''),
        ])->assertStatus(400);
    }

    public function test_verify_rejects_amount_that_does_not_match_the_sessions_plan(): void
    {
        $this->liveRazorpay();
        $user = User::factory()->create();
        // Session is voice_deep (34900) but the stored order was only ₹50.
        [$session] = $this->orderFor($user, 'voice_deep', 5000);

        $this->actingAs($user)->postJson('/api/payments/verify', [
            'razorpay_order_id' => 'order_X', 'razorpay_payment_id' => 'pay_X',
            'razorpay_signature' => $this->sign('order_X', 'pay_X'), 'session_type' => 'text_quick', 'session_id' => $session->id,
        ])->assertStatus(400)->assertJson(['error' => 'Payment amount does not match the selected plan']);
        $this->assertSame('created', Payment::first()->status);
    }

    public function test_verify_rejects_someone_elses_payment(): void
    {
        $this->liveRazorpay();
        $owner = User::factory()->create();
        $this->orderFor($owner);
        $this->actingAs(User::factory()->create())->postJson('/api/payments/verify', [
            'razorpay_order_id' => 'order_X', 'razorpay_payment_id' => 'pay_X', 'razorpay_signature' => $this->sign('order_X', 'pay_X'), 'session_type' => 'text_quick',
        ])->assertStatus(404)->assertJson(['error' => 'Payment record not found']);
    }

    public function test_payments_list_is_scoped_to_user(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->orderFor($a);
        $this->actingAs($b)->getJson('/api/payments')->assertOk()->assertJsonCount(0);
        $this->actingAs($a)->getJson('/api/payments')->assertOk()->assertJsonCount(1);
    }

    public function test_webhook_requires_valid_signature_and_marks_paid(): void
    {
        $this->liveRazorpay();
        $user = User::factory()->create();
        [, $payment] = $this->orderFor($user);

        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_W', 'order_id' => 'order_X', 'amount' => 5000, 'currency' => 'INR']]]]);

        $this->call('POST', '/webhooks/razorpay', [], [], [], ['HTTP_X-Razorpay-Signature' => 'bad', 'CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);
        $this->assertSame('created', $payment->fresh()->status);

        $sig = hash_hmac('sha256', $body, 'whsec_abcdef123456');
        $this->call('POST', '/webhooks/razorpay', [], [], [], ['HTTP_X-Razorpay-Signature' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->assertSame(['paid', 'pay_W'], [$payment->fresh()->status, $payment->fresh()->razorpay_payment_id]);
    }

    public function test_webhook_does_not_downgrade_paid_payment_on_failure_event(): void
    {
        $this->liveRazorpay();
        $user = User::factory()->create();
        [, $payment] = $this->orderFor($user);
        $payment->forceFill(['status' => 'paid'])->save();

        $body = json_encode(['event' => 'payment.failed', 'payload' => ['payment' => ['entity' => ['id' => 'pay_F', 'order_id' => 'order_X']]]]);
        $sig = hash_hmac('sha256', $body, 'whsec_abcdef123456');
        $this->call('POST', '/webhooks/razorpay', [], [], [], ['HTTP_X-Razorpay-Signature' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
    }
}
