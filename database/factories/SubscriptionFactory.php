<?php

namespace Database\Factories;

use App\Enums\WorkspacePlan;
use App\Models\Subscription;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'plan' => WorkspacePlan::Office,
            'seats' => 1,
            'gateway_customer_id' => 'cus_'.fake()->uuid(),
            'gateway_subscription_id' => 'sub_'.fake()->uuid(),
            'canceled_at' => null,
        ];
    }

    public function plan(WorkspacePlan $plan): static
    {
        return $this->state(fn () => ['plan' => $plan]);
    }

    public function seats(int $seats): static
    {
        return $this->state(fn () => ['seats' => $seats]);
    }

    /** Ainda não passou pelo checkout — sem assinatura de verdade no gateway. */
    public function pendingCheckout(): static
    {
        return $this->state(fn () => ['gateway_subscription_id' => null]);
    }

    public function canceled(): static
    {
        return $this->state(fn () => ['canceled_at' => now()]);
    }
}
