<?php

namespace App\Policies;

use App\Models\User;

/**
 * Ver o próprio plano e status de cobrança é rotina — qualquer um do
 * escritório sabe se a assinatura está em dia. Assinar, trocar de plano ou
 * cancelar é decisão de quem responde pelo escritório: só admin, mesmo
 * corte de TeamMemberPolicy.
 */
class SubscriptionPolicy
{
    public function view(User $user): bool
    {
        return true;
    }

    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}
