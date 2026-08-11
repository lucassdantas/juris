<?php

namespace App\Actions\Billing;

use App\Enums\WorkspacePlan;
use App\Jobs\SyncSubscriptionSeatsWithGateway;
use App\Models\Subscription;
use App\Models\Workspace;
use App\Support\Billing\SeatCounter;
use Illuminate\Validation\ValidationException;

/**
 * Troca entre Individual e Escritório numa assinatura que já existe. O
 * job é despachado sempre — mesmo se a contagem de assentos não mudou, o
 * plano mudou, e é ele quem decide o preço (SubscriptionPricing).
 */
class ChangeSubscriptionPlan
{
    public function execute(Workspace $workspace, WorkspacePlan $plan): Subscription
    {
        $subscription = $workspace->subscription;

        if ($subscription === null) {
            throw ValidationException::withMessages([
                'plan' => 'Assine um plano antes de trocar.',
            ]);
        }

        $seats = SeatCounter::occupiedSeats($workspace);

        if ($plan->maxSeats() !== null && $seats > $plan->maxSeats()) {
            throw ValidationException::withMessages([
                'plan' => "O plano {$plan->label()} permite só {$plan->maxSeats()} assento(s), e o escritório já usa {$seats}.",
            ]);
        }

        $subscription->update(['plan' => $plan, 'seats' => $seats]);

        SyncSubscriptionSeatsWithGateway::dispatch($subscription)->afterCommit();

        return $subscription->refresh();
    }
}
