<?php

namespace Database\Factories;

use App\Enums\CasePartyRole;
use App\Models\CaseParty;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CaseParty>
 */
class CasePartyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'legal_case_id' => LegalCase::factory(),
            'person_id' => Person::factory(),
            'role' => CasePartyRole::Defendant,
            'is_client' => false,
        ];
    }

    public function client(): static
    {
        return $this->state(fn () => [
            'role' => CasePartyRole::Client,
            'is_client' => true,
        ]);
    }
}
