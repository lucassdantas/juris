<?php

namespace App\Actions\LegalCases;

use App\Models\LegalCase;

class UpdateLegalCase
{
    /**
     * @param  array<string, mixed>  $data  already validated by UpdateLegalCaseRequest
     */
    public function execute(LegalCase $legalCase, array $data): LegalCase
    {
        $legalCase->update($data);

        return $legalCase->refresh();
    }
}
