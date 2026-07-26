<?php

namespace App\Support\Deadlines;

use App\Enums\DeadlineStartRule;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use RuntimeException;

/**
 * Counts procedural deadlines in business days — it answers "on what DATE does
 * the deadline fall?". (The semáforo colour is DeadlineStatusCalculator's job.)
 *
 * The rules it implements, all from the CPC:
 *
 *  - art. 219: procedural deadlines are counted in business days only.
 *  - art. 224 caput: the starting day is excluded, the due day is included.
 *  - art. 224 §1º: a start or due date falling on a non-business day rolls to
 *    the next business day. Since the count begins and ends on business days by
 *    construction here, this is satisfied structurally rather than as a patch.
 *  - art. 224 §2º-3º: with DjeAvailability, publication is the first business
 *    day after the DJe availability, and only then does the count start.
 *  - arts. 183/186/229: prazo em dobro doubles the number of business days.
 *
 * This is the most safety-critical class in the system: an error here makes a
 * lawyer miss a fatal deadline. It is pure (no DB, no clock, no config) and is
 * unit-tested against an extensive table of cases.
 */
final class BusinessDayCalculator
{
    /**
     * Longest run of consecutive non-business days we accept before assuming a
     * bug or absurd holiday data. The real worst case is the recess (32 days)
     * plus the weekends around it.
     */
    private const MAX_CONSECUTIVE_SKIPS = 400;

    /** Sanity bound on a procedural deadline, in days. */
    private const MAX_DAYS = 365;

    public function __construct(private readonly HolidayCalendar $calendar) {}

    /**
     * @param  CarbonImmutable  $reference  the date the lawyer typed — what it means
     *                                      is decided by $rule
     * @param  int  $days  deadline length in business days, before doubling
     */
    public function compute(
        CarbonImmutable $reference,
        int $days,
        DeadlineStartRule $rule = DeadlineStartRule::Intimation,
        bool $doubled = false,
    ): DeadlineComputation {
        if ($days < 1 || $days > self::MAX_DAYS) {
            throw new InvalidArgumentException('O prazo deve estar entre 1 e '.self::MAX_DAYS.' dias úteis.');
        }

        $reference = $this->calendar->normalize($reference);

        // art. 224 §2º — only the DJe rule inserts this extra business day.
        $publication = $rule === DeadlineStartRule::DjeAvailability
            ? $this->nextBusinessDay($reference)
            : $reference;

        // art. 224 caput + §1º — the day of the beginning is excluded, so day 1
        // of the count is the next business day after the publication.
        $countingStartsOn = $this->nextBusinessDay($publication);

        $effectiveDays = $doubled ? $days * 2 : $days;

        // countingStartsOn already IS day 1, hence effectiveDays - 1 hops.
        $dueOn = $countingStartsOn;

        for ($counted = 1; $counted < $effectiveDays; $counted++) {
            $dueOn = $this->nextBusinessDay($dueOn);
        }

        return new DeadlineComputation(
            reference: $reference,
            rule: $rule,
            publicationDate: $publication,
            countingStartsOn: $countingStartsOn,
            dueOn: $dueOn,
            requestedDays: $days,
            effectiveDays: $effectiveDays,
            doubled: $doubled,
            skipped: $this->skippedBetween($reference, $dueOn),
        );
    }

    /** The first business day strictly after $day. */
    public function nextBusinessDay(CarbonImmutable $day): CarbonImmutable
    {
        $candidate = $this->calendar->normalize($day)->addDay();

        for ($hops = 0; $hops < self::MAX_CONSECUTIVE_SKIPS; $hops++) {
            if ($this->calendar->isBusinessDay($candidate)) {
                return $candidate;
            }

            $candidate = $candidate->addDay();
        }

        throw new RuntimeException('Nenhum dia útil encontrado — verifique os feriados cadastrados.');
    }

    public function isBusinessDay(CarbonImmutable $day): bool
    {
        return $this->calendar->isBusinessDay($day);
    }

    /**
     * Every non-business day between $from (exclusive) and $to (inclusive),
     * with the reason each one was skipped. This is what the screen shows so
     * the lawyer can check the count instead of trusting it.
     *
     * @return list<array{date: string, reason: string}>
     */
    private function skippedBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $skipped = [];

        for ($day = $from->addDay(); $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            $reason = $this->calendar->reasonFor($day);

            if ($reason !== null) {
                $skipped[] = ['date' => $day->toDateString(), 'reason' => $reason];
            }
        }

        return $skipped;
    }
}
