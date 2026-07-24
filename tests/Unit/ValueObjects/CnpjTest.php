<?php

use App\Enums\PersonType;
use App\ValueObjects\Cnpj;

test('accepts a valid cnpj with or without formatting', function (string $input) {
    expect(new Cnpj($input))
        ->value()->toBe('11222333000181')
        ->formatted()->toBe('11.222.333/0001-81')
        ->type()->toBe(PersonType::Company);
})->with([
    '11.222.333/0001-81',
    '11222333000181',
]);

test('rejects a cnpj with wrong check digits', function () {
    expect(fn () => new Cnpj('11.222.333/0001-82'))
        ->toThrow(InvalidArgumentException::class);
});

test('rejects repeated digit sequences', function (string $cnpj) {
    expect(Cnpj::isValid($cnpj))->toBeFalse();
})->with([
    '00000000000000',
    '11111111111111',
]);

test('rejects documents with the wrong length', function (string $cnpj) {
    expect(Cnpj::isValid($cnpj))->toBeFalse();
})->with([
    '',
    '1122233300018',     // 13 digits
    '112223330001811',   // 15 digits
]);
