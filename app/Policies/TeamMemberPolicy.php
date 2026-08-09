<?php

namespace App\Policies;

use App\Models\TeamMember;
use App\Models\User;

/**
 * Ver o time é rotina — qualquer um do escritório escolhe um responsável ao
 * criar um processo. Mexer em quem tem acesso e com qual papel é decisão de
 * quem responde pelo escritório: só admin.
 */
class TeamMemberPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, TeamMember $teamMember): bool
    {
        return $this->sameWorkspace($user, $teamMember);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, TeamMember $teamMember): bool
    {
        return $this->isAdmin($user) && $this->sameWorkspace($user, $teamMember);
    }

    /**
     * Só quem nunca teve login pode ser removido daqui — tirar o acesso de
     * quem já é um usuário é DeactivateTeamMember, não apagar a linha.
     */
    public function delete(User $user, TeamMember $teamMember): bool
    {
        return $this->isAdmin($user) && $this->sameWorkspace($user, $teamMember) && $teamMember->user_id === null;
    }

    public function invite(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function resendInvite(User $user, TeamMember $teamMember): bool
    {
        return $this->isAdmin($user) && $this->sameWorkspace($user, $teamMember);
    }

    public function changeRole(User $user, TeamMember $teamMember): bool
    {
        return $this->isAdmin($user) && $this->sameWorkspace($user, $teamMember);
    }

    public function deactivate(User $user, TeamMember $teamMember): bool
    {
        return $this->isAdmin($user) && $this->sameWorkspace($user, $teamMember);
    }

    public function reactivate(User $user, TeamMember $teamMember): bool
    {
        return $this->isAdmin($user) && $this->sameWorkspace($user, $teamMember);
    }

    private function isAdmin(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Defence in depth: o global scope já deveria ter tornado isto
     * impossível, então uma diferença aqui aponta pra algo errado a montante.
     */
    private function sameWorkspace(User $user, TeamMember $teamMember): bool
    {
        return $user->workspace_id === $teamMember->workspace_id;
    }
}
