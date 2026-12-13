<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Guard rails for admin actions on user accounts. */
class UserAdmin
{
    public function assertManageable(User $actor, User $target, bool $forDelete = false): void
    {
        if ($actor->is($target)) {
            $this->fail("You can't do that to your own account.");
        }
        if ($target->isAdmin()) {
            $this->fail("Staff accounts can't be changed here.");
        }
        if ($forDelete && $target->payments()->whereIn('status', ['paid', 'refunded'])->exists()) {
            $this->fail('This account has payment records. Suspend it instead.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
