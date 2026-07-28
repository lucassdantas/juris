<?php

use App\Enums\FinancialDirection;
use App\Enums\FinancialEntryType;

test('every fee and cost type is income; only expense is an outflow', function () {
    expect(FinancialEntryType::ContractualFee->direction())->toBe(FinancialDirection::Income)
        ->and(FinancialEntryType::ContingencyFee->direction())->toBe(FinancialDirection::Income)
        ->and(FinancialEntryType::MonthlyFee->direction())->toBe(FinancialDirection::Income)
        ->and(FinancialEntryType::CourtCost->direction())->toBe(FinancialDirection::Income)
        ->and(FinancialEntryType::Expense->direction())->toBe(FinancialDirection::Expense);
});

test('every type has a pt-BR label', function () {
    foreach (FinancialEntryType::cases() as $type) {
        expect($type->label())->toBeString()->not->toBeEmpty();
    }
});

test('options() lists every case as a value/label pair', function () {
    $options = FinancialEntryType::options();

    expect($options)->toHaveCount(count(FinancialEntryType::cases()));

    foreach ($options as $option) {
        expect($option)->toHaveKeys(['value', 'label']);
    }
});
