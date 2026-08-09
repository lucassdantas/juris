<?php

namespace App\Actions\Team;

use App\Models\TeamMember;

/**
 * Edita os dados de cadastro (nome, OAB, telefone, cargo, e-mail). Não mexe
 * em acesso — isso é InviteTeamMember/DeactivateTeamMember/ChangeTeamMemberRole.
 */
class UpdateTeamMemberDetails
{
    /**
     * @param  array<string, mixed>  $data  already validated
     */
    public function execute(TeamMember $teamMember, array $data): TeamMember
    {
        $teamMember->update([
            'name' => $data['name'],
            'oab_number' => $data['oab_number'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'title' => $data['title'] ?? null,
        ]);

        return $teamMember->refresh();
    }
}
