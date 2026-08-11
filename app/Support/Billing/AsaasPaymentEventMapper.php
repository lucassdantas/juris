<?php

namespace App\Support\Billing;

use App\Enums\SubscriptionPaymentStatus;

/**
 * Traduz o `event` do webhook do Asaas (https://docs.asaas.com/docs/webhook)
 * para o status que SubscriptionPayment guarda. Puro — nenhuma chamada de
 * rede ou de banco — para ser testável sem simular um payload completo.
 *
 * Null para eventos que o sistema não precisa refletir no status (ex.:
 * PAYMENT_UPDATED de um campo qualquer) — o AsaasWebhookController ainda
 * registra o evento para idempotência, só não grava/atualiza a cobrança.
 */
class AsaasPaymentEventMapper
{
    private const CONFIRMED = ['PAYMENT_CONFIRMED', 'PAYMENT_RECEIVED'];

    private const OVERDUE = ['PAYMENT_OVERDUE'];

    private const REFUNDED = ['PAYMENT_REFUNDED', 'PAYMENT_CHARGEBACK_REQUESTED', 'PAYMENT_CHARGEBACK_DISPUTE'];

    private const PENDING = ['PAYMENT_CREATED', 'PAYMENT_UPDATED', 'PAYMENT_AWAITING_RISK_ANALYSIS'];

    public static function statusFor(string $eventType): ?SubscriptionPaymentStatus
    {
        return match (true) {
            in_array($eventType, self::CONFIRMED, true) => SubscriptionPaymentStatus::Confirmed,
            in_array($eventType, self::OVERDUE, true) => SubscriptionPaymentStatus::Overdue,
            in_array($eventType, self::REFUNDED, true) => SubscriptionPaymentStatus::Refunded,
            in_array($eventType, self::PENDING, true) => SubscriptionPaymentStatus::Pending,
            default => null,
        };
    }
}
