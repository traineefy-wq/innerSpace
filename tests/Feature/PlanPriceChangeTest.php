<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use App\Services\PlanCatalog;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanPriceChangeTest extends TestCase
{
    use RefreshDatabase;

    public ?int $amountSeen = null;

    private function fakeOrders(string $orderId = 'order_pc_1'): void
    {
        $mock = \Mockery::mock(RazorpayService::class)->makePartial();
        $mock->shouldReceive('createOrder')->andReturnUsing(function (int $amount) use ($orderId) {
            $this->amountSeen = $amount;

            return ['id' => $orderId];
        });
        $this->app->instance(RazorpayService::class, $mock);
    }

    private function sign(string $order, string $payment): string
    {
        return hash_hmac('sha256', "{$order}|{$payment}", 'secret_abcdef123456');
    }

    private function changePrice(string $key, int $paise, bool $active = true): void
    {
        Plan::where('key', $key)->update(['price_paise' => $paise, 'is_active' => $active]);
        app(PlanCatalog::class)->flush();
    }

    public function test_order_uses_session_price_after_price_change(): void
    {
        $this->liveRazorpay();
        $this->fakeOrders();
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_quick'); // snapshot 5000
        $this->changePrice('text_quick', 9900);

        $this->actingAs($user)->postJson('/api/payments/create-order', ['session_type' => 'text_quick', 'session_id' => $session->id])
            ->assertOk()->assertJson(['amount' => 5000]);

        $this->assertSame(5000, $this->amountSeen);
    }

    public function test_verify_still_succeeds_when_price_changed_during_checkout(): void
    {
        $this->liveRazorpay();
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_quick');
        $user->payments()->create(['session_id' => $session->id, 'razorpay_order_id' => 'order_pc_2', 'amount' => 5000, 'currency' => 'INR', 'status' => 'created']);
        $this->changePrice('text_quick', 9900);

        $this->actingAs($user)->postJson('/api/payments/verify', [
            'razorpay_order_id' => 'order_pc_2', 'razorpay_payment_id' => 'pay_pc_2',
            'razorpay_signature' => $this->sign('order_pc_2', 'pay_pc_2'), 'session_type' => 'text_quick', 'session_id' => $session->id,
        ])->assertOk()->assertJson(['status' => 'paid']);
    }

    public function test_verify_works_for_archived_plan_with_existing_session(): void
    {
        $this->liveRazorpay();
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_quick');
        $user->payments()->create(['session_id' => $session->id, 'razorpay_order_id' => 'order_pc_3', 'amount' => 5000, 'currency' => 'INR', 'status' => 'created']);
        $this->changePrice('text_quick', 5000, active: false);

        $this->actingAs($user)->postJson('/api/payments/verify', [
            'razorpay_order_id' => 'order_pc_3', 'razorpay_payment_id' => 'pay_pc_3',
            'razorpay_signature' => $this->sign('order_pc_3', 'pay_pc_3'), 'session_type' => 'text_quick', 'session_id' => $session->id,
        ])->assertOk()->assertJson(['status' => 'paid']);
    }

    public function test_create_order_for_archived_plan_with_session_still_works(): void
    {
        $this->liveRazorpay();
        $this->fakeOrders('order_pc_4');
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_quick');
        $this->changePrice('text_quick', 5000, active: false);

        $this->actingAs($user)->postJson('/api/payments/create-order', ['session_type' => 'text_quick', 'session_id' => $session->id])
            ->assertOk()->assertJson(['order_id' => 'order_pc_4', 'amount' => 5000]);
    }

    public function test_create_order_for_archived_plan_without_session_is_unavailable(): void
    {
        $this->liveRazorpay();
        $this->fakeOrders();
        $this->changePrice('text_quick', 5000, active: false);

        $this->actingAs(User::factory()->create())->postJson('/api/payments/create-order', ['session_type' => 'text_quick'])
            ->assertStatus(422)->assertJson(['code' => 'PLAN_UNAVAILABLE']);
    }

    public function test_stored_amount_not_matching_session_price_is_still_rejected(): void
    {
        $this->liveRazorpay();
        $user = User::factory()->create();
        $session = $this->makeSession($user, 'text_quick');
        $user->payments()->create(['session_id' => $session->id, 'razorpay_order_id' => 'order_pc_5', 'amount' => 100, 'currency' => 'INR', 'status' => 'created']);

        $this->actingAs($user)->postJson('/api/payments/verify', [
            'razorpay_order_id' => 'order_pc_5', 'razorpay_payment_id' => 'pay_pc_5',
            'razorpay_signature' => $this->sign('order_pc_5', 'pay_pc_5'), 'session_type' => 'text_quick', 'session_id' => $session->id,
        ])->assertStatus(400);
    }

    public function test_unknown_plan_key_is_rejected_on_order(): void
    {
        $this->liveRazorpay();
        $this->actingAs(User::factory()->create())->postJson('/api/payments/create-order', ['session_type' => 'nope_plan'])->assertStatus(422);
    }
}
