<?php

namespace App\Actions\Billing;

use App\Jobs\SyncSubscriptionSeatsWithGateway;
use App\Models\Workspace;
use App\Support\Billing\SeatCounter;

/**
 * Recalcula quantos assentos o workspace está usando de verdade e concilia
 * com a assinatura — chamada depois de convidar, reativar ou desativar
 * alguém (App\Actions\Team). Sem assinatura ainda (workspace no trial, nunca
 * fez checkout), só não há nada para sincronizar lá fora; o fato local nem
 * existe até o primeiro checkout.
 */
class SyncSubscriptionSeats
{
    public function execute(Workspace $workspace): void
    {
        $subscription = $workspace->subscription;

        if ($subscription === null) {
            return;
        }

        $seats = SeatCounter::occupiedSeats($workspace);

        if ($seats === $subscription->seats) {
            return;
        }

        $subscription->update(['seats' => $seats]);

        SyncSubscriptionSeatsWithGateway::dispatch($subscription)->afterCommit();
    }
}
