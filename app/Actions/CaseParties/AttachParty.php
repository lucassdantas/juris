<?php

namespace App\Actions\CaseParties;

use App\Models\CaseParty;
use App\Models\LegalCase;

class AttachParty
{
    /**
     * @param  array<string, mixed>  $data  already validated by StoreCasePartyRequest
     */
    public function execute(LegalCase $legalCase, array $data): CaseParty
    {
        return $legalCase->parties()->create($data);
    }
}
