<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\SubscriptionPlan;
use App\Support\Plans;
use Illuminate\Support\Facades\Schema;

/**
 * Reads one-time plans from the `plans` table, falling back to config('innerspace.plans')
 * when the table is missing or empty. Registered as a singleton: one query per request.
 */
class PlanCatalog
{
    /** @var array<string, array<string, mixed>>|null */
    private ?array $everything = null;

    /** @return array<string, array{name: string, price_paise: int, message_limit: int, voice_turn_limit: int}> */
    public function active(): array
    {
        return array_map(
            fn (array $p) => array_intersect_key($p, array_flip(['name', 'price_paise', 'message_limit', 'voice_turn_limit'])),
            array_filter($this->everything(), fn (array $p) => $p['is_active'])
        );
    }

    /** @return array<string, array<string, mixed>> includes archived plans, sorted */
    public function everything(): array
    {
        if ($this->everything !== null) {
            return $this->everything;
        }

        $rows = $this->tableReady() ? Plan::query()->orderBy('sort_order')->orderBy('id')->get() : collect();

        if ($rows->isEmpty()) {
            return $this->everything = $this->fromConfig();
        }

        $all = [];
        foreach ($rows as $plan) {
            $all[$plan->key] = [
                'name' => $plan->name,
                'price_paise' => $plan->price_paise,
                'message_limit' => $plan->message_limit,
                'voice_turn_limit' => $plan->voice_turn_limit,
                'is_active' => $plan->is_active,
                'is_popular' => $plan->is_popular,
                'sort_order' => $plan->sort_order,
            ];
        }

        return $this->everything = $all;
    }

    /**
     * Display-only monthly cards: active DB rows in order, or the config defaults when none exist.
     *
     * @return list<array{name: string, price: string, popular: bool, features: list<string>}>
     */
    public function subscriptions(): array
    {
        $rows = collect();
        try {
            if (Schema::hasTable('subscription_plans')) {
                $rows = SubscriptionPlan::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
            }
        } catch (\Throwable) {
            // fall through to config
        }

        if ($rows->isEmpty()) {
            return array_values(config('innerspace.subscription_plans', []));
        }

        return $rows->map(fn (SubscriptionPlan $p) => [
            'name' => $p->name,
            'price' => Plans::formatRupees($p->price_paise),
            'popular' => $p->is_recommended,
            'features' => array_values($p->features ?? []),
        ])->all();
    }

    public function popularKey(): ?string
    {
        foreach ($this->everything() as $key => $plan) {
            if ($plan['is_active'] && $plan['is_popular']) {
                return $key;
            }
        }

        return null;
    }

    public function flush(): void
    {
        $this->everything = null;
    }

    private function tableReady(): bool
    {
        try {
            return Schema::hasTable('plans');
        } catch (\Throwable) {
            return false;
        }
    }

    private function fromConfig(): array
    {
        $popular = config('innerspace.popular_plan');
        $order = 0;
        $all = [];
        foreach (config('innerspace.plans', []) as $key => $plan) {
            $all[$key] = $plan + ['is_active' => true, 'is_popular' => $key === $popular, 'sort_order' => ++$order];
        }

        return $all;
    }
}
