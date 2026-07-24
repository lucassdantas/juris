<?php

use App\ValueObjects\Cnpj;
use App\ValueObjects\Cpf;
use App\ValueObjects\DocumentFactory;

test('builds a cpf from an eleven digit document', function () {
    expect(DocumentFactory::fromString('529.982.247-25'))->toBeInstanceOf(Cpf::class);
});

test('builds a cnpj from a fourteen digit document', function () {
    expect(DocumentFactory::fromString('11.222.333/0001-81'))->toBeInstanceOf(Cnpj::class);
});

test('rejects a document that is neither cpf nor cnpj', function () {
    expect(fn () => DocumentFactory::fromString('12345'))
        ->toThrow(InvalidArgumentException::class);
});

test('tryFromString returns null instead of throwing', function (?string $input) {
    expect(DocumentFactory::tryFromString($input))->toBeNull();
})->with([
    null,
    '',
    '   ',
    '12345',
    '529.982.247-26',   // valid length, invalid check digit
]);

test('tryFromString still builds valid documents', function () {
    expect(DocumentFactory::tryFromString('52998224725'))->toBeInstanceOf(Cpf::class);
});
