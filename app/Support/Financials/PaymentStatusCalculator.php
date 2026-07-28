<?php

namespace App\Support\Financials;

use App\Enums\PaymentStatus;
use App\Support\Deadlines\LegalTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Turns a due date + payment fact into a status — never stored, same
 * reasoning as DeadlineStatusCalculator (ADR 001): a stored "atrasado" would
 * still say so the day after it's paid, unless something remembered to flip
 * it back, and a stored "aberto" would keep lying every night at midnight
 * unless a job woke up to change it.
 *
 * Unlike the deadline semáforo, a parcela due TODAY is not yet "atrasado" —
 * the day isn't over. It becomes overdue only once the due date is strictly
 * in the past.
 */
class PaymentStatusCalculator
{
    public static function statusFor(CarbonInterface $dueDate, ?CarbonInterface $paidAt, CarbonInterface $now): PaymentStatus
    {
        if ($paidAt !== null) {
            return PaymentStatus::Paid;
        }

        $today = CarbonImmutable::instance($now)->setTimezone(LegalTime::TIMEZONE)->startOfDay();
        $due = CarbonImmutable::instance($dueDate)->setTimezone(LegalTime::TIMEZONE)->startOfDay();

        return $due->lessThan($today) ? PaymentStatus::Overdue : PaymentStatus::Open;
    }
}
