<?php

namespace App\Services;

use Razorpay\Api\Api;

class RazorpayService
{
    public static function isUsableKey(?string $value): bool
    {
        $value = trim((string) $value);
        if ($value === '') {
            return false;
        }
        $lower = strtolower($value);
        foreach (['dummy', 'your_', 'local-testing', 'placeholder'] as $needle) {
            if (str_contains($lower, $needle)) {
                return false;
            }
        }

        return true;
    }

    public function hasKeys(): bool
    {
        return self::isUsableKey(config('innerspace.payments.key_id'))
            && self::isUsableKey(config('innerspace.payments.key_secret'));
    }

    /** live | bypass. `auto` resolves to bypass when keys are missing or placeholders. */
    public function mode(): string
    {
        $mode = strtolower((string) config('innerspace.payments.mode', 'auto'));
        if ($mode === 'bypass') {
            return 'bypass';
        }
        if ($mode === 'live') {
            return 'live';
        }

        return $this->hasKeys() ? 'live' : 'bypass';
    }

    public function isBypass(): bool
    {
        return $this->mode() === 'bypass';
    }

    public function keyId(): ?string
    {
        return config('innerspace.payments.key_id');
    }

    /** @return array{id: string} Razorpay order */
    public function createOrder(int $amountPaise, string $receipt, array $notes): array
    {
        $api = new Api(config('innerspace.payments.key_id'), config('innerspace.payments.key_secret'));
        $order = $api->order->create([
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => $receipt,
            'notes' => $notes,
        ]);

        return ['id' => (string) $order['id']];
    }

    /**
     * Refund (part of) a captured payment. Throws on any gateway error.
     *
     * @return array{id: string, status: string}
     */
    public function refundPayment(string $paymentId, int $amountPaise, array $notes = []): array
    {
        $api = new Api(config('innerspace.payments.key_id'), config('innerspace.payments.key_secret'));
        $refund = $api->payment->fetch($paymentId)->refund(['amount' => $amountPaise, 'notes' => $notes]);

        return ['id' => (string) $refund['id'], 'status' => (string) ($refund['status'] ?? 'pending')];
    }

    /** HMAC-SHA256 of "{order}|{payment}" against the key secret; timing-safe. */
    public function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        return $this->hmacMatches($orderId.'|'.$paymentId, $signature, (string) config('innerspace.payments.key_secret'));
    }

    /** Webhook signature over the raw request body. */
    public function verifyWebhook(string $rawBody, string $signature): bool
    {
        return $this->hmacMatches($rawBody, $signature, (string) config('innerspace.payments.webhook_secret'));
    }

    private function hmacMatches(string $payload, string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $payload, $secret);
        if (strlen($expected) !== strlen($signature)) {
            return false;
        }

        return hash_equals($expected, $signature);
    }
}
