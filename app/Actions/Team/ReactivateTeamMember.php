<?php

namespace App\Actions\Team;

use App\Actions\Billing\SyncSubscriptionSeats;
use App\Models\TeamMember;
use App\Support\Team\SeatLimitGuard;
use Illuminate\Validation\ValidationException;

class ReactivateTeamMember
{
    public function __construct(private SyncSubscriptionSeats $syncSubscriptionSeats) {}

    public function execute(TeamMember $teamMember): TeamMember
    {
        $workspace = $teamMember->workspace;

        if (SeatLimitGuard::wouldExceedPlanLimit($workspace, $workspace->plan)) {
            throw ValidationException::withMessages([
                'seats' => 'O plano Individual permite só 1 assento. Para reativar mais gente, mude para o plano Escritório em Plano e cobrança.',
            ]);
        }

        $teamMember->user->update(['deactivated_at' => null]);

        $this->syncSubscriptionSeats->execute($workspace);

        return $teamMember->refresh()->load('user');
    }
}
