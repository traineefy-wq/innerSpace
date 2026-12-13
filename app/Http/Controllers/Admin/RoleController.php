<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', ['roles' => AdminRole::withCount('users')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.roles.form', ['role' => new AdminRole(['permissions' => []]), 'groups' => config('admin.permissions')]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = AdminRole::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'description' => $data['description'] ?? null,
            'permissions' => array_values(array_unique($data['permissions'])),
            'is_system' => false,
        ]);

        AdminAuditLog::record('role.created', "Created role {$role->name}", $role, ['permissions' => $role->permissions]);

        return redirect('/admin/roles')->with('status', "Role “{$role->name}” created.");
    }

    public function edit(AdminRole $role): View|Response
    {
        if ($role->isSuper()) {
            return $this->locked();
        }

        return view('admin.roles.form', ['role' => $role, 'groups' => config('admin.permissions')]);
    }

    public function update(RoleRequest $request, AdminRole $role): RedirectResponse|Response
    {
        if ($role->isSuper()) {
            return $this->locked();
        }

        $data = $request->validated();
        $old = $role->permissions;
        $role->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'permissions' => array_values(array_unique($data['permissions'])),
        ]);

        AdminAuditLog::record('role.updated', "Updated role {$role->name}", $role, ['old' => $old, 'new' => $role->permissions]);

        return redirect('/admin/roles')->with('status', "Role “{$role->name}” updated.");
    }

    public function destroy(AdminRole $role): RedirectResponse|Response
    {
        if ($role->isSuper()) {
            return $this->locked();
        }
        if ($role->is_system) {
            return back()->withErrors(['role' => 'System roles cannot be deleted.']);
        }
        $assigned = $role->users()->count();
        if ($assigned > 0) {
            return back()->withErrors(['role' => "This role is assigned to {$assigned} staff member(s)."]);
        }

        $role->delete();
        AdminAuditLog::record('role.deleted', "Deleted role {$role->name}", $role);

        return redirect('/admin/roles')->with('status', "Role “{$role->name}” deleted.");
    }

    private function locked(): Response
    {
        return response()->view('admin.denied', [], 403);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'role';
        $slug = $base;
        for ($i = 2; AdminRole::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
