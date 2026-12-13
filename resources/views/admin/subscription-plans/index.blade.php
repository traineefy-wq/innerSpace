<x-admin-layout title="Subscription plans" active="/admin/subscription-plans">
    <div class="adm-card">
        <div class="adm-toolbar" style="justify-content: space-between;">
            <p class="mb-0" style="max-width: 640px;">Monthly cards shown on the pricing page. They are display-only for now: choosing one tells people subscriptions are not open yet. If you delete every card, the built-in defaults show again.</p>
            <a href="{{ url('/admin/subscription-plans/create') }}" class="adm-btn"><x-icon name="plus" /> New subscription plan</a>
        </div>
        <div class="adm-table-wrap"><table class="adm-table">
            <thead><tr><th>Plan</th><th>Price / month</th><th>Features</th><th>Status</th><th>Order</th><th></th></tr></thead>
            <tbody>
            @forelse ($plans as $plan)
                <tr>
                    <td><strong>{{ $plan->name }}</strong></td>
                    <td>{{ \App\Support\Plans::formatRupees($plan->price_paise) }}</td>
                    <td>{{ count($plan->features) }}</td>
                    <td>
                        @if ($plan->is_active)<span class="adm-badge">Visible</span>@else<span class="adm-badge muted">Hidden</span>@endif
                        @if ($plan->is_recommended)<span class="adm-badge warn">Recommended</span>@endif
                    </td>
                    <td>{{ $plan->sort_order }}</td>
                    <td style="white-space: nowrap;">
                        <a href="{{ url("/admin/subscription-plans/{$plan->id}/edit") }}" class="adm-btn outline sm"><x-icon name="pencil" /> Edit</a>
                        <form method="POST" action="{{ url("/admin/subscription-plans/{$plan->id}") }}" style="display:inline" onsubmit="return confirm('Delete this subscription plan?')">@csrf @method('DELETE')<button type="submit" class="adm-btn outline sm">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No custom subscription plans. The default cards are shown on the pricing page.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</x-admin-layout>
