<?php

namespace App\Services\Asaas;

use App\Enums\WorkspacePlan;
use App\ValueObjects\Money;
use Illuminate\Support\Str;

/**
 * Double em memória — usado em teste e em desenvolvimento local sem
 * credencial (bind condicional em AppServiceProvider, mesmo papel do
 * FakeCompanyDataProvider). Nunca faz uma chamada de rede.
 */
class FakePaymentGateway implements PaymentGateway
{
    /** @var array<string, true> */
    public array $customers = [];

    /** @var array<string, array{plan: WorkspacePlan, seats: int, value: Money, canceled: bool}> */
    public array $subscriptions = [];

    public function findOrCreateCustomer(string $externalReference, string $name, string $email): string
    {
        $id = 'cus_fake_'.$externalReference;
        $this->customers[$id] = true;

        return $id;
    }

    public function createSubscription(
        string $customerId,
        WorkspacePlan $plan,
        int $seats,
        Money $value,
        string $externalReference,
    ): SubscriptionCreated {
        $id = 'sub_fake_'.Str::random(12);

        $this->subscriptions[$id] = [
            'plan' => $plan,
            'seats' => $seats,
            'value' => $value,
            'canceled' => false,
        ];

        return new SubscriptionCreated($id, "https://sandbox.asaas.com/fake-checkout/{$id}");
    }

    public function updateSubscriptionSeats(string $subscriptionId, int $seats, Money $value): void
    {
        if (! isset($this->subscriptions[$subscriptionId])) {
            return;
        }

        $this->subscriptions[$subscriptionId]['seats'] = $seats;
        $this->subscriptions[$subscriptionId]['value'] = $value;
    }

    public function cancelSubscription(string $subscriptionId): void
    {
        if (! isset($this->subscriptions[$subscriptionId])) {
            return;
        }

        $this->subscriptions[$subscriptionId]['canceled'] = true;
    }

    public function checkoutUrlFor(string $subscriptionId): ?string
    {
        if (! isset($this->subscriptions[$subscriptionId]) || $this->subscriptions[$subscriptionId]['canceled']) {
            return null;
        }

        return "https://sandbox.asaas.com/fake-checkout/{$subscriptionId}";
    }
}
