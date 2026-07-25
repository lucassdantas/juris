<?php

namespace App\Http\Resources;

use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Response shape sent to the frontend. Mirrored by the TypeScript type in
 * resources/js/types/person.ts — never send a raw model to Inertia.
 *
 * @mixin Person
 */
class PersonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Exposed for use in same-workspace pickers (e.g. choosing the
            // client of a case) — never in URLs, which use uuid instead.
            'id' => $this->id,
            'uuid' => $this->uuid,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'name' => $this->name,
            'display_name' => $this->display_name,
            'short_name' => $this->shortName(),
            // The UI shows the formatted string; raw digits stay for editing.
            'document' => $this->document,
            'document_formatted' => $this->documentFormatted(),
            'document_label' => $this->type->documentLabel(),
            'email' => $this->email,
            'phone' => $this->phone,
            'main_contact' => $this->main_contact,
            'notes' => $this->notes,
            'address' => [
                'zip' => $this->address_zip,
                'street' => $this->address_street,
                'number' => $this->address_number,
                'complement' => $this->address_complement,
                'district' => $this->address_district,
                'city' => $this->address_city,
                'state' => $this->address_state,
            ],
        ];
    }
}
