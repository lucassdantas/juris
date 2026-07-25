<?php

namespace App\Http\Resources;

use App\Models\LegalCase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Light-weight shape for the case list (tela 1b). `next_deadline` is the case's
 * most urgent pending deadline (fatal deadline or hearing), fed by the
 * `nextDeadline` relation — eager-load it with `with('nextDeadline')` to avoid
 * N+1. Null when the case has no pending deadline.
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
            'next_deadline' => CalendarEventResource::badge($this->nextDeadline),
        ];
    }
}
