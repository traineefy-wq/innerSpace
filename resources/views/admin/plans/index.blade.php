<x-admin-layout title="Plans" active="/admin/plans">
    <div class="adm-card">
        <div class="adm-toolbar" style="justify-content: space-between;">
            <p class="mb-0" style="max-width: 640px;">One-time session plans shown on the landing and pricing pages. Changing a price affects new purchases only. Sessions already created keep the price they were booked at.</p>
            <a href="{{ url('/admin/plans/create') }}" class="adm-btn"><x-icon name="plus" /> New plan</a>
        </div>
        <div class="adm-table-wrap"><table class="adm-table">
            <thead><tr><th>Plan</th><th>Type</th><th>Price</th><th>Status</th><th>Order</th><th>Sessions</th><th></th></tr></thead>
            <tbody>
            @foreach ($plans as $plan)
                <tr>
                    <td><strong>{{ $plan->name }}</strong><br><small>{{ $plan->key }}</small></td>
                    <td>{{ $plan->isVoice() ? 'Voice' : 'Text' }} · {{ \App\Support\Plans::limitLabel($plan->only(['message_limit', 'voice_turn_limit'])) }}</td>
                    <td>{{ \App\Support\Plans::formatRupees($plan->price_paise) }}</td>
                    <td>
                        @if ($plan->is_active)<span class="adm-badge">Active</span>@else<span class="adm-badge muted">Archived</span>@endif
                        @if ($plan->is_popular)<span class="adm-badge warn">Most popular</span>@endif
                    </td>
                    <td>{{ $plan->sort_order }}</td>
                    <td>{{ number_format($sessionCounts[$plan->key] ?? 0) }}</td>
                    <td style="white-space: nowrap;">
                        <a href="{{ url("/admin/plans/{$plan->id}/edit") }}" class="adm-btn outline sm"><x-icon name="pencil" /> Edit</a>
                        @if ($plan->is_active)
                            <form method="POST" action="{{ url("/admin/plans/{$plan->id}/archive") }}" style="display:inline" onsubmit="return confirm('Archive this plan? It will be hidden from new purchases.')">@csrf<button type="submit" class="adm-btn outline sm">Archive</button></form>
                        @else
                            <form method="POST" action="{{ url("/admin/plans/{$plan->id}/restore") }}" style="display:inline">@csrf<button type="submit" class="adm-btn outline sm">Restore</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </div>
</x-admin-layout>
