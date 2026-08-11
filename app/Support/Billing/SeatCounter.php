<?php

namespace App\Support\Billing;

use App\Models\TeamMember;
use App\Models\Workspace;

/**
 * Quantos assentos pagos o workspace está usando agora: um TeamMember conta
 * como assento a partir do momento em que ganha um `user_id` (convite
 * enviado, ainda pendente, já conta — é o próprio login que custa, não o
 * aceite), e deixa de contar assim que é desativado.
 *
 * Mesma consulta com escopo explícito de workspace_id que LastAdminGuard usa
 * em User — TeamMember tem BelongsToWorkspace, mas o global scope depende de
 * haver um usuário autenticado no request, o que não é garantido em job/
 * comando/webhook.
 */
class SeatCounter
{
    public static function occupiedSeats(Workspace $workspace): int
    {
        return TeamMember::withoutGlobalScope('workspace')
            ->where('workspace_id', $workspace->id)
            ->whereNotNull('user_id')
            ->whereHas('user', fn ($query) => $query->whereNull('deactivated_at'))
            ->count();
    }
}
