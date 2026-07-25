<?php

namespace App\Http\Resources;

use App\Models\CaseParty;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CaseParty
 */
class CasePartyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'is_client' => $this->is_client,
            'note' => $this->note,
            'person' => [
                'uuid' => $this->person->uuid,
                'short_name' => $this->person->shortName(),
                'document_formatted' => $this->person->documentFormatted(),
            ],
        ];
    }
}
