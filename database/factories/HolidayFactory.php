<?php

namespace Database\Factories;

use App\Enums\HolidayScope;
use App\Models\Holiday;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Holiday>
 */
class HolidayFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'date' => fake()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'name' => 'Feriado municipal',
            'scope' => HolidayScope::Municipal,
            'recurs_annually' => false,
        ];
    }

    public function on(string $date): static
    {
        return $this->state(fn () => ['date' => $date]);
    }

    public function named(string $name): static
    {
        return $this->state(fn () => ['name' => $name]);
    }

    public function scope(HolidayScope $scope): static
    {
        return $this->state(fn () => ['scope' => $scope]);
    }

    public function recurring(): static
    {
        return $this->state(fn () => ['recurs_annually' => true]);
    }
}
