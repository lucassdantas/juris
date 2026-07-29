<?php

namespace App\Actions\Financials;

use App\Models\FinancialEntry;

/**
 * Metadata only — type, description, and which case/client it's tied to.
 * The total and the parcelamento are not editable here: changing them after
 * installments may already be partly paid would mean re-splitting money that
 * has already moved. Wrong lançamento → delete and recreate.
 */
class UpdateFinancialEntry
{
    /**
     * @param  array<string, mixed>  $data  already validated
     */
    public function execute(FinancialEntry $entry, array $data): FinancialEntry
    {
        $entry->update([
            'legal_case_id' => $data['legal_case_id'] ?? null,
            'person_id' => $data['person_id'] ?? null,
            'type' => $data['type'],
            'description' => $data['description'] ?? null,
        ]);

        return $entry->refresh();
    }
}
