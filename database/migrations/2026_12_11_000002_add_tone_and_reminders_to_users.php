<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Keys of config('innerspace.tones'). Validated in ProfileRequest, so no DB enum.
            $table->string('ai_tone', 20)->default('gentle')->after('memory_enabled');
            // Opt-in only: nothing is emailed unless the user switches this on in Settings.
            $table->boolean('reminders_enabled')->default(false)->after('ai_tone');
            // Hour of day (0-23, app timezone) to send the reminder.
            $table->unsignedTinyInteger('reminder_hour')->default(20)->after('reminders_enabled');
            $table->timestamp('last_reminder_at')->nullable()->after('reminder_hour');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['ai_tone', 'reminders_enabled', 'reminder_hour', 'last_reminder_at']);
        });
    }
};
