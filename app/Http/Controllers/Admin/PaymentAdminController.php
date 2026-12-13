<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RefundRequest;
use App\Models\Payment;
use App\Services\PaymentRefunds;
use App\Support\Plans;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentAdminController extends Controller
{
    public function show(Payment $payment): View
    {
        $payment->load(['user:id,name,email', 'session:id,session_type,status', 'refunds.actor:id,email']);

        return view('admin.payments.show', ['payment' => $payment]);
    }

    public function refund(RefundRequest $request, Payment $payment, PaymentRefunds $refunds): RedirectResponse
    {
        $amount = $request->amountPaise();
        $refunds->refund($request->user(), $payment, $amount, $request->validated()['reason']);

        return redirect("/admin/payments/{$payment->id}")->with('status', Plans::formatRupees($amount).' refund recorded.');
    }
}
