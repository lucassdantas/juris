<?php

namespace App\Http\Controllers\CalendarEvents;

use App\Actions\CalendarEvents\CompleteCalendarEvent;
use App\Actions\CalendarEvents\CreateCalendarEvent;
use App\Actions\CalendarEvents\DeleteCalendarEvent;
use App\Actions\CalendarEvents\ReopenCalendarEvent;
use App\Actions\CalendarEvents\UpdateCalendarEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\CalendarEvents\StoreCalendarEventRequest;
use App\Http\Requests\CalendarEvents\UpdateCalendarEventRequest;
use App\Models\CalendarEvent;
use Illuminate\Http\RedirectResponse;

class CalendarEventController extends Controller
{
    public function store(StoreCalendarEventRequest $request, CreateCalendarEvent $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->user());

        return back()->with('success', 'Compromisso adicionado.');
    }

    public function update(UpdateCalendarEventRequest $request, CalendarEvent $calendarEvent, UpdateCalendarEvent $action): RedirectResponse
    {
        $action->execute($calendarEvent, $request->validated());

        return back()->with('success', 'Compromisso atualizado.');
    }

    public function destroy(CalendarEvent $calendarEvent, DeleteCalendarEvent $action): RedirectResponse
    {
        $this->authorize('delete', $calendarEvent);

        $action->execute($calendarEvent);

        return back()->with('success', 'Compromisso removido.');
    }

    public function complete(CalendarEvent $calendarEvent, CompleteCalendarEvent $action): RedirectResponse
    {
        $this->authorize('complete', $calendarEvent);

        $action->execute($calendarEvent);

        return back()->with('success', 'Prazo marcado como cumprido.');
    }

    public function reopen(CalendarEvent $calendarEvent, ReopenCalendarEvent $action): RedirectResponse
    {
        $this->authorize('complete', $calendarEvent);

        $action->execute($calendarEvent);

        return back()->with('success', 'Prazo reaberto.');
    }
}
