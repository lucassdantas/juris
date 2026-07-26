<?php

use App\Support\Deadlines\HolidayCalendar;
use Carbon\CarbonImmutable;

function spDay(string $date): CarbonImmutable
{
    return CarbonImmutable::parse($date, 'America/Sao_Paulo');
}

test('weekends are never business days', function () {
    $calendar = HolidayCalendar::nationalOnly();

    // 2026-03-07 is a Saturday, 2026-03-08 a Sunday, 2026-03-09 a Monday.
    expect($calendar->isBusinessDay(spDay('2026-03-07')))->toBeFalse()
        ->and($calendar->reasonFor(spDay('2026-03-07')))->toBe('Sábado')
        ->and($calendar->isBusinessDay(spDay('2026-03-08')))->toBeFalse()
        ->and($calendar->reasonFor(spDay('2026-03-08')))->toBe('Domingo')
        ->and($calendar->isBusinessDay(spDay('2026-03-09')))->toBeTrue()
        ->and($calendar->reasonFor(spDay('2026-03-09')))->toBeNull();
});

test('national holidays are not business days and say so', function () {
    $calendar = HolidayCalendar::nationalOnly();

    // 2026-04-21 (Tiradentes) is a Tuesday — a weekday, so only the holiday
    // list can rule it out.
    expect($calendar->isBusinessDay(spDay('2026-04-21')))->toBeFalse()
        ->and($calendar->reasonFor(spDay('2026-04-21')))->toBe('Tiradentes (feriado nacional)')
        // Movable: Good Friday 2026.
        ->and($calendar->reasonFor(spDay('2026-04-03')))->toBe('Sexta-feira Santa (feriado nacional)')
        // Movable: Carnaval Tuesday 2026.
        ->and($calendar->reasonFor(spDay('2026-02-17')))->toBe('Carnaval (feriado nacional)');
});

test('the forensic recess covers 20/12 to 20/01, both inclusive (CPC art. 220)', function (string $date, bool $isBusinessDay) {
    expect(HolidayCalendar::nationalOnly()->isBusinessDay(spDay($date)))->toBe($isBusinessDay);
})->with([
    // 19/12/2025 is a Friday — the last business day before the recess.
    'day before the recess' => ['2025-12-19', true],
    'recess starts on the 20th' => ['2025-12-20', false], // Saturday, but also recess
    'first weekday of the recess' => ['2025-12-22', false], // Monday, inside
    'new years eve' => ['2025-12-31', false],
    'mid january' => ['2026-01-14', false],               // Wednesday, inside
    'last day of the recess' => ['2026-01-20', false],    // Tuesday, inclusive
    'first business day after the recess' => ['2026-01-21', true], // Wednesday
]);

test('the recess straddles the year boundary', function () {
    $calendar = HolidayCalendar::nationalOnly();

    expect($calendar->isInRecess(spDay('2026-12-20')))->toBeTrue()
        ->and($calendar->isInRecess(spDay('2027-01-20')))->toBeTrue()
        ->and($calendar->isInRecess(spDay('2026-12-19')))->toBeFalse()
        ->and($calendar->isInRecess(spDay('2027-01-21')))->toBeFalse();
});

test("a workspace's own holiday removes the day and is labelled as its own", function () {
    $calendar = new HolidayCalendar(['2026-03-16' => 'Aniversário da cidade']);

    expect($calendar->isBusinessDay(spDay('2026-03-16')))->toBeFalse()
        ->and($calendar->reasonFor(spDay('2026-03-16')))->toBe('Aniversário da cidade (feriado do escritório)')
        // Another workspace's calendar, without it, keeps the day working.
        ->and(HolidayCalendar::nationalOnly()->isBusinessDay(spDay('2026-03-16')))->toBeTrue();
});

test('the day boundary is São Paulo, not the instant timezone', function () {
    // 2026-03-07 02:00 UTC is still Friday 06/03 23:00 in São Paulo: a business
    // day here, a Saturday to a naive UTC reading.
    $instant = CarbonImmutable::parse('2026-03-07 02:00:00', 'UTC');

    expect(HolidayCalendar::nationalOnly()->isBusinessDay($instant))->toBeTrue();
});
