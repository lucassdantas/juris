<?php

namespace App\Http\Controllers\Financials;

use App\Actions\Financials\CreateFinancialEntry;
use App\Actions\Financials\DeleteFinancialEntry;
use App\Actions\Financials\UpdateFinancialEntry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Financials\StoreFinancialEntryRequest;
use App\Http\Requests\Financials\UpdateFinancialEntryRequest;
use App\Models\FinancialEntry;
use Illuminate\Http\RedirectResponse;

class FinancialEntryController extends Controller
{
    public function store(StoreFinancialEntryRequest $request, CreateFinancialEntry $action): RedirectResponse
    {
        $action->execute($request->validated(), $request->user());

        return back()->with('success', 'Lançamento registrado.');
    }

    public function update(UpdateFinancialEntryRequest $request, FinancialEntry $financial_entry, UpdateFinancialEntry $action): RedirectResponse
    {
        $action->execute($financial_entry, $request->validated());

        return back()->with('success', 'Lançamento atualizado.');
    }

    public function destroy(FinancialEntry $financial_entry, DeleteFinancialEntry $action): RedirectResponse
    {
        $this->authorize('delete', $financial_entry);

        $action->execute($financial_entry);

        return back()->with('success', 'Lançamento removido.');
    }
}
