<?php

namespace App\Support;

use App\Models\User;

/** Sidebar items for the admin console, filtered by what the user may open. */
class AdminNav
{
    /** @return array<string, array<int, array<string, string>>> grouped by group label */
    public static function items(User $user): array
    {
        $groups = [];
        foreach (config('admin.nav', []) as $item) {
            if ($user->hasPermission($item['permission'])) {
                $groups[$item['group']][] = $item;
            }
        }

        return $groups;
    }

    /** First path the user may open, or null when they have no admin section at all. */
    public static function home(User $user): ?string
    {
        foreach (config('admin.nav', []) as $item) {
            if ($user->hasPermission($item['permission'])) {
                return $item['path'];
            }
        }

        return null;
    }
}
