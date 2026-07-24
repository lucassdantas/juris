<?php

use App\Enums\PersonType;
use App\ValueObjects\Cpf;

test('accepts a valid cpf with or without formatting', function (string $input) {
    expect(new Cpf($input))
        ->value()->toBe('52998224725')
        ->formatted()->toBe('529.982.247-25')
        ->type()->toBe(PersonType::Individual);
})->with([
    '529.982.247-25',
    '52998224725',
    ' 529 982 247 25 ',
]);

test('rejects a cpf with wrong check digits', function () {
    expect(fn () => new Cpf('529.982.247-26'))
        ->toThrow(InvalidArgumentException::class);
});

test('rejects repeated digit sequences that pass the check digit maths', function (string $cpf) {
    expect(Cpf::isValid($cpf))->toBeFalse();
})->with([
    '00000000000',
    '11111111111',
    '99999999999',
]);

test('rejects documents with the wrong length', function (string $cpf) {
    expect(Cpf::isValid($cpf))->toBeFalse();
})->with([
    '',
    '5299822472',      // 10 digits
    '529982247251',    // 12 digits
]);

test('rejects non numeric input', function () {
    expect(fn () => new Cpf('não é um cpf'))
        ->toThrow(InvalidArgumentException::class);
});
