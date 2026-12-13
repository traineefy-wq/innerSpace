<x-admin-layout title="Roles" active="/admin/roles">
    <div class="adm-card">
        <div class="adm-toolbar" style="justify-content: space-between;">
            <p class="mb-0" style="max-width: 560px;">Roles decide which admin sections a staff member can open. Super Admin always has every permission.</p>
            <a href="{{ url('/admin/roles/create') }}" class="adm-btn"><x-icon name="plus" /> New role</a>
        </div>
        <div class="adm-table-wrap"><table class="adm-table">
            <thead><tr><th>Role</th><th>Permissions</th><th>Staff</th><th></th></tr></thead>
            <tbody>
            @foreach ($roles as $role)
                <tr>
                    <td><strong>{{ $role->name }}</strong>@if ($role->is_system) <span class="adm-badge muted">System</span>@endif<br><small>{{ $role->description }}</small></td>
                    <td>{{ $role->isSuper() ? 'All permissions' : count($role->permissions).' of '.count(\App\Models\AdminRole::allKeys()) }}</td>
                    <td>{{ $role->users_count }}</td>
                    <td style="white-space: nowrap;">
                        @if ($role->isSuper())
                            <span class="adm-badge muted"><x-icon name="lock-closed" /> Locked</span>
                        @else
                            <a href="{{ url("/admin/roles/{$role->id}/edit") }}" class="adm-btn outline sm"><x-icon name="pencil" /> Edit</a>
                            @unless ($role->is_system)
                                <form method="POST" action="{{ url("/admin/roles/{$role->id}") }}" style="display:inline" onsubmit="return confirm('Delete this role?')">@csrf @method('DELETE')
                                    <button type="submit" class="adm-btn danger sm"><x-icon name="trash" /> Delete</button>
                                </form>
                            @endunless
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </div>
</x-admin-layout>
