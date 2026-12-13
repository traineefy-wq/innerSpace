<x-admin-layout title="Dashboard" active="/admin">
    <div class="adm-stats">
        <div class="adm-stat"><span class="ico"><x-icon name="users" /></span><div><p class="lbl">Total users</p><p class="num">{{ number_format($stats['users']) }}</p></div></div>
        <div class="adm-stat"><span class="ico green"><x-icon name="message-circle" /></span><div><p class="lbl">Total sessions</p><p class="num">{{ number_format($stats['sessions']) }}</p></div></div>
        @if ($canMoney)
            <div class="adm-stat"><span class="ico"><x-icon name="credit-card" /></span><div><p class="lbl">Revenue</p><p class="num">{{ \App\Support\Plans::formatRupees($stats['revenue']) }}</p></div></div>
        @endif
        @if ($canSafety)
            <div class="adm-stat"><span class="ico red"><x-icon name="shield-alert" /></span><div><p class="lbl">Safety flags</p><p class="num">{{ number_format($stats['flags']) }}</p></div></div>
        @endif
    </div>

    @if ($canAnalytics)
        <div class="adm-grid-2">
            <x-admin.bar-chart :series="$signups" label="Signups" />
            <x-admin.bar-chart :series="$sessionsDaily" label="Sessions started" />
            @if ($canMoney)
                <x-admin.bar-chart :series="$revenueDaily" label="Paid revenue (before refunds)" :money="true" />
            @endif
            <div class="adm-card">
                <h2>Sessions by type</h2>
                <table class="adm-table">
                    @foreach ($byType as $key => $count)
                        <tr><td>{{ \App\Support\Plans::name($key) }}</td><td style="text-align:right; font-weight:700;">{{ number_format($count) }}</td></tr>
                    @endforeach
                </table>
            </div>
        </div>
    @endif

    <div class="adm-grid-2">
        @if ($canMoney)
            <div class="adm-card">
                <h2>Recent payments</h2>
                <div class="adm-table-wrap"><table class="adm-table">
                    @forelse ($payments as $p)
                        <tr><td>{{ \App\Support\Plans::formatRupees($p->amount) }}</td><td><span class="adm-badge">{{ $p->status }}</span></td><td>{{ $p->user?->email }}</td><td>{{ $p->created_at?->format('j M, g:i A') }}</td></tr>
                    @empty
                        <tr><td class="adm-empty">No payments yet.</td></tr>
                    @endforelse
                </table></div>
            </div>
        @endif
        @if ($canSafety)
            <div class="adm-card">
                <h2>Latest safety flags</h2>
                <div class="adm-table-wrap"><table class="adm-table">
                    @forelse ($flags as $f)
                        <tr><td><span class="adm-badge {{ $f->risk_level === 'high' ? 'danger' : 'warn' }}">{{ $f->risk_level }}</span></td><td>{{ str_replace('_', ' ', $f->risk_type) }}</td><td>{{ $f->created_at?->format('j M, g:i A') }}</td></tr>
                    @empty
                        <tr><td class="adm-empty">No safety flags yet.</td></tr>
                    @endforelse
                </table></div>
            </div>
        @endif
    </div>
</x-admin-layout>
