<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProcessFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'number' =>$this->faker->unique()->numerify('#######-##.####.#.##.####'),
            'type' => 'civil',
            'status' => 'ativo',
            'urgency_level' => 'ok',
            'responsible_user_id' => User::factory(),
            'created_by' => User::factory(),
        ];
    }
}
