<?php

namespace App\Actions\Financials;

use App\Models\FinancialInstallment;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Marks a parcela as paid. `paid_amount_cents` is kept separate from
 * `amount_cents` on purpose — a discount or a juros de mora shows up here
 * without ever rewriting what was actually contracted.
 */
class RegisterPayment
{
    /**
     * @param  array<string, mixed>  $data  already validated: paid_at?, paid_amount_cents?
     */
    public function execute(FinancialInstallment $installment, array $data, User $actor): FinancialInstallment
    {
        $installment->update([
            'paid_at' => isset($data['paid_at']) ? CarbonImmutable::parse($data['paid_at']) : CarbonImmutable::now(),
            'paid_amount_cents' => $data['paid_amount_cents'] ?? $installment->amount_cents,
            'paid_by' => $actor->id,
        ]);

        return $installment->refresh();
    }
}
