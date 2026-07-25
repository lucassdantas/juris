<?php

namespace App\Http\Requests\CalendarEvents;

/**
 * Same shape and normalization as creating; only the authorization target
 * differs (the existing event, via the CalendarEventPolicy).
 */
class UpdateCalendarEventRequest extends StoreCalendarEventRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('calendarEvent'));
    }
}
