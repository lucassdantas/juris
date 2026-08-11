<?php

namespace App\Support\Team;

use App\Enums\WorkspacePlan;
use App\Models\Workspace;
use App\Support\Billing\SeatCounter;

/**
 * O único teto rígido de assentos é o plano Individual (1, por definição —
 * WorkspacePlan::maxSeats()). Escritório nunca barra um convite: só aumenta
 * o valor cobrado a partir do próximo ciclo (SyncSubscriptionSeats). Mesmo
 * formato de LastAdminGuard — checagem antes de gravar, ValidationException
 * na Action que chama.
 */
class SeatLimitGuard
{
    public static function wouldExceedPlanLimit(Workspace $workspace, WorkspacePlan $plan): bool
    {
        $maxSeats = $plan->maxSeats();

        if ($maxSeats === null) {
            return false;
        }

        return SeatCounter::occupiedSeats($workspace) >= $maxSeats;
    }
}
