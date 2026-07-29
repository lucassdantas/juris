<?php

namespace App\Actions\Financials;

use App\Models\FinancialEntry;

/**
 * Soft deletes the entry and every one of its installments together. Leaving
 * the parcelas behind would keep them "aberto" or "atrasado" in the
 * dashboard and the atraso count for money that no longer means anything.
 */
class DeleteFinancialEntry
{
    public function execute(FinancialEntry $entry): void
    {
        $entry->installments()->get()->each->delete();
        $entry->delete();
    }
}
