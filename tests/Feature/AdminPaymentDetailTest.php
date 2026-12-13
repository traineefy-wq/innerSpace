<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPaymentDetailTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'boss@example.com']);
    }

    private function staff(array $permissions): User
    {
        config(['innerspace.admin_emails' => []]);
        $role = AdminRole::create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'permissions' => $permissions]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function payment(string $status = 'paid'): Payment
    {
        return User::factory()->create(['email' => 'payer@example.com'])->payments()->create([
            'razorpay_order_id' => 'order_DETAIL1', 'razorpay_payment_id' => 'pay_DETAIL1',
            'amount' => 19900, 'currency' => 'INR', 'status' => $status,
        ]);
    }

    public function test_detail_page_shows_payment_facts(): void
    {
        $payment = $this->payment();

        $this->actingAs($this->admin())->get("/admin/payments/{$payment->id}")
            ->assertOk()->assertSee('order_DETAIL1')->assertSee('pay_DETAIL1')->assertSee('payer@example.com')->assertSee('₹199');
    }

    public function test_refund_creates_row_and_redirects(): void
    {
        $payment = $this->payment();

        $this->actingAs($this->admin())->post("/admin/payments/{$payment->id}/refund", ['amount_rupees' => '50.50', 'reason' => 'Goodwill'])
            ->assertRedirect("/admin/payments/{$payment->id}");

        $this->assertDatabaseHas('payment_refunds', ['payment_id' => $payment->id, 'amount' => 5050, 'reason' => 'Goodwill', 'mode' => 'bypass']);
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_full_refund_marks_payment_refunded(): void
    {
        $payment = $this->payment();

        $this->actingAs($this->admin())->post("/admin/payments/{$payment->id}/refund", ['amount_rupees' => '199', 'reason' => 'Requested'])->assertRedirect();

        $this->assertSame('refunded', $payment->fresh()->status);
    }

    public function test_invalid_amounts_are_rejected(): void
    {
        $payment = $this->payment();
        $admin = $this->admin();

        foreach (['0', 'abc', '1.234', '-5', '200', ''] as $bad) {
            $this->actingAs($admin)->post("/admin/payments/{$payment->id}/refund", ['amount_rupees' => $bad, 'reason' => 'x'])
                ->assertSessionHasErrors();
        }
        $this->actingAs($admin)->post("/admin/payments/{$payment->id}/refund", ['amount_rupees' => '10', 'reason' => ''])->assertSessionHasErrors('reason');
        $this->assertSame(0, $payment->refunds()->count());
    }

    public function test_refund_needs_refund_permission_and_form_is_hidden(): void
    {
        $payment = $this->payment();
        $viewer = $this->staff(['payments.view']);

        $this->actingAs($viewer)->get("/admin/payments/{$payment->id}")->assertOk()->assertDontSee('Issue refund');
        $this->actingAs($viewer)->post("/admin/payments/{$payment->id}/refund", ['amount_rupees' => '10', 'reason' => 'x'])->assertStatus(403);

        $finance = $this->staff(['payments.view', 'payments.refund']);
        $this->actingAs($finance)->get("/admin/payments/{$payment->id}")->assertOk()->assertSee('Issue refund');
    }

    public function test_detail_requires_view_permission_and_404s_unknown(): void
    {
        $payment = $this->payment();

        $this->actingAs($this->staff(['users.view']))->get("/admin/payments/{$payment->id}")->assertStatus(403);
        $this->actingAs($this->admin())->get('/admin/payments/999999')->assertNotFound();
    }

    public function test_refund_reason_is_escaped(): void
    {
        $payment = $this->payment();
        $admin = $this->admin();
        $this->actingAs($admin)->post("/admin/payments/{$payment->id}/refund", ['amount_rupees' => '10', 'reason' => '<script>alert(1)</script>']);

        $this->actingAs($admin)->get("/admin/payments/{$payment->id}")
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_refund_form_hidden_when_nothing_left(): void
    {
        $payment = $this->payment();
        $admin = $this->admin();
        $this->actingAs($admin)->post("/admin/payments/{$payment->id}/refund", ['amount_rupees' => '199', 'reason' => 'All']);

        $this->actingAs($admin)->get("/admin/payments/{$payment->id}")->assertOk()->assertDontSee('Issue refund')->assertSee('Fully refunded');
    }
}
