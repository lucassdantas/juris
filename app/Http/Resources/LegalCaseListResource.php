<?php

namespace App\Http\Resources;

use App\Models\LegalCase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Light-weight shape for the case list (tela 1b). `next_deadline` is always
 * null until Fase 3 wires calendar_events — the list shows a neutral
 * semáforo rather than a state we can't yet back with real data.
 *
 * @mixin LegalCase
 */
class LegalCaseListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'title' => $this->title,
            'cnj_formatted' => $this->cnjFormatted(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'phase' => $this->phase->value,
            'phase_label' => $this->phase->label(),
            'area' => $this->area->value,
            'area_label' => $this->area->label(),
            'client' => [
                'uuid' => $this->client->uuid,
                'short_name' => $this->client->shortName(),
            ],
            'responsible' => $this->when($this->responsible, fn () => [
                'uuid' => $this->responsible->uuid,
                'name' => $this->responsible->name,
            ]),
            'next_deadline' => null,
        ];
    }
}
