<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\UserAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function show(Request $request, User $user): View
    {
        $viewer = $request->user();

        return view('admin.users.show', [
            'u' => $user->load('role:id,name'),
            'consents' => $user->consents()->orderByDesc('accepted_at')->get(),
            'sessionCount' => $user->chatSessions()->count(),
            'paymentCount' => $user->payments()->count(),
            'sessions' => $viewer->hasPermission('sessions.view') ? $user->chatSessions()->orderByDesc('created_at')->limit(5)->get() : collect(),
            'payments' => $viewer->hasPermission('payments.view') ? $user->payments()->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get() : collect(),
            'canManage' => $viewer->hasPermission('users.manage') && ! $viewer->is($user) && ! $user->isAdmin(),
        ]);
    }

    public function update(UserUpdateRequest $request, User $user, UserAdmin $guard): RedirectResponse
    {
        $guard->assertManageable($request->user(), $user);

        $user->fill($request->validated());
        $changed = array_keys($user->getDirty());
        $user->save();

        if ($changed) {
            AdminAuditLog::record('user.updated', "Edited profile of {$user->email}", $user, ['changed' => $changed]);
        }

        return redirect("/admin/users/{$user->id}")->with('status', 'Profile updated.');
    }

    public function suspend(Request $request, User $user, UserAdmin $guard): RedirectResponse
    {
        $guard->assertManageable($request->user(), $user);

        $user->forceFill(['suspended_at' => now()])->save();
        AdminAuditLog::record('user.suspended', "Suspended {$user->email}", $user);

        return redirect("/admin/users/{$user->id}")->with('status', 'Account suspended. They are signed out and cannot log in.');
    }

    public function restore(Request $request, User $user, UserAdmin $guard): RedirectResponse
    {
        $guard->assertManageable($request->user(), $user);

        $user->forceFill(['suspended_at' => null])->save();
        AdminAuditLog::record('user.restored', "Restored {$user->email}", $user);

        return redirect("/admin/users/{$user->id}")->with('status', 'Account restored.');
    }

    public function destroy(Request $request, User $user, UserAdmin $guard): RedirectResponse
    {
        $guard->assertManageable($request->user(), $user, forDelete: true);

        if (strcasecmp((string) $request->input('confirm_email'), $user->email) !== 0) {
            throw ValidationException::withMessages(['confirm_email' => 'Type the account email exactly to confirm deletion.']);
        }

        $email = $user->email;
        AdminAuditLog::record('user.deleted', "Deleted account {$email}", $user);
        $user->delete();

        return redirect('/admin/users')->with('status', "Account {$email} deleted.");
    }
}
