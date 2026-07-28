<?php

use App\Enums\PaymentStatus;
use App\Support\Financials\PaymentStatusCalculator;
use Carbon\CarbonImmutable;

/** "Now" fixed at midday São Paulo, matching DeadlineStatusCalculatorTest's convention. */
function fixedFinancialNow(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-07-25 12:00:00', 'America/Sao_Paulo');
}

test('derives the payment status from the São Paulo calendar day', function (string $dueLocal, ?PaymentStatus $expected) {
    $due = CarbonImmutable::parse($dueLocal, 'America/Sao_Paulo');

    expect(PaymentStatusCalculator::statusFor($due, null, fixedFinancialNow()))->toBe($expected);
})->with([
    'overdue by days' => ['2026-07-20', PaymentStatus::Overdue],
    'overdue by one day' => ['2026-07-24', PaymentStatus::Overdue],
    'due today is not yet overdue' => ['2026-07-25', PaymentStatus::Open],
    'due tomorrow' => ['2026-07-26', PaymentStatus::Open],
    'due far in the future' => ['2026-12-31', PaymentStatus::Open],
]);

test('a paid installment is always Paid, even if it was paid late', function () {
    $due = CarbonImmutable::parse('2026-07-10', 'America/Sao_Paulo'); // long overdue
    $paidAt = CarbonImmutable::parse('2026-07-20 15:00:00', 'America/Sao_Paulo');

    expect(PaymentStatusCalculator::statusFor($due, $paidAt, fixedFinancialNow()))->toBe(PaymentStatus::Paid);
});

test('paid today counts as Paid even though the due date is today too', function () {
    $due = CarbonImmutable::parse('2026-07-25', 'America/Sao_Paulo');
    $paidAt = CarbonImmutable::parse('2026-07-25 09:00:00', 'America/Sao_Paulo');

    expect(PaymentStatusCalculator::statusFor($due, $paidAt, fixedFinancialNow()))->toBe(PaymentStatus::Paid);
});

test('a due date late in the day São Paulo still counts as due today when UTC has already rolled over', function () {
    // 22:00 in SP is already 01:00 UTC of the next calendar day. A naive
    // UTC-based comparison would call tomorrow's parcela already due.
    $now = CarbonImmutable::parse('2026-07-25 22:00:00', 'America/Sao_Paulo');
    $due = CarbonImmutable::parse('2026-07-25', 'America/Sao_Paulo');

    expect(PaymentStatusCalculator::statusFor($due, null, $now))->toBe(PaymentStatus::Open);
});

test('becomes overdue right after midnight São Paulo, not midnight UTC', function () {
    // 21:30 SP on the 25th is already the 26th in UTC. The parcela due on the
    // 25th must already read Overdue from the São Paulo calendar's point of
    // view, even though UTC's calendar day hasn't rolled over to the 26th yet
    // relative to a due date compared naively.
    $now = CarbonImmutable::parse('2026-07-26 00:30:00', 'America/Sao_Paulo');
    $due = CarbonImmutable::parse('2026-07-25', 'America/Sao_Paulo');

    expect(PaymentStatusCalculator::statusFor($due, null, $now))->toBe(PaymentStatus::Overdue);
});

test('the result is independent of the timezone the instants carry', function () {
    $nowUtc = CarbonImmutable::parse('2026-07-25 15:00:00', 'UTC');   // 12:00 SP, 25/07
    $dueUtc = CarbonImmutable::parse('2026-07-24 03:00:00', 'UTC');   // 00:00 SP, 24/07 — overdue

    expect(PaymentStatusCalculator::statusFor($dueUtc, null, $nowUtc))->toBe(PaymentStatus::Overdue);
});
