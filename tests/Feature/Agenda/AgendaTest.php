<?php

use App\Models\CalendarEvent;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('groups the requested week into seven days, Monday first', function () {
    // 2026-08-05 is a Wednesday → week runs Mon 08-03 .. Sun 08-09.
    CalendarEvent::factory()->recycle($this->user->workspace)->create([
        'starts_at' => '2026-08-05 10:00:00',
        'title' => 'Reunião de alinhamento',
    ]);
    // Outside the week — must not appear.
    CalendarEvent::factory()->recycle($this->user->workspace)->create([
        'starts_at' => '2026-08-20 10:00:00',
    ]);

    $this->get(route('agenda.index', ['semana' => '2026-08-05']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('agenda/index')
            ->where('week.start', '2026-08-03')
            ->where('week.end', '2026-08-09')
            ->has('days', 7)
            ->where('days.0.date', '2026-08-03')
            ->where('days.2.date', '2026-08-05')
            ->has('days.2.events', 1)
            ->where('days.2.events.0.title', 'Reunião de alinhamento')
            ->has('days.4.events', 0)
        );
});

test('week navigation points to the previous and next weeks', function () {
    $this->get(route('agenda.index', ['semana' => '2026-08-05']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('nav.previous', '2026-07-27')
            ->where('nav.next', '2026-08-10')
        );
});

test('does not show events from another workspace', function () {
    $theirs = User::factory()->create();
    CalendarEvent::factory()->recycle($theirs->workspace)->create([
        'starts_at' => '2026-08-05 10:00:00',
        'title' => 'Evento alheio',
    ]);

    $this->get(route('agenda.index', ['semana' => '2026-08-05']))
        ->assertInertia(fn (Assert $page) => $page->has('days.2.events', 0));
});
