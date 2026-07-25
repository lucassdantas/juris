<?php

namespace App\Actions\CalendarEvents;

use App\Models\CalendarEvent;

/**
 * Marks a prazo/audiência as fulfilled. A completed deadline stops coloring
 * the semáforo and drops out of the daily digest.
 */
class CompleteCalendarEvent
{
    public function execute(CalendarEvent $event): CalendarEvent
    {
        $event->update(['completed_at' => now()]);

        return $event->refresh();
    }
}
