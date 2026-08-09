<?php

namespace App\Http\Controllers\Team;

use App\Actions\Team\ChangeTeamMemberRole;
use App\Actions\Team\DeactivateTeamMember;
use App\Actions\Team\InviteTeamMember;
use App\Actions\Team\ReactivateTeamMember;
use App\Actions\Team\ResendInvite;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Team\ChangeTeamMemberRoleRequest;
use App\Http\Requests\Team\InviteTeamMemberRequest;
use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;

/**
 * O ciclo de vida de acesso — separado do cadastro comum (TeamMemberController)
 * porque cada ação aqui mexe em User (convite, papel, desativação), não só
 * nos dados de exibição do TeamMember.
 */
class TeamMemberAccessController extends Controller
{
    public function invite(InviteTeamMemberRequest $request, InviteTeamMember $action): RedirectResponse
    {
        $action->execute($request->resolveTeamMember(), $request->validated(), $request->user());

        return back()->with('success', 'Convite enviado.');
    }

    public function resendInvite(TeamMember $team_member, ResendInvite $action): RedirectResponse
    {
        $this->authorize('resendInvite', $team_member);

        $action->execute($team_member);

        return back()->with('success', 'Convite reenviado.');
    }

    public function changeRole(ChangeTeamMemberRoleRequest $request, TeamMember $team_member, ChangeTeamMemberRole $action): RedirectResponse
    {
        $action->execute($team_member, UserRole::from($request->validated('role')));

        return back()->with('success', 'Papel atualizado.');
    }

    public function deactivate(TeamMember $team_member, DeactivateTeamMember $action): RedirectResponse
    {
        $this->authorize('deactivate', $team_member);

        $action->execute($team_member);

        return back()->with('success', 'Acesso desativado.');
    }

    public function reactivate(TeamMember $team_member, ReactivateTeamMember $action): RedirectResponse
    {
        $this->authorize('reactivate', $team_member);

        $action->execute($team_member);

        return back()->with('success', 'Acesso reativado.');
    }
}
