<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

/**
 * Email unsubscribe. Both routes are signed, so only the link we emailed works.
 * GET only asks for confirmation (mail scanners open links); POST does the change.
 */
class ReminderController extends Controller
{
    public function confirm(User $user): View
    {
        return view('pages.reminders-unsubscribe', ['user' => $user, 'done' => false]);
    }

    public function unsubscribe(User $user): View
    {
        $user->forceFill(['reminders_enabled' => false])->save();

        return view('pages.reminders-unsubscribe', ['user' => $user, 'done' => true]);
    }
}
