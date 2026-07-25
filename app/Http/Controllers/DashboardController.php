<?php

namespace App\Http\Controllers;

use App\Http\Resources\CalendarEventResource;
use App\Queries\AgendaQuery;
use App\Support\Calendar\EventFormOptions;
use App\Support\Deadlines\DeadlineCalculator;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Meu Dia" — the cockpit that answers "o que vence e o que acontece hoje?".
 * The heart of the product's value proposition.
 */
class DashboardController extends Controller
{
    public function index(AgendaQuery $agenda): Response
    {
        $overdue = $agenda->overdue();
        $dueToday = $agenda->dueToday();
        $today = CarbonImmutable::now(DeadlineCalculator::TIMEZONE);

        return Inertia::render('dashboard', [
            'today' => $today->toDateString(),
            // resolve() keeps these as plain arrays (no 'data' wrapper) so the
            // Inertia props read directly, matching nested resource behavior.
            'overdue' => CalendarEventResource::collection($overdue)->resolve(),
            'due_today' => CalendarEventResource::collection($dueToday)->resolve(),
            'upcoming' => CalendarEventResource::collection($agenda->upcoming(7))->resolve(),
            'today_agenda' => CalendarEventResource::collection($agenda->day($today))->resolve(),
            'counters' => [
                'overdue' => $overdue->count(),
                'due_today' => $dueToday->count(),
                'hearings_week' => $agenda->hearingsInWeek(),
            ],
            'options' => EventFormOptions::build(),
        ]);
    }
}
