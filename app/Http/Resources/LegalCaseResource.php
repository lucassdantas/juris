<?php

namespace App\Http\Resources;

use App\Models\LegalCase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full shape sent to the Hub do Processo (tela 1c).
 *
 * @mixin LegalCase
 */
class LegalCaseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'title' => $this->title,
            // The UI shows the formatted string; raw digits stay for editing.
            'cnj_number' => $this->cnj_number,
            'cnj_formatted' => $this->cnjFormatted(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'phase' => $this->phase->value,
            'phase_label' => $this->phase->label(),
            'area' => $this->area->value,
            'area_label' => $this->area->label(),
            'area_detail' => $this->area_detail,
            'court' => $this->court,
            'claim_amount_cents' => $this->claim_amount_cents,
            'description' => $this->description,
            'monitoring_enabled' => $this->monitoring_enabled,
            'client' => new PersonResource($this->whenLoaded('client')),
            'responsible' => new TeamMemberResource($this->whenLoaded('responsible')),
            'parties' => CasePartyResource::collection($this->whenLoaded('parties')),
            'movements' => CaseMovementResource::collection($this->whenLoaded('movements')),
            'events' => CalendarEventResource::collection($this->whenLoaded('events')),
            'next_deadline' => CalendarEventResource::badge($this->nextDeadline),
        ];
    }
}
