<?php

namespace App\Actions\Team;

use App\Models\TeamMember;

/**
 * Soft delete — some processo pode continuar apontando para este
 * responsável (legal_cases.responsible_id), mesmo raciocínio de apagar uma
 * Person. Só chega aqui quem nunca teve acesso: tirar o acesso de quem já
 * tem login é DeactivateTeamMember, não isto.
 */
class RemoveTeamMember
{
    public function execute(TeamMember $teamMember): void
    {
        $teamMember->delete();
    }
}
