<?php

namespace App\Actions\CalendarEvents;

use App\Models\CalendarEvent;
use App\Models\User;

class CreateCalendarEvent
{
    /**
     * @param  array<string, mixed>  $data  already validated (starts_at/ends_at
     *                                      normalized to São Paulo instants)
     */
    public function execute(array $data, User $actor): CalendarEvent
    {
        return CalendarEvent::query()->create([
            ...$data,
            'created_by' => $actor->id,
        ]);
    }
}
