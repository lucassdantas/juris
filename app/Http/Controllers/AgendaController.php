<?php

namespace App\Http\Controllers;

use App\Http\Resources\CalendarEventResource;
use App\Queries\AgendaQuery;
use App\Support\Calendar\EventFormOptions;
use App\Support\Deadlines\DeadlineCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Weekly agenda (tela 1d): a Monday–Sunday grid of the workspace's events.
 */
class AgendaController extends Controller
{
    public function index(Request $request, AgendaQuery $agenda): Response
    {
        $anchor = $this->resolveAnchor($request->string('semana')->value());
        $range = $agenda->weekRange($anchor);
        $events = $agenda->week($anchor);

        $byDay = $events->groupBy(fn ($event) => $event->starts_at->toDateString());

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $range['start']->addDays($i);
            $key = $date->toDateString();

            $days[] = [
                'date' => $key,
                'events' => CalendarEventResource::collection($byDay->get($key, collect()))->resolve(),
            ];
        }

        return Inertia::render('agenda/index', [
            'week' => [
                'start' => $range['start']->toDateString(),
                'end' => $range['end']->toDateString(),
            ],
            'days' => $days,
            'nav' => [
                'previous' => $range['start']->subWeek()->toDateString(),
                'next' => $range['start']->addWeek()->toDateString(),
                'today' => CarbonImmutable::now(DeadlineCalculator::TIMEZONE)->toDateString(),
            ],
            'options' => EventFormOptions::build(),
        ]);
    }

    private function resolveAnchor(?string $week): CarbonImmutable
    {
        $tz = DeadlineCalculator::TIMEZONE;

        if (blank($week)) {
            return CarbonImmutable::now($tz);
        }

        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $week, $tz)->startOfDay();
        } catch (\Throwable) {
            return CarbonImmutable::now($tz);
        }
    }
}
