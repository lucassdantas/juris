<?php

namespace App\Support\Team;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Um escritório sem nenhum admin ativo trava a si mesmo — ninguém sobra para
 * convidar, trocar papel ou reativar alguém. Toda ação que possa tirar o
 * último admin (rebaixar ou desativar) passa por aqui antes de gravar.
 *
 * User não usa BelongsToWorkspace (não tem o global scope de tenant), então
 * a consulta escopa workspace_id explicitamente — mesmo cuidado que o
 * comentário da classe User já pede para qualquer listagem de usuários.
 */
class LastAdminGuard
{
    public static function wouldLeaveWorkspaceWithoutAdmin(User $user): bool
    {
        if ($user->role !== UserRole::Admin || $user->isDeactivated()) {
            // Não é admin ativo hoje — tirá-lo não muda a contagem de admins.
            return false;
        }

        return User::query()
            ->where('workspace_id', $user->workspace_id)
            ->where('role', UserRole::Admin)
            ->whereNull('deactivated_at')
            ->where('id', '!=', $user->id)
            ->doesntExist();
    }
}
