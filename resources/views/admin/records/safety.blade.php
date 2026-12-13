<x-admin-layout title="Safety queue" active="/admin/safety">
    <div class="adm-card">
        @include('admin.partials.search-bar', ['placeholder' => 'Search trigger text or risk type', 'filterName' => 'risk', 'filterValue' => $risk, 'filterOptions' => ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low']])
        <div class="adm-table-wrap"><table class="adm-table">
            <thead><tr><th>Risk</th><th>User</th><th>Session</th><th>When</th><th>Action</th><th>Trigger text</th></tr></thead>
            <tbody>
            @forelse ($rows as $f)
                <tr>
                    <td><span class="adm-badge {{ $f->risk_level === 'high' ? 'danger' : 'warn' }}">{{ $f->risk_level }}</span> {{ str_replace('_', ' ', $f->risk_type) }}</td>
                    <td>{{ $f->user?->email ?? $f->user_id }}</td>
                    <td style="font-size:12px;">{{ $f->session_id }}</td>
                    <td>{{ $f->created_at?->format('j M Y, g:i A') }}</td>
                    <td>{{ $f->action_taken ?: 'Safety response shown' }}</td>
                    <td>{{ $f->trigger_text ?: 'No trigger text captured' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="adm-empty">No safety flags found.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="adm-pager">{{ $rows->links() }}</div>
    </div>
</x-admin-layout>
