<?php

namespace App\Actions\CalendarEvents;

use App\Models\CalendarEvent;

class DeleteCalendarEvent
{
    public function execute(CalendarEvent $event): void
    {
        $event->delete();
    }
}
