<?php

namespace App\Enums;

/**
 * The financeiro's semáforo. Never stored — PaymentStatusCalculator derives
 * it at runtime from `due_date` and `paid_at`, the same reasoning as
 * DeadlineState (ADR 001): a stored copy would drift from reality overnight,
 * with no job to keep it honest.
 */
enum PaymentStatus: string
{
    case Open = 'open';
    case Paid = 'paid';
    case Overdue = 'overdue';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Em aberto',
            self::Paid => 'Pago',
            self::Overdue => 'Atrasado',
        };
    }
}
