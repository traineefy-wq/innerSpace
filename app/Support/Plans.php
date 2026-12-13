<?php

namespace App\Support;

use App\Services\PlanCatalog;

/** Read access to one-time plans (database first, config fallback). See PlanCatalog. */
class Plans
{
    /** Active plans only: what people can buy today. */
    public static function all(): array
    {
        return app(PlanCatalog::class)->active();
    }

    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /** Active plan or null. */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** Any plan, including archived ones (history, admin). */
    public static function findAny(string $key): ?array
    {
        return app(PlanCatalog::class)->everything()[$key] ?? null;
    }

    /** Every plan key ever defined, including archived. */
    public static function allKeys(): array
    {
        return array_keys(app(PlanCatalog::class)->everything());
    }

    /** Display name for any plan key; unknown keys come back unchanged. */
    public static function name(string $key): string
    {
        return self::findAny($key)['name'] ?? $key;
    }

    public static function popularKey(): ?string
    {
        return app(PlanCatalog::class)->popularKey();
    }

    /** Price of an ACTIVE plan; null when the plan is archived or unknown. */
    public static function pricePaise(string $key): ?int
    {
        return self::find($key)['price_paise'] ?? null;
    }

    /** "₹199" from paise (whole rupees show without decimals). */
    public static function formatRupees(int $paise): string
    {
        $rupees = $paise / 100;

        return '₹'.(floor($rupees) == $rupees ? number_format($rupees) : number_format($rupees, 2));
    }

    /** "10 messages" / "5 voice turns" */
    public static function limitLabel(array $plan): string
    {
        return $plan['message_limit'] > 0
            ? $plan['message_limit'].' messages'
            : $plan['voice_turn_limit'].' voice turns';
    }
}
