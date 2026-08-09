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
            'email' => $this->email,
            'phone' => $this->phone,
            'title' => $this->title,
            // Estado de acesso (sem acesso/pendente/ativo/desativado) e o
            // papel, quando há um usuário ligado — a tela de Equipe da
            // Fase 6 é o único consumidor destes três campos.
            'status' => $this->status()->value,
            'status_label' => $this->status()->label(),
            'role' => $this->user?->role->value,
            'role_label' => $this->user?->role->label(),
            'invited_at' => $this->user?->invited_at?->toIso8601String(),
        ];
    }
}
