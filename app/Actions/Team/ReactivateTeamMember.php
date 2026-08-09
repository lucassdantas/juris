<?php

namespace App\Actions\Team;

use App\Models\TeamMember;

class ReactivateTeamMember
{
    public function execute(TeamMember $teamMember): TeamMember
    {
        $teamMember->user->update(['deactivated_at' => null]);

        return $teamMember->refresh()->load('user');
    }
}
