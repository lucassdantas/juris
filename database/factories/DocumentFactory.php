<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\LegalCase;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'legal_case_id' => LegalCase::factory(),
            'title' => fake()->sentence(3),
            'description' => null,
            'is_template' => false,
        ];
    }

    /** No case attached — a loose document or a template. */
    public function standalone(): static
    {
        return $this->state(fn () => ['legal_case_id' => null]);
    }

    public function template(): static
    {
        return $this->state(fn () => ['is_template' => true, 'legal_case_id' => null]);
    }

    public function titled(string $title): static
    {
        return $this->state(fn () => ['title' => $title]);
    }
}
