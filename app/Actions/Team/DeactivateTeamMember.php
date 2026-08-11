<?php

namespace App\Actions\Team;

use App\Actions\Billing\SyncSubscriptionSeats;
use App\Models\TeamMember;
use App\Support\Team\LastAdminGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Revoga o acesso sem apagar histórico: o TeamMember continua existindo,
 * processos em que ele é responsável não mudam, auditoria de tudo que ele
 * fez permanece. Duas garantias de efeito imediato, não só "na próxima
 * requisição":
 *
 * - as sessões abertas do usuário são apagadas na hora (quem estava logado
 *   em outra aba perde a sessão já na próxima ação);
 * - EnsureUserIsActive (middleware) cobre o meio-tempo entre isto e a
 *   próxima requisição, e LoginRequest bloqueia um novo login.
 */
class DeactivateTeamMember
{
    public function __construct(private SyncSubscriptionSeats $syncSubscriptionSeats) {}

    public function execute(TeamMember $teamMember): TeamMember
    {
        $user = $teamMember->user;

        if (LastAdminGuard::wouldLeaveWorkspaceWithoutAdmin($user)) {
            throw ValidationException::withMessages([
                'user' => 'O escritório precisa de ao menos um administrador ativo.',
            ]);
        }

        $user->update(['deactivated_at' => now()]);

        DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->syncSubscriptionSeats->execute($teamMember->workspace);

        return $teamMember->refresh()->load('user');
    }
}
