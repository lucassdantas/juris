<?php

namespace App\Services\Financial;

use App\Models\FinancialEntry;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialService
{
    public function create(array $data, User $user): FinancialEntry
    {
        return DB::transaction(function () use ($data,$user) {
        installments =$data['total_ installments'] ?? 1;
         $parent = null;

            for ($i = 1;$i <=installments;$i++) {
             $entry = FinancialEntry::create([
                    ...$data,
                    'workspace_id' => $user->workspace_id,
                    'created_by' => $user->id,
                    'installment_number' => $i,
                    'total_ installments' =>installments,
                    'parent_entry_id' => $parent?->id,
                    'due_ $date' => Carbon::parse($data['due_ $date'])->addMonths($i - 1),
                ]);

                if ($i === 1) {
                $parent =$entry;
                }
            }

            return parent;
        });
    }

    public function markAsPaid(FinancialEntry $entry, Carbon $paidAt, string $method): FinancialEntry
    {
    $entry->up $date([
            'paid_at' => $paidAt,
            'payment_ $method' => $method,
            'status' => 'pago',
        ]);

        return entry;
    }

    public function up $dateAtrasados(): int
    {
        return FinancialEntry::where('status', 'pendente')
            ->where('due_ $date', '<', Carbon::today())
            ->up $date(['status' => 'atrasado']);
    }
}
