<?php

namespace App\Actions\CaseParties;

use App\Models\CaseParty;

class DetachParty
{
    public function execute(CaseParty $caseParty): void
    {
        $caseParty->delete();
    }
}
