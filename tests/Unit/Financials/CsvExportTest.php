<?php

use App\Support\Financials\CsvExport;

test('leaves an ordinary cell untouched', function () {
    expect(CsvExport::safeCell('Construtora Delta'))->toBe('Construtora Delta')
        ->and(CsvExport::safeCell('3000,00'))->toBe('3000,00')
        ->and(CsvExport::safeCell(''))->toBe('');
});

test('neutralizes a cell that would be read as a formula by Excel', function (string $malicious) {
    $safe = CsvExport::safeCell($malicious);

    expect($safe)->toStartWith("'")
        ->and($safe)->toBe("'{$malicious}");
})->with([
    '=cmd|\'/c calc\'!A1',
    '+1+1',
    '-1+1',
    '@SUM(1+1)',
    "\tinjected",
]);

test('a legitimate description that merely mentions a negative value is not mistaken for a formula', function () {
    // Only a LEADING '-' is dangerous; one appearing mid-string is plain text.
    expect(CsvExport::safeCell('Desconto de 10% - acordo amigável'))->toBe('Desconto de 10% - acordo amigável');
});

test('bom is the UTF-8 byte order mark', function () {
    expect(CsvExport::bom())->toBe("\u{FEFF}");
});

test('line joins fields with the semicolon separator and neutralizes each cell', function () {
    $line = CsvExport::line(['Delta', '=malicious', '3000,00']);

    expect($line)->toBe("Delta;'=malicious;3000,00\r\n");
});
