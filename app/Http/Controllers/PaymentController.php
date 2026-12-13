<?php

namespace App\Http\Controllers;

use App\Exceptions\AppException;
use App\Http\Requests\PaymentOrderRequest;
use App\Http\Requests\PaymentVerifyRequest;
use App\Models\Payment;
use App\Services\PaymentRefunds;
use App\Services\RazorpayService;
use App\Support\Plans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->payments()->orderByDesc('created_at')->orderByDesc('id')->get()
        );
    }

    public function createOrder(PaymentOrderRequest $request, RazorpayService $razorpay): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $session = null;
        if (! empty($data['session_id'])) {
            $session = SessionController::findOwned($request, $data['session_id']);
            if ($session->hasPaidPayment()) {
                throw new AppException(409, 'This session is already paid.', 'ALREADY_PAID');
            }
        }

        // The price always comes from config, never from the client. A session fixes its own plan.
        $planKey = $session?->session_type ?? $data['session_type'];
        // A session keeps the price it was created with, so a later plan edit never changes an in-flight order.
        $amount = $session ? $session->price : Plans::pricePaise($planKey);
        if ($amount === null) {
            throw new AppException(422, 'This plan is not available.', 'PLAN_UNAVAILABLE');
        }

        if ($razorpay->isBypass()) {
            return response()->json(['order_id' => null, 'amount' => $amount, 'key' => null, 'mode' => 'bypass']);
        }

        if (! $razorpay->hasKeys()) {
            throw new AppException(503, 'Payments are not configured on the server.', 'PAYMENTS_NOT_CONFIGURED');
        }

        try {
            $order = $razorpay->createOrder($amount, substr((string) $user->id, 0, 8).'-'.time(), [
                'session_type' => $planKey,
                'session_id' => $session?->id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Razorpay order failed: '.get_class($e));
            throw new AppException(502, 'Unable to start payment. Please try again.', 'PAYMENT_ORDER_FAILED');
        }

        $user->payments()->create([
            'session_id' => $session?->id,
            'razorpay_order_id' => $order['id'],
            'amount' => $amount,
            'currency' => 'INR',
            'status' => 'created',
        ]);

        return response()->json(['order_id' => $order['id'], 'amount' => $amount, 'key' => $razorpay->keyId(), 'mode' => 'live']);
    }

    public function verify(PaymentVerifyRequest $request, RazorpayService $razorpay): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        if (! $razorpay->verifySignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            throw new AppException(400, 'Invalid payment signature', 'APP_ERROR');
        }

        $payment = $user->payments()->where('razorpay_order_id', $data['razorpay_order_id'])->first();
        if (! $payment) {
            throw new AppException(404, 'Payment record not found', 'NOT_FOUND');
        }

        // Prefer the session already tied to the order; otherwise an owned session from the request.
        $sessionId = $payment->session_id ?? ($data['session_id'] ?? null);
        $session = $sessionId ? SessionController::findOwned($request, $sessionId) : null;

        // Plan is derived from stored rows, not from the client-supplied session_type.
        $planKey = $session?->session_type ?? ($data['session_type'] ?? null);
        $expected = $session ? $session->price : ($planKey ? Plans::pricePaise($planKey) : null);
        if ($expected === null || $payment->amount !== $expected || $payment->currency !== 'INR') {
            throw new AppException(400, 'Payment amount does not match the selected plan', 'APP_ERROR');
        }

        $payment->forceFill([
            'razorpay_payment_id' => $data['razorpay_payment_id'],
            'status' => 'paid',
            'session_id' => $session?->id ?? $payment->session_id,
        ])->save();

        return response()->json($payment->fresh());
    }

    /** Recovers "paid but never verified" cases. Signature is checked over the raw body. */
    public function webhook(Request $request, RazorpayService $razorpay): JsonResponse
    {
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        if (! $razorpay->verifyWebhook($request->getContent(), $signature)) {
            return response()->json(['error' => 'Invalid signature', 'code' => 'APP_ERROR'], 400);
        }

        $event = $request->input('event');
        if (is_string($event) && in_array($event, ['refund.processed', 'refund.failed'], true)) {
            app(PaymentRefunds::class)->applyWebhook($event, (array) $request->input('payload.refund.entity', []));

            return response()->json(['ok' => true]);
        }
        $entity = $request->input('payload.payment.entity', []);
        $orderId = $entity['order_id'] ?? null;
        $payment = $orderId ? Payment::where('razorpay_order_id', $orderId)->first() : null;

        if ($payment) {
            if ($event === 'payment.captured' && (int) ($entity['amount'] ?? -1) === $payment->amount && ($entity['currency'] ?? 'INR') === $payment->currency) {
                if (! in_array($payment->status, ['paid', 'refunded'], true)) {
                    $payment->forceFill(['status' => 'paid', 'razorpay_payment_id' => $entity['id'] ?? $payment->razorpay_payment_id])->save();
                }
            } elseif ($event === 'payment.failed' && $payment->status !== 'paid') {
                $payment->forceFill(['status' => 'failed', 'razorpay_payment_id' => $entity['id'] ?? $payment->razorpay_payment_id])->save();
            }
        }

        // Always 200 for valid signatures so Razorpay does not retry unknown orders forever.
        return response()->json(['ok' => true]);
    }
}
