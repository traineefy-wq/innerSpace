@php
$canRefund = auth()->user()->hasPermission('payments.refund');
$refundable = $payment->refundableAmount();
$fmt = fn (int $p) => \App\Support\Plans::formatRupees($p);
@endphp
<x-admin-layout :title="'Payment #'.$payment->id" active="/admin/payments">
    <p><a href="{{ url('/admin/payments') }}" class="adm-link-dark">← All payments</a></p>

    <div class="adm-grid-2">
        <div class="adm-card">
            <h2>Payment</h2>
            <table class="adm-table"><tbody>
                <tr><td>Amount</td><td><strong>{{ $fmt($payment->amount) }}</strong> {{ $payment->currency }}</td></tr>
                <tr><td>Status</td><td><span class="adm-badge {{ $payment->status === 'failed' ? 'danger' : ($payment->status === 'refunded' ? 'warn' : '') }}">{{ $payment->status }}</span></td></tr>
                <tr><td>User</td><td>@if ($payment->user)<a href="{{ url('/admin/users/'.$payment->user->id) }}">{{ $payment->user->email }}</a>@else — @endif</td></tr>
                <tr><td>Session</td><td>@if ($payment->session){{ \App\Support\Plans::name($payment->session->session_type) }} · {{ $payment->session->status }}@else — @endif</td></tr>
                <tr><td>Razorpay order</td><td>{{ $payment->razorpay_order_id }}</td></tr>
                <tr><td>Razorpay payment</td><td>{{ $payment->razorpay_payment_id ?: '—' }}</td></tr>
                <tr><td>Created</td><td>{{ $payment->created_at?->format('j M Y, g:i A') }}</td></tr>
                <tr><td>Refunded so far</td><td>{{ $fmt($payment->refundedAmount()) }}</td></tr>
                <tr><td>Still refundable</td><td>{{ $fmt($refundable) }}</td></tr>
            </tbody></table>
        </div>

        <div class="adm-card">
            <h2>Refund</h2>
            @if ($payment->status === 'refunded')
                <p class="mb-0">Fully refunded. Nothing left to refund.</p>
            @elseif ($payment->status !== 'paid')
                <p class="mb-0">Only paid payments can be refunded.</p>
            @elseif ($canRefund && $refundable > 0)
                <form method="POST" action="{{ url("/admin/payments/{$payment->id}/refund") }}" onsubmit="return confirm('Issue this refund? This cannot be undone.')">
                    @csrf
                    <div class="adm-field">
                        <label for="amount_rupees">Amount (₹)</label>
                        <input id="amount_rupees" type="text" inputmode="decimal" name="amount_rupees" value="{{ old('amount_rupees', rtrim(rtrim(number_format($refundable / 100, 2, '.', ''), '0'), '.')) }}" required>
                        <small>Up to {{ $fmt($refundable) }}. Leave as is for a full refund.</small>
                    </div>
                    <div class="adm-field">
                        <label for="reason">Reason</label>
                        <input id="reason" type="text" name="reason" value="{{ old('reason') }}" maxlength="255" required>
                    </div>
                    <button type="submit" class="adm-btn danger">Issue refund</button>
                </form>
                @if (app(\App\Services\RazorpayService::class)->isBypass())
                    <p class="mt-3 mb-0" style="font-size:13px;">Razorpay is not configured, so this will be recorded as a test refund. Nothing is sent to Razorpay.</p>
                @endif
            @else
                <p class="mb-0">You can view this payment but do not have permission to issue refunds.</p>
            @endif
        </div>
    </div>

    <div class="adm-card">
        <h2>Refund history</h2>
        <div class="adm-table-wrap"><table class="adm-table">
            <thead><tr><th>When</th><th>Amount</th><th>Status</th><th>Mode</th><th>By</th><th>Reason</th></tr></thead>
            <tbody>
            @forelse ($payment->refunds as $r)
                <tr>
                    <td>{{ $r->created_at?->format('j M Y, g:i A') }}</td>
                    <td>{{ $fmt($r->amount) }}</td>
                    <td><span class="adm-badge {{ $r->status === 'failed' ? 'danger' : ($r->status === 'pending' ? 'warn' : '') }}">{{ $r->status }}</span></td>
                    <td>{{ $r->mode === 'bypass' ? 'Test refund' : ($r->mode === 'external' ? 'Razorpay dashboard' : 'Razorpay') }}</td>
                    <td>{{ $r->actor?->email ?? '—' }}</td>
                    <td>{{ $r->reason }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="adm-empty">No refunds yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</x-admin-layout>
