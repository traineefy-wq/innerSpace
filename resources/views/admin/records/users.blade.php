<x-admin-layout title="Users" active="/admin/users">
    <div class="adm-card">
        @include('admin.partials.search-bar', ['placeholder' => 'Search name or email'])
        <div class="adm-table-wrap"><table class="adm-table">
            <thead><tr><th>Name</th><th>Email</th><th>Country</th><th>Language</th><th>Role</th><th>Joined</th></tr></thead>
            <tbody>
            @forelse ($rows as $u)
                <tr>
                    <td><a href="{{ url("/admin/users/{$u->id}") }}"><strong>{{ $u->name ?: $u->email }}</strong></a>@if ($u->isSuspended()) <span class="adm-badge danger">Suspended</span>@endif</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->country ?: '—' }}</td>
                    <td>{{ $u->preferred_language }}</td>
                    <td>@if ($u->isAllowListed())<span class="adm-badge">Super Admin</span>@elseif ($u->role)<span class="adm-badge">{{ $u->role->name }}</span>@else — @endif</td>
                    <td>{{ $u->created_at?->format('j M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="adm-empty">No users found.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="adm-pager">{{ $rows->links() }}</div>
    </div>
</x-admin-layout>
