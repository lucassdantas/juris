<?php

namespace App\Http\Controllers\Calendar;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
    $events = CalendarEvent::query()
            ->get()
            ->map(fn($event) => [
                'id' => $event->id,
                'title' => $event->title,
                'start' => $event->start_ datetime->toIso8601String(),
                'end' => $event->end_ datetime->toIso8601String(),
                'allDay' => $event->all_day,
                'extendedProps' => [
                    'type' => $event->type,
                    'location' => $event->location,
                ]
            ]);

        return Inertia::render('Calendar/Index', [
            'events' => $events,
        ]);
    }
}
