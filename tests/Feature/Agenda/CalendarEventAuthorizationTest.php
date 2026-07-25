<?php

use App\Enums\UserRole;
use App\Models\CalendarEvent;
use App\Models\User;

test('cannot reach an event from another workspace', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $foreignEvent = CalendarEvent::factory()->recycle($theirs->workspace)->create();

    $this->actingAs($mine);

    // The workspace global scope makes it unreachable — 404, never 403.
    $this->put(route('events.update', $foreignEvent), [
        'type' => 'fatal_deadline',
        'title' => 'Invasão',
        'date' => '2026-08-01',
    ])->assertNotFound();

    $this->delete(route('events.destroy', $foreignEvent))->assertNotFound();
    $this->post(route('events.complete', $foreignEvent))->assertNotFound();
});

test('an assistant cannot delete a fatal deadline', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);

    $event = CalendarEvent::factory()->recycle($assistant->workspace)->create(); // fatal_deadline by default

    $this->actingAs($assistant)
        ->delete(route('events.destroy', $event))
        ->assertForbidden();

    expect(CalendarEvent::count())->toBe(1);
});

test('an assistant can delete a non-fatal event', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);

    $event = CalendarEvent::factory()->recycle($assistant->workspace)->hearing()->create();

    $this->actingAs($assistant)
        ->delete(route('events.destroy', $event))
        ->assertRedirect();

    expect(CalendarEvent::count())->toBe(0);
});
