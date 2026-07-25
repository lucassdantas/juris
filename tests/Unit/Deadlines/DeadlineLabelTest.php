<?php

use App\Enums\CalendarEventType;
use App\Support\Deadlines\DeadlineLabel;
use Carbon\CarbonImmutable;

function labelNow(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-07-25 12:00:00', 'America/Sao_Paulo');
}

test('phrases a fatal deadline in pt-BR', function (string $dueLocal, string $expected) {
    $due = CarbonImmutable::parse($dueLocal, 'America/Sao_Paulo');

    expect(DeadlineLabel::for(CalendarEventType::FatalDeadline, $due, null, labelNow()))->toBe($expected);
})->with([
    'today' => ['2026-07-25 23:59:59', 'Vence hoje'],
    'overdue one' => ['2026-07-24 23:59:59', 'Vencido há 1 dia'],
    'overdue many' => ['2026-07-22 23:59:59', 'Vencido há 3 dias'],
    'in one day' => ['2026-07-26 23:59:59', 'Vence em 1 dia'],
    'in five days' => ['2026-07-30 23:59:59', 'Vence em 5 dias'],
]);

test('phrases a hearing with its own wording', function (string $dueLocal, string $expected) {
    $due = CarbonImmutable::parse($dueLocal, 'America/Sao_Paulo');

    expect(DeadlineLabel::for(CalendarEventType::Hearing, $due, null, labelNow()))->toBe($expected);
})->with([
    'today' => ['2026-07-25 14:00:00', 'Audiência hoje'],
    'in two days' => ['2026-07-27 14:00:00', 'Audiência em 2 dias'],
    'overdue' => ['2026-07-23 14:00:00', 'Audiência há 2 dias'],
]);

test('a fulfilled event reads as cumprido', function () {
    $due = CarbonImmutable::parse('2026-07-20 23:59:59', 'America/Sao_Paulo');
    $completedAt = CarbonImmutable::parse('2026-07-19 10:00:00', 'America/Sao_Paulo');

    expect(DeadlineLabel::for(CalendarEventType::FatalDeadline, $due, $completedAt, labelNow()))->toBe('Cumprido');
});
