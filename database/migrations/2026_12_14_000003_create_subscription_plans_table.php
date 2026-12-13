<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->unsignedInteger('price_paise');
            $table->json('features');
            $table->boolean('is_recommended')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Seed from config so the pricing page looks the same after migrating.
        $order = 0;
        foreach (config('innerspace.subscription_plans', []) as $plan) {
            $rupees = (int) preg_replace('/\D/', '', (string) $plan['price']);
            DB::table('subscription_plans')->insert([
                'name' => $plan['name'],
                'price_paise' => $rupees * 100,
                'features' => json_encode(array_values($plan['features'])),
                'is_recommended' => (bool) $plan['popular'],
                'is_active' => true,
                'sort_order' => ++$order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
