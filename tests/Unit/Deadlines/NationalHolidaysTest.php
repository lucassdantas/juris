<?php

use App\Support\Deadlines\NationalHolidays;

/**
 * The expected dates below are the real Brazilian calendar, taken from the
 * civil/ecclesiastical calendar — never from this class's own output. If the
 * Easter arithmetic ever drifts, these fail.
 */
test('computes Easter Sunday for known years', function (int $year, string $expected) {
    expect(NationalHolidays::easter($year)->toDateString())->toBe($expected);
})->with([
    [2024, '2024-03-31'],
    [2025, '2025-04-20'],
    [2026, '2026-04-05'],
    [2027, '2027-03-28'],
    [2028, '2028-04-16'],
    [2030, '2030-04-21'],
]);

test('derives the movable feasts from Easter', function (int $year, string $date, string $name) {
    expect(NationalHolidays::forYear($year))->toHaveKey($date, $name);
})->with([
    // Carnaval 2026: 16-17/02 · Cinzas 18/02 · Sexta-feira Santa 03/04 · Corpus Christi 04/06
    'carnaval monday 2026' => [2026, '2026-02-16', 'Carnaval'],
    'carnaval tuesday 2026' => [2026, '2026-02-17', 'Carnaval'],
    'ash wednesday 2026' => [2026, '2026-02-18', 'Quarta-feira de Cinzas'],
    'good friday 2026' => [2026, '2026-04-03', 'Sexta-feira Santa'],
    'corpus christi 2026' => [2026, '2026-06-04', 'Corpus Christi'],
    // A different year, to prove the offsets are not hardcoded to 2026.
    'carnaval tuesday 2025' => [2025, '2025-03-04', 'Carnaval'],
    'good friday 2025' => [2025, '2025-04-18', 'Sexta-feira Santa'],
    'corpus christi 2025' => [2025, '2025-06-19', 'Corpus Christi'],
    'carnaval tuesday 2027' => [2027, '2027-02-09', 'Carnaval'],
]);

test('includes every fixed national holiday', function () {
    $holidays = NationalHolidays::forYear(2026);

    expect($holidays)
        ->toHaveKey('2026-01-01', 'Confraternização Universal')
        ->toHaveKey('2026-04-21', 'Tiradentes')
        ->toHaveKey('2026-05-01', 'Dia do Trabalho')
        ->toHaveKey('2026-09-07', 'Independência do Brasil')
        ->toHaveKey('2026-10-12', 'Nossa Senhora Aparecida')
        ->toHaveKey('2026-11-02', 'Finados')
        ->toHaveKey('2026-11-15', 'Proclamação da República')
        ->toHaveKey('2026-12-25', 'Natal');
});

test('Consciência Negra is national only from 2024 (Lei 14.759/2023)', function () {
    expect(NationalHolidays::forYear(2023))->not->toHaveKey('2023-11-20')
        ->and(NationalHolidays::forYear(2024))->toHaveKey('2024-11-20', 'Consciência Negra')
        ->and(NationalHolidays::forYear(2026))->toHaveKey('2026-11-20', 'Consciência Negra');
});

test('returns the dates sorted, so the list can go straight to the screen', function () {
    $dates = array_keys(NationalHolidays::forYear(2026));
    $sorted = $dates;
    sort($sorted);

    expect($dates)->toBe($sorted);
});

test('a year has 14 national non-working days from 2024 on', function () {
    // 9 fixed (including Consciência Negra) + 5 movable.
    expect(NationalHolidays::forYear(2026))->toHaveCount(14)
        ->and(NationalHolidays::forYear(2025))->toHaveCount(14);
});
