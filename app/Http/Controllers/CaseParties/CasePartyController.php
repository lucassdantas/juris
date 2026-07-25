<?php

namespace App\Http\Controllers\CaseParties;

use App\Actions\CaseParties\AttachParty;
use App\Actions\CaseParties\DetachParty;
use App\Http\Controllers\Controller;
use App\Http\Requests\CaseParties\StoreCasePartyRequest;
use App\Models\CaseParty;
use App\Models\LegalCase;
use Illuminate\Http\RedirectResponse;

class CasePartyController extends Controller
{
    public function store(StoreCasePartyRequest $request, LegalCase $legal_case, AttachParty $action): RedirectResponse
    {
        $action->execute($legal_case, $request->validated());

        return back()->with('success', 'Parte vinculada ao processo.');
    }

    public function destroy(LegalCase $legal_case, CaseParty $caseParty, DetachParty $action): RedirectResponse
    {
        $this->authorize('update', $legal_case);
        abort_unless($caseParty->legal_case_id === $legal_case->id, 404);

        $action->execute($caseParty);

        return back()->with('success', 'Parte removida do processo.');
    }
}
