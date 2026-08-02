<?php

namespace App\Queries;

use App\Support\Deadlines\LegalTime;
use Illuminate\Database\Eloquent\Builder;

/**
 * The filter set shared by the financeiro listing and its CSV export — kept
 * in one place so the two can never quietly drift apart (a filter that
 * narrows the screen but not the export would be a confusing surprise).
 */
class FinancialEntryFilter
{
    /**
     * @param  array{type: string, situation: string, case_uuid: string, person_uuid: string, year: int, month: int}  $filters
     */
    public static function apply(Builder $query, array $filters): Builder
    {
        return $query
            ->whereHas('installments', fn (Builder $q) => $q
                ->whereYear('due_date', $filters['year'])
                ->whereMonth('due_date', $filters['month']))
            ->when($filters['type'] !== '', fn (Builder $q) => $q->where('type', $filters['type']))
            ->when(
                $filters['case_uuid'] !== '',
                fn (Builder $q) => $q->whereHas('legalCase', fn (Builder $q2) => $q2->where('uuid', $filters['case_uuid'])),
            )
            ->when(
                $filters['person_uuid'] !== '',
                fn (Builder $q) => $q->whereHas('person', fn (Builder $q2) => $q2->where('uuid', $filters['person_uuid'])),
            )
            ->when($filters['situation'] !== '', fn (Builder $q) => match ($filters['situation']) {
                'paid' => $q->whereHas('installments', fn (Builder $q2) => $q2->whereNotNull('paid_at')),
                'open' => $q->whereHas('installments', fn (Builder $q2) => $q2
                    ->whereNull('paid_at')
                    ->where('due_date', '>=', now(LegalTime::TIMEZONE)->toDateString())),
                'overdue' => $q->whereHas('installments', fn (Builder $q2) => $q2
                    ->whereNull('paid_at')
                    ->where('due_date', '<', now(LegalTime::TIMEZONE)->toDateString())),
                default => $q,
            });
    }
}
