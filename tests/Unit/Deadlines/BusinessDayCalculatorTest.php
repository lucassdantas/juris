<?php

use App\Enums\DeadlineStartRule;
use App\Support\Deadlines\BusinessDayCalculator;
use App\Support\Deadlines\HolidayCalendar;
use Carbon\CarbonImmutable;

/**
 * The single most safety-critical calculation in the system: a wrong date here
 * makes a lawyer miss a fatal deadline. Every expected date below was counted
 * by hand against the real 2026/2027 calendar, never taken from this class's
 * own output.
 *
 * Reference calendar — March 2026 starts on a Sunday, so:
 *   Fri 06/03 · Sat 07 · Sun 08 · Mon 09 · … · Fri 13 · Mon 16 · … · Fri 27 · Mon 30
 * April 2026: Wed 01 · Fri 03 (Sexta-feira Santa) · Mon 06 · Mon 13 · Mon 20 · Tue 21 (Tiradentes)
 */
function bdCalculator(array $extraHolidays = []): BusinessDayCalculator
{
    return new BusinessDayCalculator(new HolidayCalendar($extraHolidays));
}

function dueDate(string $reference, int $days, DeadlineStartRule $rule = DeadlineStartRule::Intimation, bool $doubled = false, array $extra = []): string
{
    return bdCalculator($extra)
        ->compute(CarbonImmutable::parse($reference, 'America/Sao_Paulo'), $days, $rule, $doubled)
        ->dueOn
        ->toDateString();
}

test('excludes the starting day and counts only business days (CPC arts. 219 e 224)', function () {
    // Intimação Friday 06/03/2026 → day 1 is Monday 09/03; 15 business days
    // land on Friday 27/03 (three full weeks, no holidays in between).
    expect(dueDate('2026-03-06', 15))->toBe('2026-03-27');
});

test('a one-day deadline is the very next business day', function () {
    expect(dueDate('2026-03-06', 1))->toBe('2026-03-09')   // Friday → Monday
        ->and(dueDate('2026-03-09', 1))->toBe('2026-03-10'); // Monday → Tuesday
});

test('a starting date on a non-business day rolls the count forward (art. 224 §1º)', function () {
    // Saturday 07/03 and Sunday 08/03 both start counting on Monday 09/03,
    // exactly like the Friday before them.
    expect(dueDate('2026-03-07', 5))->toBe('2026-03-13')
        ->and(dueDate('2026-03-08', 5))->toBe('2026-03-13')
        ->and(dueDate('2026-03-06', 5))->toBe('2026-03-13');
});

test('a holiday inside the window pushes the due date', function () {
    // Intimação Monday 13/04/2026, 6 business days: 14, 15, 16, 17, 20 and then
    // Tiradentes (Tue 21) is skipped → Wednesday 22/04.
    expect(dueDate('2026-04-13', 6))->toBe('2026-04-22')
        // Five days stop before the holiday and are unaffected.
        ->and(dueDate('2026-04-13', 5))->toBe('2026-04-20');
});

test('a due date landing on a holiday is postponed, never anticipated', function () {
    // Intimação Monday 30/03/2026, 4 business days: 31/03, 01/04, 02/04 and
    // then Sexta-feira Santa (03/04) is skipped → Monday 06/04.
    expect(dueDate('2026-03-30', 4))->toBe('2026-04-06');
});

test('a movable feast is skipped in any year', function () {
    // Carnaval 2027 falls on 08-09/02 (Easter 28/03/2027).
    // Intimação Friday 05/02/2027 → 08 and 09/02 are Carnaval and 10/02 is Ash
    // Wednesday, so day 1 is only Thursday 11/02 and day 2 is Friday 12/02.
    expect(dueDate('2027-02-05', 2))->toBe('2027-02-12');
});

test('the forensic recess suspends the count across the year boundary', function () {
    // Intimação Tuesday 15/12/2026 → days 1-3 are 16, 17 and 18/12. The recess
    // (20/12–20/01) swallows everything until Thursday 21/01/2027, which is
    // day 4; the remaining eleven days run to Friday 05/02/2027.
    expect(dueDate('2026-12-15', 15))->toBe('2027-02-05');
});

test('a deadline starting inside the recess only begins after it', function () {
    // Intimação on 05/01/2027, in the middle of the recess: day 1 can only be
    // 21/01/2027, so five business days end on Wednesday 27/01.
    expect(dueDate('2027-01-05', 5))->toBe('2027-01-27');
});

test('prazo em dobro doubles the business days, not the calendar days (arts. 183/186/229)', function () {
    // The same 15-day deadline of the first test, doubled to 30 business days,
    // crossing Sexta-feira Santa (03/04) → Monday 20/04/2026.
    expect(dueDate('2026-03-06', 15, doubled: true))->toBe('2026-04-20')
        // And it is genuinely 2x the count, not 2x the elapsed days.
        ->and(dueDate('2026-03-06', 30))->toBe('2026-04-20');
});

