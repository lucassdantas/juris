<?php

namespace App\Actions\CalendarEvents;

use App\Models\CalendarEvent;

/**
 * Undoes a completion (marked done by mistake) — the deadline goes back to
 * pending and its semáforo lights up again.
 */
class ReopenCalendarEvent
{
    public function execute(CalendarEvent $event): CalendarEvent
    {
        $event->update(['completed_at' => null]);

        return $event->refresh();
    }
}
