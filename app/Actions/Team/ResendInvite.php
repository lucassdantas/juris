<?php

namespace App\Actions\Team;

use App\Models\TeamMember;
use Illuminate\Support\Facades\Password;

/**
 * Dispara o link de novo para quem ainda não aceitou. Nenhum throttle
 * próprio: Password::sendResetLink já tem o do broker do Laravel (60s entre
 * envios para o mesmo e-mail).
 */
class ResendInvite
{
    public function execute(TeamMember $teamMember): void
    {
        Password::sendResetLink(['email' => $teamMember->user->email]);
    }
}
