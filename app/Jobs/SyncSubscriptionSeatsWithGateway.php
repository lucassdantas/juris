<?php

namespace App\Jobs;

use App\Models\Subscription;
use App\Services\Asaas\PaymentGateway;
use App\Support\Billing\SubscriptionPricing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Chama o gateway fora do ciclo request/response — um convite ou uma
 * desativação não deveria esperar uma chamada de rede ao Asaas para
 * responder. Sem prorateio (decisão da Fase 7): o valor novo só vale no
 * próximo ciclo de cobrança, o gateway decide isso sozinho.
 */
class SyncSubscriptionSeatsWithGateway implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public Subscription $subscription) {}

    public function handle(PaymentGateway $gateway): void
    {
        if ($this->subscription->gateway_subscription_id === null) {
            // Ainda não passou pelo checkout — nada para sincronizar lá fora.
            return;
        }

        $value = SubscriptionPricing::valueFor($this->subscription->plan, $this->subscription->seats);

        $gateway->updateSubscriptionSeats($this->subscription->gateway_subscription_id, $this->subscription->seats, $value);
    }
}
