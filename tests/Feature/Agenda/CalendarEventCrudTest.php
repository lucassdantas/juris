<?php

use App\Models\AuditLog;
use App\Models\CalendarEvent;
use App\Models\LegalCase;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->legalCase = LegalCase::factory()->recycle($this->user->workspace)->create();
});

test('creates a deadline tied to a case', function () {
    $this->post(route('events.store'), [
        'type' => 'fatal_deadline',
        'title' => 'Contestação',
        'date' => '2026-08-01',
        'legal_case_id' => $this->legalCase->id,
    ])->assertRedirect();

    $event = CalendarEvent::query()->firstOrFail();

    expect($event->title)->toBe('Contestação')
        ->and($event->legal_case_id)->toBe($this->legalCase->id)
        ->and($event->created_by)->toBe($this->user->id)
        // A fatal deadline given only a date runs until 23:59:59 São Paulo.
        ->and($event->starts_at->format('Y-m-d H:i:s'))->toBe('2026-08-01 23:59:59');
});

test('creates a standalone event with no case', function () {
    $this->post(route('events.store'), [
        'type' => 'reminder',
        'title' => 'Ligar para a cliente',
        'date' => '2026-08-01',
    ])->assertRedirect();

    expect(CalendarEvent::query()->firstOrFail()->legal_case_id)->toBeNull();
});

test('honors an explicit start time', function () {
    $this->post(route('events.store'), [
        'type' => 'hearing',
        'title' => 'Audiência de instrução',
        'date' => '2026-08-01',
        'time' => '14:30',
    ])->assertRedirect();

    expect(CalendarEvent::query()->firstOrFail()->starts_at->format('Y-m-d H:i'))->toBe('2026-08-01 14:30');
});

test('updates an event', function () {
    $event = CalendarEvent::factory()->recycle($this->user->workspace)->create(['title' => 'Antigo']);

    $this->put(route('events.update', $event), [
        'type' => 'fatal_deadline',
        'title' => 'Novo título',
        'date' => '2026-08-10',
    ])->assertRedirect();

    expect($event->refresh()->title)->toBe('Novo título');
});

test('completes and reopens a deadline', function () {
    $event = CalendarEvent::factory()->recycle($this->user->workspace)->create();

    $this->post(route('events.complete', $event))->assertRedirect();
    expect($event->refresh()->completed_at)->not->toBeNull();

    $this->post(route('events.reopen', $event))->assertRedirect();
    expect($event->refresh()->completed_at)->toBeNull();
});

test('deletes an event', function () {
    $event = CalendarEvent::factory()->recycle($this->user->workspace)->hearing()->create();

    $this->delete(route('events.destroy', $event))->assertRedirect();

    expect(CalendarEvent::count())->toBe(0);
});

test('writes an audit entry on creation', function () {
    $this->post(route('events.store'), [
        'type' => 'fatal_deadline',
        'title' => 'Prazo auditado',
        'date' => '2026-08-01',
    ])->assertRedirect();

    expect(AuditLog::query()->where('action', 'calendar_event.created')->exists())->toBeTrue();
});
