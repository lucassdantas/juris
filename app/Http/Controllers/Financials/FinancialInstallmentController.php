<?php

namespace App\Http\Controllers\Financials;

use App\Actions\Financials\RegisterPayment;
use App\Actions\Financials\UndoPayment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Financials\RegisterPaymentRequest;
use App\Models\FinancialInstallment;
use Illuminate\Http\RedirectResponse;

/**
 * A parcela has no Policy of its own — authorization goes through its
 * parent FinancialEntry, same reasoning as case parties/movements going
 * through the LegalCasePolicy.
 */
class FinancialInstallmentController extends Controller
{
    public function registerPayment(RegisterPaymentRequest $request, FinancialInstallment $financial_installment, RegisterPayment $action): RedirectResponse
    {
        $action->execute($financial_installment, $request->validated(), $request->user());

        return back()->with('success', 'Baixa registrada.');
    }

    public function undoPayment(FinancialInstallment $financial_installment, UndoPayment $action): RedirectResponse
    {
        $this->authorize('registerPayment', $financial_installment->entry);

        $action->execute($financial_installment);

        return back()->with('success', 'Baixa desfeita.');
    }
}
