<x-admin-layout title="Audit log" active="/admin/audit">
    <div class="adm-card">
        <form method="GET" class="adm-toolbar">
            <select name="action" aria-label="Action">
                <option value="">All actions</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ $action }}</option>
                @endforeach
            </select>
            <input type="text" name="actor" value="{{ $filters['actor'] }}" placeholder="Actor email" maxlength="100" aria-label="Actor email">
            <input type="date" name="from" value="{{ $filters['from'] }}" aria-label="From date">
            <input type="date" name="to" value="{{ $filters['to'] }}" aria-label="To date">
            <button type="submit" class="adm-btn"><x-icon name="search" /> Filter</button>
            <a href="{{ url('/admin/audit') }}" class="adm-btn outline">Clear</a>
        </form>
        <div class="adm-table-wrap"><table class="adm-table">
            <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Summary</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($rows as $log)
                <tr>
                    <td style="white-space: nowrap;">{{ $log->created_at?->format('j M Y, g:i A') }}</td>
                    <td>{{ $log->actor?->email ?? 'System' }}</td>
                    <td><span class="adm-badge muted">{{ $log->action }}</span></td>
                    <td>{{ $log->summary }}</td>
                    <td>{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="adm-empty">No audit entries found.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="adm-pager">{{ $rows->links() }}</div>
    </div>
</x-admin-layout>
