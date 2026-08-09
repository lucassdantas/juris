<?php

namespace App\Actions\Team;

use App\Models\TeamMember;

/**
 * Cadastra um "responsável sem acesso" — correspondente grátis e ilimitado,
 * sem login. Dar acesso a ele depois é InviteTeamMember, não esta Action.
 */
class CreateTeamMember
{
    /**
     * @param  array<string, mixed>  $data  already validated
     */
    public function execute(array $data): TeamMember
    {
        // workspace_id fica de fora de propósito: BelongsToWorkspace o
        // preenche a partir do usuário autenticado (passá-lo explicitamente
        // dispararia MassAssignmentException, já visto nesta base).
        return TeamMember::query()->create([
            'name' => $data['name'],
            'oab_number' => $data['oab_number'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'title' => $data['title'] ?? null,
        ]);
    }
}
