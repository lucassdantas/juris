<?php

namespace App\Enums;

/**
 * O estado de cobrança de um workspace. Nunca gravado — derivado em runtime
 * por WorkspaceBillingStatusCalculator a partir de
 * workspaces.is_founding_partner/trial_ends_at e do último pagamento da
 * assinatura, mesmo raciocínio de PaymentStatus e TeamMemberStatus (ADR 001):
 * uma coluna própria dessincronizaria do fato assim que um webhook chegasse
 * sem que algo se lembrasse de regravar.
 */
enum WorkspaceBillingStatus: string
{
    case FoundingPartner = 'founding_partner';
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case TrialExpired = 'trial_expired';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::FoundingPartner => 'Piloto (gratuito)',
            self::Trialing => 'Período de teste',
            self::Active => 'Em dia',
            self::PastDue => 'Pagamento atrasado',
            self::TrialExpired => 'Teste encerrado',
            self::Canceled => 'Assinatura cancelada',
        };
    }

    /**
     * Leitura sempre liberada; só a escrita trava, e só nestes três estados
     * — decisão explícita para nunca trancar um advogado fora de um prazo
     * fatal por falta de pagamento.
     */
    public function locksWrite(): bool
    {
        return match ($this) {
            self::PastDue, self::TrialExpired, self::Canceled => true,
            self::FoundingPartner, self::Trialing, self::Active => false,
        };
    }
}
