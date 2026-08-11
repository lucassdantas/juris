<?php

namespace App\Services\Asaas;

use App\Enums\WorkspacePlan;
use App\ValueObjects\Money;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Adapter real para a API do Asaas (https://docs.asaas.com). `billingType:
 * UNDEFINED` na criação da assinatura faz o Asaas devolver um link de
 * checkout hospedado (Pix, boleto ou cartão, à escolha do cliente) — o
 * sistema nunca recebe nem armazena dado de cartão. Ver ADR 010.
 */
class AsaasGateway implements PaymentGateway
{
    public function findOrCreateCustomer(string $externalReference, string $name, string $email): string
    {
        $existing = $this->client()
            ->get('/customers', ['externalReference' => $externalReference])
            ->throw()
            ->json('data');

        if (! empty($existing)) {
            return $existing[0]['id'];
        }

        return $this->client()
            ->post('/customers', [
                'name' => $name,
                'email' => $email,
                'externalReference' => $externalReference,
            ])
            ->throw()
            ->json('id');
    }

    public function createSubscription(
        string $customerId,
        WorkspacePlan $plan,
        int $seats,
        Money $value,
        string $externalReference,
    ): SubscriptionCreated {
        $response = $this->client()
            ->post('/subscriptions', [
                'customer' => $customerId,
                'billingType' => 'UNDEFINED',
                'cycle' => 'MONTHLY',
                'value' => $value->cents() / 100,
                'nextDueDate' => now()->addDay()->toDateString(),
                'externalReference' => $externalReference,
                'description' => "Juris — plano {$plan->label()} ({$seats} assento(s))",
            ])
            ->throw()
            ->json();

        return new SubscriptionCreated($response['id'], $this->checkoutUrlFor($response['id']));
    }

    public function updateSubscriptionSeats(string $subscriptionId, int $seats, Money $value): void
    {
        $this->client()
            ->put("/subscriptions/{$subscriptionId}", [
                'value' => $value->cents() / 100,
            ])
            ->throw();
    }

    public function cancelSubscription(string $subscriptionId): void
    {
        $this->client()->delete("/subscriptions/{$subscriptionId}")->throw();
    }

    public function checkoutUrlFor(string $subscriptionId): ?string
    {
        $payments = $this->client()
            ->get("/subscriptions/{$subscriptionId}/payments", ['status' => 'PENDING'])
            ->throw()
            ->json('data');

        return $payments[0]['invoiceUrl'] ?? null;
    }

    private function client(): PendingRequest
    {
        $apiKey = config('billing.asaas.api_key');

        if (blank($apiKey)) {
            throw new RuntimeException('ASAAS_API_KEY não configurada — AsaasGateway não deveria estar em uso (ver AppServiceProvider).');
        }

        return Http::baseUrl(config('billing.asaas.base_url'))
            ->withHeaders(['access_token' => $apiKey])
            ->acceptJson()
            ->timeout(15);
    }
}
