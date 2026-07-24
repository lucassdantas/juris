<?php

namespace Database\Factories;

use App\Enums\WorkspacePlan;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Escritório '.fake()->lastName(),
            'plan' => WorkspacePlan::Individual,
        ];
    }

    public function office(): static
    {
        return $this->state(fn () => ['plan' => WorkspacePlan::Office]);
    }

    public function foundingPartner(): static
    {
        return $this->state(fn () => ['is_founding_partner' => true]);
    }
}
