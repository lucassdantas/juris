<?php

namespace App\Support\Billing;

use App\Enums\SubscriptionPaymentStatus;
use App\Enums\WorkspaceBillingStatus;
use Carbon\CarbonInterface;

/**
 * Turns the raw facts — founding partner flag, trial deadline, the latest
 * payment the Asaas webhook reported — into the one status that decides
 * whether the workspace can write. Never stored, same reasoning as
 * PaymentStatusCalculator/TeamMemberStatusCalculator (ADR 001): a stored
 * column would still say "em dia" the instant a payment goes overdue, unless
 * a job remembered to flip it.
 *
 * Takes primitives, same shape as the other calculators — testable in
 * tests/Unit without touching the database.
 */
class WorkspaceBillingStatusCalculator
{
    public static function statusFor(
        bool $isFoundingPartner,
        ?CarbonInterface $trialEndsAt,
        ?CarbonInterface $subscriptionCanceledAt,
        ?SubscriptionPaymentStatus $latestPaymentStatus,
        CarbonInterface $now,
    ): WorkspaceBillingStatus {
        // Overrides tudo — o piloto nunca vê tela de cobrança travada.
        if ($isFoundingPartner) {
            return WorkspaceBillingStatus::FoundingPartner;
        }

        if ($subscriptionCanceledAt !== null) {
            return WorkspaceBillingStatus::Canceled;
        }

        if ($latestPaymentStatus === SubscriptionPaymentStatus::Confirmed) {
            return WorkspaceBillingStatus::Active;
        }

        // Atrasado ou estornado trava mesmo que o trial ainda não tivesse
        // vencido — uma assinatura que existe e não está paga não deveria
        // "voltar" a ser trial.
        if (in_array($latestPaymentStatus, [SubscriptionPaymentStatus::Overdue, SubscriptionPaymentStatus::Refunded], true)) {
            return WorkspaceBillingStatus::PastDue;
        }

        // Sem pagamento confirmado ainda (nunca assinou, ou primeira cobrança
        // pendente): o trial decide.
        if ($trialEndsAt !== null && $trialEndsAt->isAfter($now)) {
            return WorkspaceBillingStatus::Trialing;
        }

        return WorkspaceBillingStatus::TrialExpired;
    }
}
