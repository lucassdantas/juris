<?php

namespace App\Actions\LegalCases;

use App\Enums\CaseStatus;
use App\Models\LegalCase;

/**
 * Archiving is a soft delete: legal data is never destroyed, since an
 * archived case may still be referenced by financial or document history.
 */
class ArchiveLegalCase
{
    public function execute(LegalCase $legalCase): void
    {
        $legalCase->update(['status' => CaseStatus::Archived]);
        $legalCase->delete();
    }
}
