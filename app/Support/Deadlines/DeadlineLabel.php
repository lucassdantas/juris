<?php

namespace App\Support\Deadlines;

use App\Enums\CalendarEventType;
use Carbon\CarbonInterface;

/**
 * Human, pt-BR wording for a deadline's timing ("vence hoje", "vencido há 3
 * dias", "audiência em 5 dias"). Same day math as DeadlineStatusCalculator, so
 * the text and the color can never disagree.
 */
class DeadlineLabel
{
    public static function for(CalendarEventType $type, CarbonInterface $startsAt, ?CarbonInterface $completedAt, CarbonInterface $now): string
    {
        if ($completedAt !== null) {
            return 'Cumprido';
        }

        $days = DeadlineStatusCalculator::daysUntil($startsAt, $now);
        $isHearing = $type === CalendarEventType::Hearing;

        if ($days === 0) {
            return $isHearing ? 'Audiência hoje' : 'Vence hoje';
        }

        if ($days < 0) {
            $n = abs($days);

            return $isHearing
                ? "Audiência há {$n} ".self::pluralDays($n)
                : "Vencido há {$n} ".self::pluralDays($n);
        }

        return $isHearing
            ? "Audiência em {$days} ".self::pluralDays($days)
            : "Vence em {$days} ".self::pluralDays($days);
    }

    private static function pluralDays(int $n): string
    {
        return $n === 1 ? 'dia' : 'dias';
    }
}
