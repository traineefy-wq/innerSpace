<?php

namespace App\Services;

use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Role assignment with the guard rails: allow-list is permanent, no self-edits, one Super Admin must remain. */
class StaffRoles
{
    public function assign(User $actor, User $target, AdminRole $role): void
    {
        $this->guard($actor, $target, becomesSuper: $role->isSuper());
        $target->forceFill(['role_id' => $role->id])->save();
    }

    public function remove(User $actor, User $target): void
    {
        $this->guard($actor, $target, becomesSuper: false);
        $target->forceFill(['role_id' => null])->save();
    }

    /** Distinct accounts that are allow-listed or hold the Super Admin role. */
    public function superAdminCount(): int
    {
        $emails = config('innerspace.admin_emails', []);
        $superRoleIds = AdminRole::where('slug', AdminRole::SUPER_SLUG)->pluck('id');

        return User::query()
            ->where(function ($q) use ($emails, $superRoleIds) {
                $q->whereIn('role_id', $superRoleIds);
                if ($emails) {
                    $q->orWhereIn(\DB::raw('LOWER(email)'), $emails);
                }
            })
            ->count();
    }

    private function guard(User $actor, User $target, bool $becomesSuper): void
    {
        if ($target->isAllowListed()) {
            $this->fail('This account is a permanent Super Admin.');
        }
        if ($actor->is($target)) {
            $this->fail('You cannot change your own role.');
        }
        $isSuperHolder = $target->role?->isSuper() === true;
        if ($isSuperHolder || $becomesSuper) {
            if (! $actor->isSuperAdmin()) {
                $this->fail('Only a Super Admin can change Super Admin access.');
            }
        }
        if ($isSuperHolder && ! $becomesSuper && $this->superAdminCount() <= 1) {
            $this->fail('At least one Super Admin must remain.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
