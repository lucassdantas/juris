<?php

namespace Database\Factories;

use App\Enums\PersonType;
use App\Models\Person;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'type' => PersonType::Individual,
            'name' => fake()->name(),
            'document' => self::fakeCpf(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('219########'),
        ];
    }

    public function company(): static
    {
        return $this->state(fn () => [
            'type' => PersonType::Company,
            'name' => fake()->company().' Ltda.',
            'display_name' => fake()->lastName(),
            'document' => self::fakeCnpj(),
            'main_contact' => fake()->name().' — gerente jurídica',
        ]);
    }

    public function withoutDocument(): static
    {
        return $this->state(fn () => ['document' => null]);
    }

    /**
     * Factories must produce documents that pass the same validation the
     * application enforces — otherwise tests exercise data users could
     * never actually create.
     */
    public static function fakeCpf(): string
    {
        $digits = '';

        for ($i = 0; $i < 9; $i++) {
            $digits .= random_int(0, 9);
        }

        foreach ([9, 10] as $position) {
            $sum = 0;

            for ($i = 0; $i < $position; $i++) {
                $sum += (int) $digits[$i] * ($position + 1 - $i);
            }

            $remainder = ($sum * 10) % 11;
            $digits .= $remainder === 10 ? 0 : $remainder;
        }

        return $digits;
    }

    public static function fakeCnpj(): string
    {
        $digits = '';

        for ($i = 0; $i < 8; $i++) {
            $digits .= random_int(0, 9);
        }

        $digits .= '0001';

        foreach ([[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]] as $weights) {
            $sum = 0;

            foreach ($weights as $i => $weight) {
                $sum += (int) $digits[$i] * $weight;
            }

            $remainder = $sum % 11;
            $digits .= $remainder < 2 ? 0 : 11 - $remainder;
        }

        return $digits;
    }
}
