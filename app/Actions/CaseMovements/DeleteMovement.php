<?php

namespace App\Actions\CaseMovements;

use App\Models\CaseMovement;

class DeleteMovement
{
    public function execute(CaseMovement $caseMovement): void
    {
        $caseMovement->delete();
    }
}
