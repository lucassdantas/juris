<?php

namespace App\Http\Resources;

use App\Models\FinancialInstallment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FinancialInstallment
 */
class FinancialInstallmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'number' => $this->number,
            'due_date' => $this->due_date->toDateString(),
            'amount_cents' => $this->amount_cents,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'paid_amount_cents' => $this->paid_amount_cents,
            'status' => $this->status()->value,
            'status_label' => $this->status()->label(),
            'paid_by' => $this->whenLoaded('paidBy', fn () => $this->paidBy?->name),
        ];
    }
}
