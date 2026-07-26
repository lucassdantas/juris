<?php

namespace App\Support\Deadlines;

use Carbon\CarbonImmutable;

/**
 * Knows whether a given day is a business day for counting procedural
 * deadlines, and why not when it isn't.
 *
 * Pure: it receives the workspace's own holidays as a plain array and never
 * touches the database — that is WorkspaceHolidayProvider's job. This is what
 * keeps the most critical calculation in the system unit-testable to
 * exhaustion, in milliseconds, with no fixtures.
 *
 * Non-business days, in the order the reason is reported:
 *   1. Saturday / Sunday (CPC art. 216)
 *   2. Recesso forense, 20/12–20/01 inclusive (CPC art. 220)
 *   3. National holidays (see NationalHolidays)
 *   4. The workspace's own state/municipal/court days
 */
final class HolidayCalendar
{
    /** @var array<int, array<string, string>> national holidays memoized per year */
    private array $nationalByYear = [];

    /**
     * @param  array<string, string>  $extra  'Y-m-d' => name, the workspace's own days
     */
    public function __construct(private readonly array $extra = []) {}

    /** A calendar with nothing but weekends, recess and the national holidays. */
    public static function nationalOnly(): self
    {
        return new self;
    }

    public function isBusinessDay(CarbonImmutable $day): bool
    {
        return $this->reasonFor($day) === null;
    }

    /**
     * Why $day is not a business day, in pt-BR, or null when it is one.
     * The wording goes straight to the screen — it is how the lawyer audits
     * the calculation instead of trusting it.
     */
    public function reasonFor(CarbonImmutable $day): ?string
    {
        $day = $this->normalize($day);
        $key = $day->toDateString();

        if ($day->isSaturday()) {
            return 'Sábado';
        }

        if ($day->isSunday()) {
            return 'Domingo';
        }

        if ($this->isInRecess($day)) {
            return 'Recesso forense (CPC art. 220)';
        }

        $national = $this->nationalFor($day->year);

        if (isset($national[$key])) {
            return $national[$key].' (feriado nacional)';
        }

        if (isset($this->extra[$key])) {
            return $this->extra[$key].' (feriado do escritório)';
        }

        return null;
    }

    /**
     * CPC art. 220: procedural deadlines are suspended from 20 December to
     * 20 January, both inclusive — a window that straddles the year boundary.
     */
    public function isInRecess(CarbonImmutable $day): bool
    {
        $day = $this->normalize($day);

        return ($day->month === 12 && $day->day >= 20)
            || ($day->month === 1 && $day->day <= 20);
    }

    public function normalize(CarbonImmutable $day): CarbonImmutable
    {
        return $day->setTimezone(LegalTime::TIMEZONE)->startOfDay();
    }

    /**
     * @return array<string, string>
     */
    private function nationalFor(int $year): array
    {
        return $this->nationalByYear[$year] ??= NationalHolidays::forYear($year);
    }
}
