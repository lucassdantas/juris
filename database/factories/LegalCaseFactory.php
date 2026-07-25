<?php

namespace Database\Factories;

use App\Enums\CaseArea;
use App\Enums\CasePhase;
use App\Enums\CaseStatus;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\TeamMember;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LegalCase>
 */
class LegalCaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'title' => fake()->sentence(4),
            'cnj_number' => self::fakeCnj(),
            'status' => CaseStatus::Active,
            'phase' => CasePhase::Initial,
            'area' => CaseArea::Civil,
            'responsible_id' => TeamMember::factory(),
            'client_id' => Person::factory(),
        ];
    }

    public function preLitigation(): static
    {
        return $this->state(fn () => [
            'cnj_number' => null,
            'phase' => CasePhase::PreLitigation,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['status' => CaseStatus::Archived]);
    }

    /**
     * Factories must produce a CNJ number that passes the same validation
     * the application enforces — a factory that fabricates invalid data
     * would exercise something a user could never actually create.
     */
    public static function fakeCnj(): string
    {
        $sequential = fake()->numerify('#######');
        $year = (string) fake()->numberBetween(2015, 2026);
        $segment = '8';
        $court = fake()->numerify('##');
        $unit = fake()->numerify('####');

        $base = $sequential.$year.$segment.$court.$unit.'00';

        $remainder = 0;

        foreach (str_split($base) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }

        $checkDigit = str_pad((string) ((98 - $remainder) % 100), 2, '0', STR_PAD_LEFT);

        return $sequential.$checkDigit.$year.$segment.$court.$unit;
    }
}
