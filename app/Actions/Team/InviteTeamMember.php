<?php

namespace App\Actions\Team;

use App\Actions\Billing\SyncSubscriptionSeats;
use App\Enums\UserRole;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Team\SeatLimitGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Convida alguém para o escritório: cria o User na hora (senha aleatória
 * inutilizável) e dispara o mesmo broker de "esqueci minha senha" do Laravel
 * para que a pessoa defina a própria senha. Ver
 * docs/decisoes/009-convite-reaproveita-redefinicao-de-senha.md.
 *
 * Cobre os dois casos do plano da Fase 6 com o mesmo código: convidar
 * alguém novo ($teamMember null, cria-se um TeamMember junto) e promover um
 * "responsável sem acesso" existente ($teamMember já cadastrado, ganha
 * user_id sem duplicar a linha).
 */
class InviteTeamMember
{
    public function __construct(private SyncSubscriptionSeats $syncSubscriptionSeats) {}

    /**
     * @param  array<string, mixed>  $data  already validated — 'email', 'role',
     *                                      e quando não há $teamMember: 'name', 'oab_number'?, 'phone'?, 'title'?
     */
    public function execute(?TeamMember $teamMember, array $data, User $inviter): TeamMember
    {
        if (SeatLimitGuard::wouldExceedPlanLimit($inviter->workspace, $inviter->workspace->plan)) {
            throw ValidationException::withMessages([
                'email' => 'O plano Individual permite só 1 assento. Para convidar mais gente, mude para o plano Escritório em Plano e cobrança.',
            ]);
        }

        return DB::transaction(function () use ($teamMember, $data, $inviter) {
            $user = User::query()->create([
                'workspace_id' => $inviter->workspace_id,
                'name' => $teamMember->name ?? $data['name'],
                'email' => $data['email'],
                'password' => Hash::make(Str::random(40)),
                'role' => UserRole::from($data['role']),
                'invited_at' => now(),
                'invited_by' => $inviter->id,
            ]);

            if ($teamMember === null) {
                // workspace_id fica de fora — BelongsToWorkspace o preenche
                // a partir de $inviter, o usuário autenticado da requisição.
                $teamMember = TeamMember::query()->create([
                    'user_id' => $user->id,
                    'name' => $data['name'],
                    'oab_number' => $data['oab_number'] ?? null,
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'title' => $data['title'] ?? null,
                ]);
            } else {
                $teamMember->update(['user_id' => $user->id, 'email' => $data['email']]);
            }

            Password::sendResetLink(['email' => $user->email]);

            $this->syncSubscriptionSeats->execute($inviter->workspace);

            return $teamMember->refresh()->load('user');
        });
    }
}
