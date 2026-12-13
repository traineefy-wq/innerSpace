<x-admin-layout title="Payments" active="/admin/payments">
    <div class="adm-card">
        @include('admin.partials.search-bar', ['placeholder' => 'Search order id, payment id or user email', 'filterName' => 'status', 'filterValue' => $status, 'filterOptions' => ['created' => 'Created', 'pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded']])
        <div class="adm-table-wrap"><table class="adm-table">
            <thead><tr><th>Amount</th><th>Status</th><th>User</th><th>Order</th><th>Payment</th><th>Date</th></tr></thead>
            <tbody>
            @forelse ($rows as $p)
                <tr>
                    <td><a href="{{ url("/admin/payments/{$p->id}") }}"><strong>{{ \App\Support\Plans::formatRupees($p->amount) }}</strong></a></td>
                    <td><span class="adm-badge {{ in_array($p->status, ['failed']) ? 'danger' : ($p->status === 'refunded' ? 'warn' : '') }}">{{ $p->status }}</span></td>
                    <td>{{ $p->user?->email }}</td>
                    <td>{{ $p->razorpay_order_id }}</td>
                    <td>{{ $p->razorpay_payment_id ?: '—' }}</td>
                    <td>{{ $p->created_at?->format('j M Y, g:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="adm-empty">No payments found.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="adm-pager">{{ $rows->links() }}</div>
    </div>
</x-admin-layout>
