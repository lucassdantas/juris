<?php

namespace Database\Factories;

use App\Enums\FinancialEntryType;
use App\Models\FinancialEntry;
use App\Models\LegalCase;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancialEntry>
 */
class FinancialEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'legal_case_id' => LegalCase::factory(),
            'person_id' => null,
            'type' => FinancialEntryType::ContractualFee,
            'description' => fake()->sentence(4),
            'total_cents' => fake()->numberBetween(10_000, 5_000_000),
        ];
    }

    public function type(FinancialEntryType $type): static
    {
        return $this->state(fn () => ['type' => $type]);
    }

    /** No case attached — an office expense or a standalone lançamento. */
    public function standalone(): static
    {
        return $this->state(fn () => ['legal_case_id' => null]);
    }

    public function total(int $cents): static
    {
        return $this->state(fn () => ['total_cents' => $cents]);
    }
}
