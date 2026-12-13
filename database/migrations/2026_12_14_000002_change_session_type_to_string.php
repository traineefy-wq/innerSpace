<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Plans are now data, so a session's plan key can no longer be a fixed enum. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->string('session_type', 40)->change();
        });
    }

    public function down(): void
    {
        // Intentionally left as string: narrowing back to an enum would reject rows with newer plan keys.
    }
};
