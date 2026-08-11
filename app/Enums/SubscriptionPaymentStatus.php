<?php

namespace App\Enums;

/**
 * O fato bruto que o webhook do Asaas relata para cada cobrança da
 * assinatura. WorkspaceBillingStatusCalculator combina isto com o trial e o
 * founding partner para decidir se o workspace pode escrever — este enum
 * nunca é lido diretamente por uma tela ou policy.
 */
enum SubscriptionPaymentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Overdue = 'overdue';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando pagamento',
            self::Confirmed => 'Pago',
            self::Overdue => 'Atrasado',
            self::Refunded => 'Estornado',
        };
    }
}
