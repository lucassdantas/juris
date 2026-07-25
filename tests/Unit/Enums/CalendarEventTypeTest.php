<?php

use App\Enums\CalendarEventType;

test('only fatal deadlines and hearings count as deadlines', function () {
    expect(CalendarEventType::FatalDeadline->countsAsDeadline())->toBeTrue()
        ->and(CalendarEventType::Hearing->countsAsDeadline())->toBeTrue()
        ->and(CalendarEventType::Meeting->countsAsDeadline())->toBeFalse()
        ->and(CalendarEventType::Reminder->countsAsDeadline())->toBeFalse();
});

test('a fatal deadline defaults to the end of its day, others to the work-day start', function () {
    expect(CalendarEventType::FatalDeadline->defaultTime())->toBe('23:59:59')
        ->and(CalendarEventType::Hearing->defaultTime())->toBe('09:00:00')
        ->and(CalendarEventType::Meeting->defaultTime())->toBe('09:00:00')
        ->and(CalendarEventType::Reminder->defaultTime())->toBe('09:00:00');
});

test('every type has a pt-BR label', function () {
    foreach (CalendarEventType::cases() as $type) {
        expect($type->label())->toBeString()->not->toBeEmpty();
    }
});
