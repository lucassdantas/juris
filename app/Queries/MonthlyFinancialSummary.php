<?php

namespace App\Queries;

use App\Enums\FinancialEntryType;
use App\Models\FinancialInstallment;
use App\Support\Deadlines\LegalTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The financeiro dashboard's four numbers, each a single aggregate query —
 * never summed row by row in PHP. Relies on the BelongsToWorkspace global
 * scope, same as AgendaQuery.
 *
 * "Em atraso" ignores the navigated month on purpose: a parcela overdue
 * since March is still a problem in July and must never disappear from the
 * dashboard just because the lawyer changed the month being viewed.
 */
class MonthlyFinancialSummary
{
    private string $tz = LegalTime::TIMEZONE;

    /**
     * @return array{received_cents: int, receivable_cents: int, overdue_cents: int, expenses_cents: int}
     */
    public function forMonth(int $year, int $month): array
    {
        return [
            'received_cents' => (int) $this->income()
                ->whereNotNull('paid_at')
                ->whereYear('paid_at', $year)
                ->whereMonth('paid_at', $month)
                ->sum('paid_amount_cents'),

            'receivable_cents' => (int) $this->income()
                ->whereNull('paid_at')
                ->whereYear('due_date', $year)
                ->whereMonth('due_date', $month)
                ->sum('amount_cents'),

            'overdue_cents' => (int) $this->income()
                ->whereNull('paid_at')
                ->where('due_date', '<', $this->today())
                ->sum('amount_cents'),

            'expenses_cents' => (int) $this->expense()
                ->whereYear('due_date', $year)
                ->whereMonth('due_date', $month)
                ->sum('amount_cents'),
        ];
    }

    /** Every type except Expense is money owed TO the office. */
    private function income(): Builder
    {
        return FinancialInstallment::query()
            ->whereHas('entry', fn (Builder $q) => $q->where('type', '!=', FinancialEntryType::Expense->value));
    }

    private function expense(): Builder
    {
        return FinancialInstallment::query()
            ->whereHas('entry', fn (Builder $q) => $q->where('type', FinancialEntryType::Expense->value));
    }

    private function today(): string
    {
        return CarbonImmutable::now($this->tz)->toDateString();
    }
}
