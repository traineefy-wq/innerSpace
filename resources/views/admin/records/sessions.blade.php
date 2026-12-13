<x-admin-layout title="Sessions" active="/admin/sessions">
    <div class="adm-card">
        @include('admin.partials.search-bar', ['placeholder' => 'Search user email or session id', 'filterName' => 'status', 'filterValue' => $status, 'filterOptions' => ['created' => 'Created', 'active' => 'Active', 'completed' => 'Completed', 'flagged' => 'Flagged']])
        <div class="adm-table-wrap"><table class="adm-table">
            <thead><tr><th>Plan</th><th>Status</th><th>User</th><th>Price</th><th>Started</th><th>Created</th></tr></thead>
            <tbody>
            @forelse ($rows as $s)
                <tr>
                    <td>{{ \App\Support\Plans::name($s->session_type) }}</td>
                    <td><span class="adm-badge {{ $s->status === 'flagged' ? 'danger' : '' }}">{{ $s->status }}</span></td>
                    <td>{{ $s->user?->email }}</td>
                    <td>{{ \App\Support\Plans::formatRupees($s->price) }}</td>
                    <td>{{ $s->started_at?->format('j M, g:i A') ?? '—' }}</td>
                    <td>{{ $s->created_at?->format('j M Y, g:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="adm-empty">No sessions found.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="adm-pager">{{ $rows->links() }}</div>
    </div>
</x-admin-layout>
