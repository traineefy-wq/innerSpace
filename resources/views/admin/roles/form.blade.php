@php $editing = $role->exists; $selected = old('permissions', $role->permissions ?? []); @endphp
<x-admin-layout :title="$editing ? 'Edit role' : 'New role'" active="/admin/roles">
    <form method="POST" action="{{ $editing ? url("/admin/roles/{$role->id}") : url('/admin/roles') }}" class="adm-card" x-data>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="adm-field">
            <label for="name">Role name</label>
            <input id="name" type="text" name="name" value="{{ old('name', $role->name) }}" maxlength="60" required>
        </div>
        <div class="adm-field">
            <label for="description">Description (optional)</label>
            <input id="description" type="text" name="description" value="{{ old('description', $role->description) }}" maxlength="255">
        </div>
        <h2>Permissions</h2>
        <div class="adm-perms">
            @foreach ($groups as $group => $keys)
                <div class="adm-perm-group" x-data>
                    <h3>{{ $group }}
                        <button type="button" class="adm-btn outline sm" @click="$el.closest('.adm-perm-group').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = !$el.dataset.on); $el.dataset.on = $el.dataset.on ? '' : '1'">All</button>
                    </h3>
                    @foreach ($keys as $key => $label)
                        <label><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $selected, true))> {{ $label }}</label>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="adm-btn">{{ $editing ? 'Save changes' : 'Create role' }}</button>
            <a href="{{ url('/admin/roles') }}" class="adm-btn outline">Cancel</a>
        </div>
    </form>
</x-admin-layout>
