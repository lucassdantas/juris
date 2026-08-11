<?php

namespace Database\Factories;

use App\Enums\SubscriptionPaymentStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPayment>
 */
class SubscriptionPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'subscription_id' => Subscription::factory(),
            'gateway_payment_id' => 'pay_'.fake()->uuid(),
            'status' => SubscriptionPaymentStatus::Pending,
            'amount_cents' => 14_900,
            'due_date' => now()->addDays(5)->toDateString(),
            'paid_at' => null,
            'raw_payload' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => [
            'status' => SubscriptionPaymentStatus::Confirmed,
            'paid_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'status' => SubscriptionPaymentStatus::Overdue,
            'due_date' => now()->subDays(5)->toDateString(),
        ]);
    }
}
