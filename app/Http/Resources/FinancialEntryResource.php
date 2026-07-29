<?php

namespace App\Http\Resources;

use App\Models\FinancialEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FinancialEntry
 */
class FinancialEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'direction' => $this->type->direction()->value,
            'description' => $this->description,
            'total_cents' => $this->total_cents,
            'created_at' => $this->created_at?->toIso8601String(),
            'legal_case' => $this->whenLoaded('legalCase', fn () => $this->legalCase ? [
                'uuid' => $this->legalCase->uuid,
                'title' => $this->legalCase->title,
            ] : null),
            'person' => $this->whenLoaded('person', fn () => $this->person ? [
                'uuid' => $this->person->uuid,
                'name' => $this->person->shortName(),
            ] : null),
            'installments' => $this->whenLoaded(
                'installments',
                fn () => FinancialInstallmentResource::collection($this->installments)->resolve(),
            ),
            'created_by' => $this->whenLoaded('createdBy', fn () => $this->createdBy?->name),
        ];
    }
}
