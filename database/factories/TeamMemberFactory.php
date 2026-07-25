<?php

namespace Database\Factories;

use App\Models\TeamMember;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->name(),
            'oab_number' => 'OAB/RJ '.fake()->numerify('###.###'),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('219########'),
        ];
    }

    /** "Responsável sem acesso": no login, correspondent-style. */
    public function withoutAccess(): static
    {
        return $this->state(fn () => ['user_id' => null]);
    }
}
