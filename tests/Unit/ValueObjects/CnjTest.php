<?php

use App\ValueObjects\Cnj;

test('accepts a valid cnj number with or without formatting', function (string $input) {
    expect(new Cnj($input))
        ->value()->toBe('00013271020198260100')
        ->formatted()->toBe('0001327-10.2019.8.26.0100')
        ->sequential()->toBe('0001327')
        ->year()->toBe('2019')
        ->segment()->toBe('8')
        ->court()->toBe('26')
        ->unit()->toBe('0100');
})->with([
    '0001327-10.2019.8.26.0100',
    '00013271020198260100',
]);

test('rejects a cnj number with wrong check digits', function () {
    expect(fn () => new Cnj('0001327-11.2019.8.26.0100'))
        ->toThrow(InvalidArgumentException::class);
});

test('rejects a cnj number with the wrong length', function (string $cnj) {
    expect(Cnj::isValid($cnj))->toBeFalse();
})->with([
    '',
    '0001327102019826010',    // 19 digits
    '000132710201982601000',  // 21 digits
]);

test('rejects text with no digits at all', function () {
    expect(Cnj::isValid('nao-e-um-cnj'))->toBeFalse();
});

test('tryFrom returns null instead of throwing for invalid input', function () {
    expect(Cnj::tryFrom('0001327-11.2019.8.26.0100'))->toBeNull()
        ->and(Cnj::tryFrom(null))->toBeNull()
        ->and(Cnj::tryFrom(''))->toBeNull()
        ->and(Cnj::tryFrom('0001327-10.2019.8.26.0100'))->toBeInstanceOf(Cnj::class);
});
