<?php

namespace App\Actions\Billing;

use App\Enums\WorkspacePlan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Asaas\PaymentGateway;
use App\Support\Billing\SeatCounter;
use App\Support\Billing\SubscriptionPricing;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Cria (ou reaproveita) o customer e a assinatura no Asaas e devolve a URL
 * do checkout hospedado — billingType UNDEFINED, o próprio cliente escolhe
 * Pix, boleto ou cartão lá (ver ADR 010). Sistema nunca vê dado de cartão.
 */
class StartSubscriptionCheckout
{
    public function __construct(private PaymentGateway $gateway) {}

    public function execute(Workspace $workspace, WorkspacePlan $plan, User $actor): string
    {
        $seats = SeatCounter::occupiedSeats($workspace);

        if ($plan->maxSeats() !== null && $seats > $plan->maxSeats()) {
            throw ValidationException::withMessages([
                'plan' => "O plano {$plan->label()} permite só {$plan->maxSeats()} assento(s), e o escritório já usa {$seats}.",
            ]);
        }

        $subscription = $workspace->subscription;

        if ($subscription === null) {
            $subscription = new Subscription(['plan' => $plan, 'seats' => $seats]);
            $subscription->workspace()->associate($workspace);
            $subscription->save();
        }

        // Já tem uma assinatura ativa de verdade lá — reaproveita o link em
        // vez de criar uma segunda assinatura por um clique duplo.
        if ($subscription->gateway_subscription_id !== null && $subscription->canceled_at === null) {
            $existingUrl = $this->gateway->checkoutUrlFor($subscription->gateway_subscription_id);

            if ($existingUrl !== null) {
                return $existingUrl;
            }
        }

        $customerId = $subscription->gateway_customer_id
            ?? $this->gateway->findOrCreateCustomer($workspace->uuid, $workspace->name, $actor->email);

        $value = SubscriptionPricing::valueFor($plan, $seats);

        $created = $this->gateway->createSubscription($customerId, $plan, $seats, $value, $workspace->uuid);

        $subscription->update([
            'plan' => $plan,
            'seats' => $seats,
            'gateway_customer_id' => $customerId,
            'gateway_subscription_id' => $created->subscriptionId,
            'canceled_at' => null,
        ]);

        if ($created->checkoutUrl === null) {
            throw new RuntimeException('O Asaas não devolveu um link de checkout para a assinatura criada.');
        }

        return $created->checkoutUrl;
    }
}
