<?php

namespace App\Services;

use App\Mail\CheckinReminder;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Opt-in daily check-in reminders. Only users who switched reminders on in Settings are ever emailed. */
class ReminderService
{
    /**
     * Users whose chosen hour is the current hour, who have not been reminded today,
     * and who have not already done a mood check-in today.
     *
     * @return Collection<int, User>
     */
    public function dueUsers(CarbonInterface $now): Collection
    {
        $startOfDay = $now->copy()->startOfDay();

        return User::query()
            ->where('reminders_enabled', true)
            ->where('reminder_hour', (int) $now->format('G'))
            ->where(fn ($q) => $q->whereNull('last_reminder_at')->orWhere('last_reminder_at', '<', $startOfDay))
            ->whereDoesntHave('moodCheckins', fn ($q) => $q->where('created_at', '>=', $startOfDay))
            ->get();
    }

    /** Sends the due reminders and returns how many went out. One failure never blocks the rest. */
    public function sendDue(CarbonInterface $now): int
    {
        $sent = 0;
        foreach ($this->dueUsers($now) as $user) {
            try {
                Mail::to($user->email)->send(new CheckinReminder($user));
                $user->forceFill(['last_reminder_at' => $now])->save();
                $sent++;
            } catch (\Throwable $e) {
                // Log the class only: never the address or any user content.
                Log::error('Check-in reminder failed: '.get_class($e));
            }
        }

        return $sent;
    }
}
