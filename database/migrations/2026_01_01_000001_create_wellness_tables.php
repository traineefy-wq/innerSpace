<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('consent_type', 50);
            $table->timestamp('accepted_at')->useCurrent();
            $table->string('ip_address', 45)->nullable();
            $table->index(['user_id', 'consent_type']);
        });

        Schema::create('mood_checkins', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('mood_score');
            $table->json('emotions');
            $table->text('note')->nullable();
            $table->boolean('is_safe_now')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });

        // Named chat_sessions: Laravel's database session driver owns `sessions`.
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('session_type', ['text_quick', 'text_deep', 'voice_quick', 'voice_deep']);
            $table->enum('status', ['created', 'active', 'completed', 'flagged'])->default('created');
            $table->unsignedInteger('price')->default(0);
            $table->unsignedInteger('message_limit')->default(0);
            $table->unsignedInteger('voice_turn_limit')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->foreignUuid('mood_checkin_id')->nullable()->constrained('mood_checkins')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('session_id')->constrained('chat_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['user', 'assistant', 'system']);
            $table->text('content');
            $table->enum('input_type', ['text', 'voice_transcript'])->default('text');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['session_id', 'created_at']);
        });

        // Present for parity with the source schema. Raw audio is never stored.
        Schema::create('voice_transcripts', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('session_id')->constrained('chat_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('transcript');
            $table->string('audio_url')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('session_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('session_id')->unique()->constrained('chat_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('main_concern');
            $table->text('key_reflection');
            $table->json('action_plan');
            $table->text('follow_up_suggestion')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('session_id')->nullable()->constrained('chat_sessions')->nullOnDelete();
            $table->string('razorpay_order_id')->unique();
            $table->string('razorpay_payment_id')->nullable();
            $table->unsignedInteger('amount');
            $table->char('currency', 3)->default('INR');
            $table->enum('status', ['created', 'pending', 'paid', 'failed', 'refunded'])->default('created');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('safety_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('session_id')->constrained('chat_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('risk_type', 40);
            $table->enum('risk_level', ['low', 'medium', 'high']);
            $table->text('trigger_text')->nullable();
            $table->string('action_taken', 40)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        foreach (['safety_flags', 'payments', 'session_summaries', 'voice_transcripts', 'messages', 'chat_sessions', 'mood_checkins', 'user_consents'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
