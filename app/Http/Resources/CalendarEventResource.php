<?php

namespace App\Http\Resources;

use App\Models\CalendarEvent;
use App\Support\Deadlines\DeadlineLabel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CalendarEvent
 */
class CalendarEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $state = $this->deadlineState();

        return [
            'uuid' => $this->uuid,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'title' => $this->title,
            'location' => $this->location,
            'notes' => $this->notes,
            'starts_at' => $this->starts_at->toIso8601String(),
            'starts_on' => $this->starts_at->toDateString(),
            'starts_time' => $this->starts_at->format('H:i'),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'ends_time' => $this->ends_at?->format('H:i'),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'is_completed' => $this->isCompleted(),
            'counts_as_deadline' => $this->countsAsDeadline(),
            'deadline_state' => $state?->value,
            'deadline_label' => $this->countsAsDeadline()
                ? DeadlineLabel::for($this->type, $this->starts_at, $this->completed_at, now())
                : null,
            'legal_case' => $this->whenLoaded('legalCase', fn () => $this->legalCase ? [
                'uuid' => $this->legalCase->uuid,
                'title' => $this->legalCase->title,
            ] : null),
            'assigned_to' => $this->whenLoaded('assignedTo', fn () => $this->assignedTo ? [
                'uuid' => $this->assignedTo->uuid,
                'name' => $this->assignedTo->name,
            ] : null),
        ];
    }

    /**
     * Compact shape for the semáforo shown on a case (list and Hub): just what
     * DeadlineBadge needs plus enough to describe the deadline. Null when the
     * case has no pending deadline. Reused everywhere so the badge is identical.
     *
     * @return array<string, mixed>|null
     */
    public static function badge(?CalendarEvent $event): ?array
    {
        if ($event === null) {
            return null;
        }

        $state = $event->deadlineState();

        if ($state === null) {
            return null;
        }

        return [
            'state' => $state->value,
            'label' => DeadlineLabel::for($event->type, $event->starts_at, $event->completed_at, now()),
            'date' => $event->starts_at->toDateString(),
            'type' => $event->type->value,
            'type_label' => $event->type->label(),
            'title' => $event->title,
        ];
    }
}