test('the DJe rule costs one extra business day before the count starts (art. 224 §§2º-3º)', function () {
    // Disponibilizado Friday 06/03/2026 → publicação Monday 09/03 → the count
    // starts Tuesday 10/03 → fifteen business days end on Monday 30/03.
    expect(dueDate('2026-03-06', 15, DeadlineStartRule::DjeAvailability))->toBe('2026-03-30')
        // Later than the intimação reading of the very same date — reading one
        // as the other is how a deadline gets lost by hand.
        ->and(dueDate('2026-03-06', 15, DeadlineStartRule::Intimation))->toBe('2026-03-27');
});

test('the DJe publication itself skips holidays', function () {
    // Disponibilizado Thursday 02/04/2026; 03/04 is Sexta-feira Santa, so
    // publicação is Monday 06/04 and the count starts Tuesday 07/04.
    $computation = bdCalculator()->compute(
        CarbonImmutable::parse('2026-04-02', 'America/Sao_Paulo'),
        5,
        DeadlineStartRule::DjeAvailability,
    );

    expect($computation->publicationDate->toDateString())->toBe('2026-04-06')
        ->and($computation->countingStartsOn->toDateString())->toBe('2026-04-07')
        ->and($computation->dueOn->toDateString())->toBe('2026-04-13');
});

test("a workspace's own holiday changes the result", function () {
    $extra = ['2026-03-16' => 'Aniversário da cidade'];

    // Six business days from Friday 06/03 normally end on Monday 16/03.
    expect(dueDate('2026-03-06', 6))->toBe('2026-03-16')
        // With the municipal holiday on that Monday, they end on Tuesday 17/03.
        ->and(dueDate('2026-03-06', 6, extra: $extra))->toBe('2026-03-17');
});

test('reports the reasoning so the lawyer can audit the count', function () {
    $computation = bdCalculator()->compute(
        CarbonImmutable::parse('2026-04-13', 'America/Sao_Paulo'),
        6,
    );

    expect($computation->publicationDate->toDateString())->toBe('2026-04-13')
        ->and($computation->countingStartsOn->toDateString())->toBe('2026-04-14')
        ->and($computation->dueOn->toDateString())->toBe('2026-04-22')
        ->and($computation->requestedDays)->toBe(6)
        ->and($computation->effectiveDays)->toBe(6)
        ->and($computation->doubled)->toBeFalse()
        ->and($computation->skipped)->toBe([
            ['date' => '2026-04-18', 'reason' => 'Sábado'],
            ['date' => '2026-04-19', 'reason' => 'Domingo'],
            ['date' => '2026-04-21', 'reason' => 'Tiradentes (feriado nacional)'],
        ]);
});

test('doubling is reported as such', function () {
    $computation = bdCalculator()->compute(
        CarbonImmutable::parse('2026-03-06', 'America/Sao_Paulo'),
        15,
        DeadlineStartRule::Intimation,
        doubled: true,
    );

    expect($computation->requestedDays)->toBe(15)
        ->and($computation->effectiveDays)->toBe(30)
        ->and($computation->doubled)->toBeTrue();
});

test('the result does not depend on the timezone of the given instant', function () {
    // 2026-03-07 02:00 UTC is Friday 06/03 23:00 in São Paulo. Read naively in
    // UTC it would be a Saturday and shift the whole count.
    $utc = CarbonImmutable::parse('2026-03-07 02:00:00', 'UTC');

    expect(bdCalculator()->compute($utc, 15)->dueOn->toDateString())->toBe('2026-03-27');
});

test('the time of day of the reference is irrelevant', function () {
    expect(dueDate('2026-03-06 00:00:01', 15))->toBe('2026-03-27')
        ->and(dueDate('2026-03-06 23:59:59', 15))->toBe('2026-03-27');
});

test('rejects a nonsensical number of days instead of guessing', function (int $days) {
    bdCalculator()->compute(CarbonImmutable::parse('2026-03-06', 'America/Sao_Paulo'), $days);
})->with([0, -1, 366])->throws(InvalidArgumentException::class);

test('nextBusinessDay is strictly after the given day', function () {
    $calculator = bdCalculator();

    // A business day still moves forward — "next", not "next or same".
    expect($calculator->nextBusinessDay(CarbonImmutable::parse('2026-03-09', 'America/Sao_Paulo'))->toDateString())
        ->toBe('2026-03-10')
        // Friday jumps the weekend.
        ->and($calculator->nextBusinessDay(CarbonImmutable::parse('2026-03-06', 'America/Sao_Paulo'))->toDateString())
        ->toBe('2026-03-09');
});
