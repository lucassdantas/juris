<?php

use App\Enums\DeadlineState;
use App\Support\Deadlines\DeadlineStatusCalculator;
use Carbon\CarbonImmutable;

/**
 * "Now" is fixed at midday SÃ£o Paulo for every case so the expectations read
 * as calendar-day distances, independent of the machine clock.
 */
function fixedNow(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-07-25 12:00:00', 'America/Sao_Paulo');
}

test('derives the semÃ¡foro state from the SÃ£o Paulo calendar day', function (string $dueLocal, ?DeadlineState $expected) {
    $due = CarbonImmutable::parse($dueLocal, 'America/Sao_Paulo');

    expect(DeadlineStatusCalculator::stateFor($due, null, fixedNow()))->toBe($expected);
})->with([
    'overdue by days' => ['2026-07-20 23:59:59', DeadlineState::Danger],
    'overdue by one day' => ['2026-07-24 23:59:59', DeadlineState::Danger],
    'due today at 23:59' => ['2026-07-25 23:59:59', DeadlineState::Danger],
    'due today, earlier' => ['2026-07-25 09:00:00', DeadlineState::Danger],
    'due tomorrow' => ['2026-07-26 23:59:59', DeadlineState::Warning],
    'due in seven days' => ['2026-08-01 23:59:59', DeadlineState::Warning],
    'due in eight days' => ['2026-08-02 09:00:00', DeadlineState::Ok],
    'due far away' => ['2026-12-31 23:59:59', DeadlineState::Ok],
]);

test('a fulfilled deadline is no longer a pending deadline', function () {
    $due = CarbonImmutable::parse('2026-07-10 23:59:59', 'America/Sao_Paulo'); // long overdue
    $completedAt = CarbonImmutable::parse('2026-07-09 15:00:00', 'America/Sao_Paulo');

    expect(DeadlineStatusCalculator::stateFor($due, $completedAt, fixedNow()))->toBeNull();
});

test('a deadline at 23:59 SÃ£o Paulo still counts as due today when UTC has already rolled over', function () {
    // 22:00 in SP is already 01:00 UTC of the next calendar day. A naive
    // UTC-based comparison would call this deadline "overdue" or "tomorrow";
    // the SÃ£o Paulo boundary keeps it correctly "due today" (Danger).
    $now = CarbonImmutable::parse('2026-07-25 22:00:00', 'America/Sao_Paulo');
    $due = CarbonImmutable::parse('2026-07-25 23:59:59', 'America/Sao_Paulo');

    expect(DeadlineStatusCalculator::stateFor($due, null, $now))->toBe(DeadlineState::Danger);
});

test('tomorrow in SÃ£o Paulo is warning even when evaluated late in the day', function () {
    $now = CarbonImmutable::parse('2026-07-25 22:00:00', 'America/Sao_Paulo');
    $due = CarbonImmutable::parse('2026-07-26 23:59:59', 'America/Sao_Paulo');

    expect(DeadlineStatusCalculator::stateFor($due, null, $now))->toBe(DeadlineState::Warning);
});

test('the result is independent of the timezone the instants carry', function () {
    // Same physical instants, expressed in UTC, must yield the same state:
    // the calculator converts to the domain timezone itself.
    $nowUtc = CarbonImmutable::parse('2026-07-25 15:00:00', 'UTC');       // 12:00 SP
    $dueUtc = CarbonImmutable::parse('2026-07-26 02:59:59', 'UTC');       // 23:59:59 SP, 25/07

    expect(DeadlineStatusCalculator::stateFor($dueUtc, null, $nowUtc))->toBe(DeadlineState::Danger);
});

test('daysUntil is signed whole calendar days in SÃ£o Paulo', function (string $dueLocal, int $expected) {
    $due = CarbonImmutable::parse($dueLocal, 'America/Sao_Paulo');

    expect(DeadlineStatusCalculator::daysUntil($due, fixedNow()))->toBe($expected);
})->with([
    'three days overdue' => ['2026-07-22 23:59:59', -3],
    'due today' => ['2026-07-25 00:00:01', 0],
    'due in one day' => ['2026-07-26 08:00:00', 1],
    'due in ten days' => ['2026-08-04 23:59:59', 10],
]);
