<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendCheckinReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Email the opt-in check-in reminders that are due this hour';

    public function handle(ReminderService $reminders): int
    {
        $sent = $reminders->sendDue(now());
        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}
