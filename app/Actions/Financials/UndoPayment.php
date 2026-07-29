<?php

namespace App\Actions\Financials;

use App\Models\FinancialInstallment;

/**
 * Reverses a baixa given by mistake — the parcela goes back to aberto (or
 * atrasado, if its due date has since passed).
 */
class UndoPayment
{
    public function execute(FinancialInstallment $installment): FinancialInstallment
    {
        $installment->update([
            'paid_at' => null,
            'paid_amount_cents' => null,
            'paid_by' => null,
        ]);

        return $installment->refresh();
    }
}
