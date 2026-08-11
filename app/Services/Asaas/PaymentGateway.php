<?php

namespace App\Services\Asaas;

use App\Enums\WorkspacePlan;
use App\ValueObjects\Money;

/**
 * Port para o gateway de cobrança recorrente. Implementações vivem ao lado
 * deste arquivo; bind em AppServiceProvider. O resto do sistema só conhece
 * esta interface — trocar de gateway é escrever um adapter novo, zero
 * mudança no domínio (ver docs/arquitetura/visao-geral.md).
 */
interface PaymentGateway
{
    /** Cria o cliente no gateway se ainda não existir; devolve o id de lá. */
    public function findOrCreateCustomer(string $externalReference, string $name, string $email): string;

    /**
     * Cria a assinatura com `billingType: UNDEFINED` — o gateway gera um
     * link de checkout hospedado onde o próprio cliente escolhe Pix, boleto
     * ou cartão. O sistema nunca vê dado de cartão (ver ADR 010).
     */
    public function createSubscription(
        string $customerId,
        WorkspacePlan $plan,
        int $seats,
        Money $value,
        string $externalReference,
    ): SubscriptionCreated;

    /**
     * Atualiza o valor cobrado a partir do próximo ciclo — sem prorateio
     * (decisão da Fase 7: sincroniza na hora, cobra a diferença depois).
     */
    public function updateSubscriptionSeats(string $subscriptionId, int $seats, Money $value): void;

    public function cancelSubscription(string $subscriptionId): void;

    /** Null se a assinatura não tem mais nenhuma cobrança pendente de pagamento. */
    public function checkoutUrlFor(string $subscriptionId): ?string;
}
