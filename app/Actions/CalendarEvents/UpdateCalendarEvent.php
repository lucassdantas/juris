<?php

namespace App\Actions\CalendarEvents;

use App\Models\CalendarEvent;

class UpdateCalendarEvent
{
    /**
     * @param  array<string, mixed>  $data  already validated by UpdateCalendarEventRequest
     */
    public function execute(CalendarEvent $event, array $data): CalendarEvent
    {
        $event->update($data);

        return $event->refresh();
    }
}
