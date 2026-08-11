<?php

namespace App\Support\Billing;

use App\Enums\WorkspacePlan;
use App\ValueObjects\Money;

/**
 * Individual é preço fixo de 1 assento; Escritório multiplica o preço do
 * assento pela quantidade. Único lugar que lê config('billing.prices') —
 * checkout e sincronização de assentos passam por aqui, nunca calculam o
 * valor por conta própria.
 */
class SubscriptionPricing
{
    public static function valueFor(WorkspacePlan $plan, int $seats): Money
    {
        return match ($plan) {
            WorkspacePlan::Individual => Money::fromCents((int) config('billing.prices.individual_cents')),
            WorkspacePlan::Office => Money::fromCents((int) config('billing.prices.office_seat_cents') * max($seats, 1)),
        };
    }
}
