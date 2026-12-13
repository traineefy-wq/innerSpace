<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffRequest;
use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use App\Services\StaffRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        $emails = config('innerspace.admin_emails', []);

        $staff = User::query()->with('role:id,name')
            ->where(function ($q) use ($emails) {
                $q->whereNotNull('role_id');
                if ($emails) {
                    $q->orWhereIn(\DB::raw('LOWER(email)'), $emails);
                }
            })
            ->orderBy('name')->get();

        return view('admin.staff.index', ['staff' => $staff, 'roles' => AdminRole::orderBy('id')->get()]);
    }

    public function store(StaffRequest $request, StaffRoles $staffRoles): RedirectResponse
    {
        $data = $request->validated();
        $target = User::whereRaw('LOWER(email) = ?', [strtolower($data['email'])])->first();
        if (! $target) {
            throw ValidationException::withMessages(['email' => 'No account found for that email.']);
        }

        return $this->apply($request, $staffRoles, $target, AdminRole::findOrFail($data['role_id']));
    }

    public function update(StaffRequest $request, StaffRoles $staffRoles, User $user): RedirectResponse
    {
        return $this->apply($request, $staffRoles, $user, AdminRole::findOrFail($request->validated()['role_id']));
    }

    public function destroy(Request $request, StaffRoles $staffRoles, User $user): RedirectResponse
    {
        $oldRole = $user->role?->name;
        $staffRoles->remove($request->user(), $user);
        AdminAuditLog::record('staff.removed', "Removed role {$oldRole} from {$user->email}", $user, ['old_role' => $oldRole]);

        return redirect('/admin/staff')->with('status', "{$user->email} is no longer staff.");
    }

    private function apply(StaffRequest $request, StaffRoles $staffRoles, User $target, AdminRole $role): RedirectResponse
    {
        $oldRole = $target->role?->name;
        $staffRoles->assign($request->user(), $target, $role);

        AdminAuditLog::record(
            $oldRole ? 'staff.changed' : 'staff.assigned',
            "Set {$target->email} to role {$role->name}",
            $target,
            ['old_role' => $oldRole, 'new_role' => $role->name]
        );

        return redirect('/admin/staff')->with('status', "{$target->email} is now {$role->name}.");
    }
}
