<?php

namespace Database\Factories;

use App\Models\CaseMovement;
use App\Models\LegalCase;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CaseMovement>
 */
class CaseMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'legal_case_id' => LegalCase::factory(),
            'occurred_on' => fake()->dateTimeBetween('-6 months', 'now'),
            'title' => fake()->sentence(4),
            'description' => fake()->boolean(60) ? fake()->paragraph() : null,
        ];
    }
}
