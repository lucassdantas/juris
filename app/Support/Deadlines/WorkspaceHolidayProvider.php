<?php

namespace App\Support\Deadlines;

use App\Models\Holiday;

/**
 * The only bridge between the holidays table and the deadline domain.
 *
 * Keeping it here is what lets HolidayCalendar and BusinessDayCalculator stay
 * pure — they receive plain dates and can be unit-tested to exhaustion without
 * a database.
 *
 * Every query filters workspace_id EXPLICITLY instead of relying on the
 * BelongsToWorkspace global scope: this also runs from commands, where no user
 * is authenticated and the scope is inert. One office's holidays leaking into
 * another's count would silently move deadline dates.
 */
class WorkspaceHolidayProvider
{
    /** How many years around the reference a long deadline can reach. */
    private const YEARS_BEFORE = 1;

    private const YEARS_AFTER = 2;

    /**
     * A calendar for $workspaceId covering the years a deadline anchored in
     * $referenceYear can possibly touch.
     */
    public function calendarFor(int $workspaceId, int $referenceYear): HolidayCalendar
    {
        return new HolidayCalendar($this->datesFor(
            $workspaceId,
            $referenceYear - self::YEARS_BEFORE,
            $referenceYear + self::YEARS_AFTER,
        ));
    }

    public function calculatorFor(int $workspaceId, int $referenceYear): BusinessDayCalculator
    {
        return new BusinessDayCalculator($this->calendarFor($workspaceId, $referenceYear));
    }

    /**
     * The workspace's own non-working days between two years, expanding the
     * recurring ones into each year.
     *
     * @return array<string, string> 'Y-m-d' => name
     */
    public function datesFor(int $workspaceId, int $fromYear, int $toYear): array
    {
        $holidays = Holiday::query()
            ->withoutGlobalScope('workspace')
            ->where('workspace_id', $workspaceId)
            ->affectingYears($fromYear, $toYear)
            ->get();

        $dates = [];

        foreach ($holidays as $holiday) {
            for ($year = $fromYear; $year <= $toYear; $year++) {
                $date = $holiday->dateIn($year);

                if ($date !== null) {
                    $dates[$date->toDateString()] = $holiday->name;
                }
            }
        }

        return $dates;
    }
}
