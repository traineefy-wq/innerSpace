<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name', 60);
            $table->unsignedInteger('price_paise');
            $table->unsignedInteger('message_limit')->default(0);
            $table->unsignedInteger('voice_turn_limit')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_popular')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Seed from config so existing prices and limits carry over unchanged.
        $popular = config('innerspace.popular_plan');
        $order = 0;
        foreach (config('innerspace.plans', []) as $key => $plan) {
            DB::table('plans')->insert([
                'key' => $key,
                'name' => $plan['name'],
                'price_paise' => $plan['price_paise'],
                'message_limit' => $plan['message_limit'],
                'voice_turn_limit' => $plan['voice_turn_limit'],
                'is_active' => true,
                'is_popular' => $key === $popular,
                'sort_order' => ++$order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
