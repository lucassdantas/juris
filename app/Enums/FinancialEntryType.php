<?php

namespace App\Enums;

/**
 * What a financial entry represents. `direction()` is derived here instead of
 * living as its own column — one less value to keep in sync, and a type can
 * never be created pointing the wrong way.
 */
enum FinancialEntryType: string
{
    case ContractualFee = 'contractual_fee';
    case ContingencyFee = 'contingency_fee';
    case MonthlyFee = 'monthly_fee';
    case CourtCost = 'court_cost';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::ContractualFee => 'Honorário contratual',
            self::ContingencyFee => 'Honorário de êxito',
            self::MonthlyFee => 'Honorário mensal',
            self::CourtCost => 'Custas',
            self::Expense => 'Despesa',
        };
    }

    /**
     * Every type is money owed TO the office (honorários, custas repassadas ao
     * cliente) except Expense, which is money the office itself spends.
     */
    public function direction(): FinancialDirection
    {
        return match ($this) {
            self::Expense => FinancialDirection::Expense,
            default => FinancialDirection::Income,
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type) => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
