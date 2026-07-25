<?php

namespace App\Support\Deadlines;

use App\Enums\DeadlineState;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The heart of the product: turns a due instant into a semáforo state.
 *
 * Day boundaries are computed in an EXPLICIT domain timezone, never trusting
 * the ambient `config('app.timezone')` — a legal deadline must not flip color
 * because a server was configured in UTC. In a legal system a missed deadline
 * is the worst possible error, so this class is unit-tested exhaustively,
 * including around the midnight/UTC-offset boundary.
 */
class DeadlineCalculator
{
    public const TIMEZONE = 'America/Sao_Paulo';

    /** Amber window: due within this many days (inclusive). */
    public const WARNING_DAYS = 7;

    /**
     * @return DeadlineState|null null when the event is already fulfilled and
     *                            therefore no longer a pending deadline.
     */
    public static function stateFor(CarbonInterface $startsAt, ?CarbonInterface $completedAt, CarbonInterface $now): ?DeadlineState
    {
        if ($completedAt !== null) {
            return null;
        }

        $days = self::daysUntil($startsAt, $now);

        if ($days <= 0) {
            // Overdue or due today — both are RED. An overdue, uncompleted
            // fatal deadline is the single most urgent thing in the system.
            return DeadlineState::Danger;
        }

        if ($days <= self::WARNING_DAYS) {
            return DeadlineState::Warning;
        }

        return DeadlineState::Ok;
    }

    /**
     * Signed whole-day distance between "today" and the due date, both taken as
     * calendar days in the domain timezone. Negative = overdue, 0 = due today.
     */
    public static function daysUntil(CarbonInterface $startsAt, CarbonInterface $now): int
    {
        $today = CarbonImmutable::instance($now)->setTimezone(self::TIMEZONE)->startOfDay();
        $due = CarbonImmutable::instance($startsAt)->setTimezone(self::TIMEZONE)->startOfDay();

        // Both are startOfDay in the same timezone, so the difference is a whole
        // number of calendar days; the sign tells us past vs. future.
        return $due->greaterThanOrEqualTo($today)
            ? (int) round($today->diffInDays($due))
            : -(int) round($due->diffInDays($today));
    }
}
