<?php

namespace App\Actions\Financials;

use App\Models\FinancialEntry;
use App\Models\User;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Creates the entry together with every installment, in one transaction — an
 * entry with no installments would be money with no date to be tracked
 * against, invisible to the dashboard and the atraso count.
 *
 * The total is split via Money::allocate (largest-remainder method), so the
 * installments always sum to the total exactly, to the centavo — never
 * computed as total/N and left to round wherever floating point lands.
 */
class CreateFinancialEntry
{
    /**
     * @param  array<string, mixed>  $data  already validated
     */
    public function execute(array $data, User $actor): FinancialEntry
    {
        return DB::transaction(function () use ($data, $actor) {
            $entry = FinancialEntry::query()->create([
                'legal_case_id' => $data['legal_case_id'] ?? null,
                'person_id' => $data['person_id'] ?? null,
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'total_cents' => $data['total_cents'],
                'created_by' => $actor->id,
            ]);

            $installments = Money::fromCents((int) $data['total_cents'])->allocate((int) $data['installments_count']);
            $firstDueDate = CarbonImmutable::parse($data['first_due_date']);

            foreach ($installments as $index => $amount) {
                // workspace_id is intentionally absent from FinancialInstallment's
                // $fillable (same as every other tenant-scoped model) — the
                // BelongsToWorkspace trait fills it from the authenticated user.
                // Passing it explicitly here would throw, since Eloquent is
                // configured to reject silently-discarded mass-assigned
                // attributes (AppServiceProvider::boot()).
                $entry->installments()->create([
                    'number' => $index + 1,
                    'due_date' => $firstDueDate->addMonthsNoOverflow($index)->toDateString(),
                    'amount_cents' => $amount->cents(),
                ]);
            }

            return $entry->load('installments');
        });
    }
}
