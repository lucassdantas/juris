<?php

namespace App\Http\Resources;

use App\Models\TeamMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TeamMember
 */
class TeamMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Exposed for use in same-workspace pickers (choosing the
            // responsible for a case) — never in URLs, which use uuid instead.
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'oab_number' => $this->oab_number,
            'title' => $this->title,
        ];
    }
}
