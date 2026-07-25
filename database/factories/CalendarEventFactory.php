<?php

namespace Database\Factories;

use App\Enums\CalendarEventType;
use App\Models\CalendarEvent;
use App\Models\LegalCase;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarEvent>
 */
class CalendarEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'legal_case_id' => LegalCase::factory(),
            'type' => CalendarEventType::FatalDeadline,
            'title' => fake()->sentence(4),
            'location' => null,
            'notes' => null,
            'starts_at' => fake()->dateTimeBetween('now', '+30 days'),
            'ends_at' => null,
            'completed_at' => null,
        ];
    }

    public function type(CalendarEventType $type): static
    {
        return $this->state(fn () => ['type' => $type]);
    }

    public function hearing(): static
    {
        return $this->type(CalendarEventType::Hearing);
    }

    /** No case attached — a standalone reminder or meeting. */
    public function standalone(): static
    {
        return $this->state(fn () => ['legal_case_id' => null]);
    }

    public function dueOn(string $when): static
    {
        return $this->state(fn () => ['starts_at' => $when]);
    }

    public function completed(?string $at = null): static
    {
        return $this->state(fn () => ['completed_at' => $at ?? now()]);
    }
}
