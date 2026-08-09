<?php

namespace App\Http\Controllers\Team;

use App\Actions\Team\CreateTeamMember;
use App\Actions\Team\RemoveTeamMember;
use App\Actions\Team\UpdateTeamMemberDetails;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Team\StoreTeamMemberRequest;
use App\Http\Requests\Team\UpdateTeamMemberRequest;
use App\Http\Resources\TeamMemberResource;
use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamMemberController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', TeamMember::class);

        $members = TeamMember::query()->with('user')->orderBy('name')->get();

        return Inertia::render('team/index', [
            'members' => TeamMemberResource::collection($members),
            'roles' => UserRole::options(),
            'can_manage' => $request->user()->can('create', TeamMember::class),
        ]);
    }

    public function store(StoreTeamMemberRequest $request, CreateTeamMember $action): RedirectResponse
    {
        $action->execute($request->validated());

        return back()->with('success', 'Responsável cadastrado.');
    }

    public function update(UpdateTeamMemberRequest $request, TeamMember $team_member, UpdateTeamMemberDetails $action): RedirectResponse
    {
        $action->execute($team_member, $request->validated());

        return back()->with('success', 'Cadastro atualizado.');
    }

    public function destroy(TeamMember $team_member, RemoveTeamMember $action): RedirectResponse
    {
        $this->authorize('delete', $team_member);

        $action->execute($team_member);

        return back()->with('success', 'Removido da equipe.');
    }
}
