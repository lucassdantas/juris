<?php

namespace Database\Factories;

use App\Models\FinancialEntry;
use App\Models\FinancialInstallment;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialInstallment>
 */
class FinancialInstallmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'financial_entry_id' => FinancialEntry::factory(),
            'number' => 1,
            'due_date' => now()->addDays(10)->toDateString(),
            'amount_cents' => fake()->numberBetween(10_000, 500_000),
            'paid_at' => null,
            'paid_amount_cents' => null,
            'paid_by' => null,
        ];
    }

    public function number(int $number): static
    {
        return $this->state(fn () => ['number' => $number]);
    }

    public function dueOn(string $date): static
    {
        return $this->state(fn () => ['due_date' => $date]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => ['due_date' => now()->subDays(5)->toDateString()]);
    }

    public function amount(int $cents): static
    {
        return $this->state(fn () => ['amount_cents' => $cents]);
    }

    /** Paid in full, at the amount contracted, unless overridden after. */
    public function paid(?string $at = null): static
    {
        return $this->state(fn (array $attributes) => [
            'paid_at' => $at ?? now(),
            'paid_amount_cents' => $attributes['amount_cents'],
        ]);
    }
}
