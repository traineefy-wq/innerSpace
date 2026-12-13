<x-admin-layout title="Staff" active="/admin/staff">
    <div class="adm-card">
        <h2>Add or change staff</h2>
        <form method="POST" action="{{ url('/admin/staff') }}" class="adm-toolbar">
            @csrf
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Existing user's email" required maxlength="255" aria-label="Email">
            <select name="role_id" required aria-label="Role">
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="adm-btn"><x-icon name="plus" /> Assign role</button>
        </form>
        <p class="mb-0" style="font-size: 13px;">The person must already have an account. Emails listed in <code>ADMIN_EMAILS</code> are permanent Super Admins.</p>
    </div>

    <div class="adm-card">
        <div class="adm-table-wrap"><table class="adm-table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th></th></tr></thead>
            <tbody>
            @foreach ($staff as $member)
                <tr>
                    <td>{{ $member->name }}</td>
                    <td>{{ $member->email }}</td>
                    <td>
                        @if ($member->isAllowListed())
                            <span class="adm-badge">Super Admin</span> <span class="adm-badge muted"><x-icon name="lock-closed" /> Permanent</span>
                        @else
                            <form method="POST" action="{{ url("/admin/staff/{$member->id}") }}" class="d-inline-flex gap-2">
                                @csrf @method('PATCH')
                                <select name="role_id" aria-label="Role for {{ $member->email }}" style="border:1px solid var(--divider-color); border-radius:8px; padding:5px 8px;">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" @selected($member->role_id === $role->id)>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="adm-btn outline sm">Save</button>
                            </form>
                        @endif
                    </td>
                    <td>
                        @unless ($member->isAllowListed())
                            <form method="POST" action="{{ url("/admin/staff/{$member->id}") }}" onsubmit="return confirm('Remove this person from staff?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="adm-btn danger sm"><x-icon name="trash" /> Remove</button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </div>
</x-admin-layout>
