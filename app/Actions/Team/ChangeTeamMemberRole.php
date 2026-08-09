<?php

namespace App\Actions\Team;

use App\Enums\UserRole;
use App\Models\TeamMember;
use App\Support\Team\LastAdminGuard;
use Illuminate\Validation\ValidationException;

/**
 * Troca o papel de um usuário com assento a qualquer momento. Nunca deixa o
 * escritório sem nenhum admin ativo — decisão de produto confirmada para a
 * Fase 6, mesmo raciocínio de nunca deixar um processo sem responsável.
 */
class ChangeTeamMemberRole
{
    public function execute(TeamMember $teamMember, UserRole $role): TeamMember
    {
        $user = $teamMember->user;

        if ($role !== UserRole::Admin && LastAdminGuard::wouldLeaveWorkspaceWithoutAdmin($user)) {
            throw ValidationException::withMessages([
                'role' => 'O escritório precisa de ao menos um administrador ativo.',
            ]);
        }

        $user->update(['role' => $role]);

        return $teamMember->refresh()->load('user');
    }
}
