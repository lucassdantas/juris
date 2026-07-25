<?php

namespace App\Http\Controllers\CaseMovements;

use App\Actions\CaseMovements\AddMovement;
use App\Actions\CaseMovements\DeleteMovement;
use App\Http\Controllers\Controller;
use App\Http\Requests\CaseMovements\StoreCaseMovementRequest;
use App\Models\CaseMovement;
use App\Models\LegalCase;
use Illuminate\Http\RedirectResponse;

class CaseMovementController extends Controller
{
    public function store(StoreCaseMovementRequest $request, LegalCase $legal_case, AddMovement $action): RedirectResponse
    {
        $action->execute($legal_case, $request->validated(), $request->user());

        return back()->with('success', 'Andamento registrado.');
    }

    public function destroy(LegalCase $legal_case, CaseMovement $caseMovement, DeleteMovement $action): RedirectResponse
    {
        $this->authorize('update', $legal_case);
        abort_unless($caseMovement->legal_case_id === $legal_case->id, 404);

        $action->execute($caseMovement);

        return back()->with('success', 'Andamento removido.');
    }
}
