<?php

namespace App\Support\Team;

use App\Enums\TeamMemberStatus;
use Carbon\CarbonInterface;

/**
 * Turns the raw facts of a team member's access — whether it has a linked
 * User, whether that User has ever accepted its invite, whether it has been
 * deactivated — into the one status the Equipe screen shows. Never stored,
 * same reasoning as PaymentStatusCalculator (ADR 001): a stored column would
 * still say "pendente" the moment after someone sets their password, unless
 * something remembered to flip it.
 *
 * Takes primitives rather than a User model, same shape as
 * PaymentStatusCalculator::statusFor() — keeps this testable in tests/Unit
 * without booting the app (a bare `new User` can't take a non-null value on
 * a datetime-cast attribute without a DB connection resolver).
 */
class TeamMemberStatusCalculator
{
    public static function statusFor(bool $hasLinkedUser, ?CarbonInterface $emailVerifiedAt, ?CarbonInterface $deactivatedAt): TeamMemberStatus
    {
        if (! $hasLinkedUser) {
            return TeamMemberStatus::SemAcesso;
        }

        // Desativado vence mesmo que o convite nunca tenha sido aceito —
        // revogar acesso antes de alguém sequer entrar precisa continuar
        // lendo como desativado, não voltar a "pendente".
        if ($deactivatedAt !== null) {
            return TeamMemberStatus::Desativado;
        }

        return $emailVerifiedAt !== null
            ? TeamMemberStatus::Ativo
            : TeamMemberStatus::Pendente;
    }
}
