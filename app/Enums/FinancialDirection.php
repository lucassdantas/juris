<?php

namespace App\Enums;

/**
 * Whether a financial entry adds to or subtracts from the office's cash —
 * derived from FinancialEntryType, never stored on its own column (one less
 * place for the two to drift apart).
 */
enum FinancialDirection: string
{
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Entrada',
            self::Expense => 'Saída',
        };
    }
}
