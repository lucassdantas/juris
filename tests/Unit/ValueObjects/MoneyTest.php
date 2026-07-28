<?php

use App\ValueObjects\Money;

// --- fromCents / cents -------------------------------------------------

test('wraps a non-negative integer number of cents', function () {
    expect(Money::fromCents(12345)->cents())->toBe(12345);
    expect(Money::fromCents(0)->cents())->toBe(0);
});

test('rejects a negative number of cents', function () {
    expect(fn () => Money::fromCents(-1))->toThrow(InvalidArgumentException::class);
});

test('zero() is the same as fromCents(0)', function () {
    expect(Money::zero()->equals(Money::fromCents(0)))->toBeTrue();
});

// --- fromInput -----------------------------------------------------------

test('parses BR-formatted input with thousands and decimal comma', function (string $input, int $expectedCents) {
    expect(Money::fromInput($input)->cents())->toBe($expectedCents);
})->with([
    ['1.234,56', 123456],
    ['1234,56', 123456],
    ['R$ 1.234,56', 123456],
    ['R$1.234,56', 123456],
    ['  1.234,56  ', 123456],
    ['1.234.567,89', 123456789],
    ['0,01', 1],
    ['0,00', 0],
    ['1234', 123400],
    ['1234.56', 123456],
    ['1234,5', 123450],
]);

test('rejects an empty amount', function (string $input) {
    expect(fn () => Money::fromInput($input))->toThrow(InvalidArgumentException::class);
})->with(['', '   ', 'R$']);

test('rejects a negative amount', function () {
    expect(fn () => Money::fromInput('-100,00'))->toThrow(InvalidArgumentException::class);
});

test('rejects an amount with more than two decimal digits', function () {
    expect(fn () => Money::fromInput('12,345'))->toThrow(InvalidArgumentException::class);
});

test('rejects non-numeric input', function () {
    expect(fn () => Money::fromInput('não é dinheiro'))->toThrow(InvalidArgumentException::class);
});

// --- add / subtract --------------------------------------------------------

test('add sums two amounts exactly', function () {
    expect(Money::fromCents(150)->add(Money::fromCents(250))->cents())->toBe(400);
});

test('subtract never goes negative', function () {
    expect(fn () => Money::fromCents(100)->subtract(Money::fromCents(101)))
        ->toThrow(InvalidArgumentException::class);
});

test('subtract to exactly zero is allowed', function () {
    expect(Money::fromCents(100)->subtract(Money::fromCents(100))->isZero())->toBeTrue();
});

// --- allocate: the invariant that matters most ----------------------------

test('allocate never loses or invents a centavo, across many totals and split counts', function (int $totalCents) {
    for ($parts = 1; $parts <= 60; $parts++) {
        $installments = Money::fromCents($totalCents)->allocate($parts);

        expect($installments)->toHaveCount($parts);

        $sum = array_reduce($installments, fn (int $carry, Money $m) => $carry + $m->cents(), 0);

        expect($sum)->toBe($totalCents);
    }
})->with([
    'zero' => [0],
    'one cent' => [1],
    'round hundred' => [100],
    'not evenly divisible by almost anything' => [10_001],
    'a large prime' => [999_983],
    'six figures, round' => [999_999],
]);

test('100 split 3 ways is 34/33/33, never 33/33/33', function () {
    $parts = Money::fromCents(100)->allocate(3);

    expect(array_map(fn (Money $m) => $m->cents(), $parts))->toBe([34, 33, 33]);
});

test('10 split 3 ways is 4/3/3', function () {
    $parts = Money::fromCents(10)->allocate(3);

    expect(array_map(fn (Money $m) => $m->cents(), $parts))->toBe([4, 3, 3]);
});

test('1 split 2 ways is 1/0, an installment can legitimately be zero', function () {
    $parts = Money::fromCents(1)->allocate(2);

    expect(array_map(fn (Money $m) => $m->cents(), $parts))->toBe([1, 0]);
});

test('zero split N ways is N zero installments, not an error', function () {
    $parts = Money::zero()->allocate(5);

    expect(array_map(fn (Money $m) => $m->cents(), $parts))->toBe([0, 0, 0, 0, 0]);
});

test('splitting into a single installment returns the whole amount unchanged', function () {
    $parts = Money::fromCents(12345)->allocate(1);

    expect($parts)->toHaveCount(1)
        ->and($parts[0]->cents())->toBe(12345);
});

test('rejects splitting into zero or fewer installments', function (int $parts) {
    expect(fn () => Money::fromCents(100)->allocate($parts))->toThrow(InvalidArgumentException::class);
})->with([0, -1]);

// --- comparisons -----------------------------------------------------------

test('equals compares by value, not identity', function () {
    expect(Money::fromCents(500)->equals(Money::fromCents(500)))->toBeTrue();
    expect(Money::fromCents(500)->equals(Money::fromCents(501)))->toBeFalse();
});

test('greaterThan and lessThan', function () {
    expect(Money::fromCents(500)->greaterThan(Money::fromCents(499)))->toBeTrue();
    expect(Money::fromCents(500)->lessThan(Money::fromCents(501)))->toBeTrue();
    expect(Money::fromCents(500)->greaterThan(Money::fromCents(500)))->toBeFalse();
});

// --- formatted ---------------------------------------------------------

test('formats as BRL with comma decimal and dot thousands', function () {
    expect(Money::fromCents(123456)->formatted())->toBe('R$ 1.234,56');
    expect(Money::fromCents(0)->formatted())->toBe('R$ 0,00');
    expect(Money::fromCents(100000000)->formatted())->toBe('R$ 1.000.000,00');
});
