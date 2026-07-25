<?php

use App\Models\CalendarEvent;
use App\Models\LegalCase;
use App\Models\TeamMember;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('requires a title', function () {
    $this->post(route('events.store'), [
        'type' => 'fatal_deadline',
        'date' => '2026-08-01',
    ])->assertSessionHasErrors('title');

    expect(CalendarEvent::count())->toBe(0);
});

test('requires a valid type', function () {
    $this->post(route('events.store'), [
        'type' => 'not_a_type',
        'title' => 'Algo',
        'date' => '2026-08-01',
    ])->assertSessionHasErrors('type');
});

test('rejects an end before the start', function () {
    $this->post(route('events.store'), [
        'type' => 'hearing',
        'title' => 'Audiência',
        'date' => '2026-08-01',
        'time' => '15:00',
        'end_time' => '14:00',
    ])->assertSessionHasErrors('ends_at');

    expect(CalendarEvent::count())->toBe(0);
});

test('rejects a case from another workspace', function () {
    $foreignCase = LegalCase::factory()->create(); // its own workspace

    $this->post(route('events.store'), [
        'type' => 'fatal_deadline',
        'title' => 'Prazo em processo alheio',
        'date' => '2026-08-01',
        'legal_case_id' => $foreignCase->id,
    ])->assertSessionHasErrors('legal_case_id');

    expect(CalendarEvent::count())->toBe(0);
});

test('rejects an assignee from another workspace', function () {
    $foreignMember = TeamMember::factory()->create(); // its own workspace

    $this->post(route('events.store'), [
        'type' => 'fatal_deadline',
        'title' => 'Prazo com responsável alheio',
        'date' => '2026-08-01',
        'assigned_to' => $foreignMember->id,
    ])->assertSessionHasErrors('assigned_to');

    expect(CalendarEvent::count())->toBe(0);
});
